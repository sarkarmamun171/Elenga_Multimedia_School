<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Exam;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\Student;
use App\Services\ResultService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\RateLimiter;

class ResultPublicController extends Controller
{
    private const MAX_FAILS    = 8;     // একটি Student-এর জন্য ভুল চেষ্টার সীমা
    private const LOCK_SECONDS = 3600;  // সীমা পেরোলে ১ ঘণ্টা আটকে থাকবে

    private const NO_MATCH = 'দেওয়া তথ্য মেলেনি। Class, Section, Roll ও অভিভাবকের মোবাইল নম্বর আবার মিলিয়ে দেখুন।';

    private function enabled(): bool
    {
        return (bool) SchoolSetting::current()->show_results_on_website;
    }

    // 01XXXXXXXXX রূপে আনা: +8801…, 8801…, 1… সব এক ধরা হবে
    private function normalizePhone(?string $phone): string
    {
        $d = preg_replace('/\D+/', '', (string) $phone);

        if (str_starts_with($d, '880')) {
            $d = substr($d, 2);            // 8801712345678 → 01712345678
        }
        if (strlen($d) === 10 && str_starts_with($d, '1')) {
            $d = '0' . $d;                 // 1712345678 → 01712345678
        }

        return $d;
    }

    // GET /api/public/results/options — ফর্মের Class/Section/পরীক্ষার তালিকা
    public function options()
    {
        if (!$this->enabled()) {
            return response()->json(['enabled' => false]);
        }

        $sessions = AcademicSession::pluck('name', 'id');

        $exams = Exam::where('is_published', true)
            ->orderByDesc('end_date')
            ->get()
            ->map(fn ($e) => [
                'id'      => $e->id,
                'name'    => $e->name,
                'session' => $sessions[$e->academic_session_id] ?? null,
            ]);

        $classes = SchoolClass::with('sections:id,school_class_id,name')
            ->orderBy('numeric_order')
            ->get()
            ->map(fn ($c) => [
                'id'       => $c->id,
                'name'     => $c->name,
                'sections' => $c->sections->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values(),
            ]);

        return response()->json([
            'enabled' => true,
            'classes' => $classes,
            'exams'   => $exams,
        ]);
    }

    // POST /api/public/results/check
    public function check(Request $request)
    {
        if (!$this->enabled()) {
            return response()->json(['message' => 'ফল দেখার সুবিধা এখন বন্ধ আছে।'], 404);
        }

        $d = $request->validate([
            'class_id'   => ['required', 'integer'],
            'section_id' => ['required', 'integer'],
            'roll'       => ['required', 'integer', 'min:1', 'max:99999'],
            'phone'      => ['required', 'string', 'max:20'],
            'exam_id'    => ['required', 'integer'],
        ], [
            'class_id.required'   => 'Class বেছে নিন।',
            'section_id.required' => 'Section বেছে নিন।',
            'roll.required'       => 'Roll নম্বর দিন।',
            'roll.integer'        => 'Roll নম্বর সংখ্যায় দিন।',
            'phone.required'      => 'অভিভাবকের মোবাইল নম্বর দিন।',
            'exam_id.required'    => 'পরীক্ষা বেছে নিন।',
        ]);

        // একটি Student-এর বিরুদ্ধে একের পর এক নম্বর চেষ্টা আটকানো
        $key = "result-check:{$d['section_id']}:{$d['roll']}";

        if (RateLimiter::tooManyAttempts($key, self::MAX_FAILS)) {
            $min = (int) ceil(RateLimiter::availableIn($key) / 60);

            return response()->json([
                'message' => "অনেকবার ভুল তথ্য দেওয়া হয়েছে। প্রায় {$min} মিনিট পরে আবার চেষ্টা করুন।",
            ], 429);
        }

        $match = $this->findMatch($d);

        if (!$match) {
            RateLimiter::hit($key, self::LOCK_SECONDS);

            // কোনটা ভুল ছিল (Roll, ফোন, পরীক্ষা) তা বোঝা যাবে না: সব ক্ষেত্রে একই বার্তা
            return response()->json(['message' => self::NO_MATCH], 404);
        }

        [$student, $exam] = $match;
        RateLimiter::clear($key);

        $sum = ResultService::forStudent($student, $exam);

        // শুধু অনুমোদিত ঘরগুলো যাবে: নতুন কিছু ResultService-এ যোগ হলেও Public-এ ফাঁস হবে না
        $result = Arr::only($sum, ['complete', 'gpa', 'grade', 'total', 'passed']);
        $result['subjects'] = collect($sum['subjects'] ?? [])
            ->map(fn ($s) => Arr::only($s, ['subject', 'marks', 'absent', 'grade']))
            ->values();

        return response()
            ->json([
                'student' => [
                    'name'    => $student->user->name,
                    'class'   => $student->schoolClass->name,
                    'section' => $student->section->name,
                    'roll'    => $student->roll,
                ],
                'exam' => [
                    'name'       => $exam->name,
                    'full_marks' => $exam->full_marks,
                    'date'       => $exam->end_date?->format('Y-m-d'),
                ],
                'result' => $result,
            ])
            // ব্রাউজার বা শেয়ার্ড কম্পিউটারে ফল জমা (cache) থাকবে না
            ->header('Cache-Control', 'no-store, private');
    }

    // সব শর্ত মিললে [Student, Exam], নইলে null
    private function findMatch(array $d): ?array
    {
        $exam = Exam::where('is_published', true)->find($d['exam_id']);
        if (!$exam) {
            return null;
        }

        $student = Student::with(['user:id,name,is_active', 'schoolClass:id,name', 'section:id,name'])
            ->where('school_class_id', $d['class_id'])
            ->where('section_id', $d['section_id'])
            ->where('roll', $d['roll'])
            ->where('academic_session_id', $exam->academic_session_id)
            ->whereHas('user', fn ($u) => $u->where('is_active', true))
            ->first();

        if (!$student) {
            return null;
        }

        $stored = $this->normalizePhone($student->guardian_phone);
        $given  = $this->normalizePhone($d['phone']);

        // ফোন খালি থাকলে কখনো মিলবে না
        if ($stored === '' || !hash_equals($stored, $given)) {
            return null;
        }

        return [$student, $exam];
    }
}