<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RoutineEntryRequest;
use App\Models\ActivityLog;
use App\Models\RoutineEntry;
use App\Models\RoutinePeriod;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StaffProfile;
use App\Models\Subject;
use App\Models\User;
use App\Services\RoutineService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class RoutineController extends Controller
{
    // GET /api/admin/routine?section_id=
    public function index(Request $request)
    {
        $request->validate(['section_id' => ['required', 'integer', 'exists:sections,id']]);

        $section = Section::findOrFail($request->section_id);
        $class   = SchoolClass::find($section->school_class_id);

              $payload = RoutineService::weekPayload(
            RoutineEntry::where('section_id', $section->id)
        );

        return response()->json([
            'section'  => ['id' => $section->id, 'name' => $section->name, 'class' => $class?->name],
            // এই Class-এর বিষয়গুলো: রুটিনের ফর্মের তালিকার জন্য
            'subjects' => Subject::where('school_class_id', $section->school_class_id)
                ->orderBy('name')->get(['id', 'name']),
        ] + $payload);
    }

    // GET /api/admin/routine/teachers — রুটিনের ফর্মের শিক্ষক বাছাই
    public function teachers()
    {
            $teachers = StaffProfile::with('user:id,name,is_active')
            ->where('type', 'teacher')   // ← এই লাইনটি নতুন
            ->whereHas('user', fn ($u) => $u->where('is_active', true))
            ->get()
            ->map(fn ($p) => [
                'id'          => $p->user_id,          // এটাই teacher_id
                'name'        => $p->user->name,
                'designation' => $p->designation,
                'type'        => $p->type,
            ])
            ->sortBy('name')->values();

        return response()->json(['teachers' => $teachers]);
    }

    // POST /api/admin/routine — ঘর বসানো বা বদলানো (একই ঘরে আবার পাঠালে বদলে যায়)
    public function store(RoutineEntryRequest $request)
    {
        $d = $request->validated();

        $section = Section::findOrFail($d['section_id']);
        $subject = Subject::findOrFail($d['subject_id']);
        $period  = RoutinePeriod::findOrFail($d['routine_period_id']);

        if ((int) $subject->school_class_id !== (int) $section->school_class_id) {
            return response()->json([
                'message' => 'এই বিষয় এই Class-এর নয়।',
                'errors'  => ['subject_id' => ['এই Class-এর বিষয় বেছে নিন।']],
            ], 422);
        }

        if ($period->is_break) {
            return response()->json([
                'message' => "\"{$period->name}\" বিরতির সময়, এখানে ক্লাস বসানো যাবে না।",
            ], 422);
        }

        $teacherId = $d['teacher_id'] ?? null;

        if ($teacherId) {
            $teacher = User::where('id', $teacherId)->where('role', 'staff')->where('is_active', true)->first();
            if (!$teacher) {
                return response()->json([
                    'message' => 'এই শিক্ষক চালু নেই বা শিক্ষক নন।',
                    'errors'  => ['teacher_id' => ['অন্য শিক্ষক বেছে নিন।']],
                ], 422);
            }

            // একই শিক্ষক একই দিন-ঘণ্টায় অন্য Section-এ আছে কি?
            $clash = RoutineEntry::with('section:id,school_class_id,name')
                ->where('teacher_id', $teacherId)
                ->where('day', $d['day'])
                ->where('routine_period_id', $d['routine_period_id'])
                ->where('section_id', '!=', $d['section_id'])
                ->first();

            if ($clash) {
                return $this->teacherBusy($teacher->name, $clash, $period->name, (int) $d['day']);
            }
        }

        try {
            $entry = RoutineEntry::updateOrCreate(
                [
                    'section_id'        => $d['section_id'],
                    'day'               => $d['day'],
                    'routine_period_id' => $d['routine_period_id'],
                ],
                [
                    'subject_id' => $d['subject_id'],
                    'teacher_id' => $teacherId,
                    'room'       => $d['room'] ?? null,
                ]
            );
        } catch (QueryException $e) {
            // দুজন Admin একসাথে একই শিক্ষককে বসালে database-এর unique এটা আটকায়
            if ($e->getCode() === '23000') {
                return response()->json([
                    'message' => 'এই শিক্ষক এই সময়ে এইমাত্র অন্য ক্লাসে বসানো হয়েছে। পাতা নতুন করে খুলে আবার চেষ্টা করুন।',
                ], 422);
            }
            throw $e;
        }

        $entry->load(['subject:id,name', 'teacher:id,name']);
        ActivityLog::record('routine.saved', "রুটিন হালনাগাদ: {$section->name} — {$subject->name}", '🗓️');

        return response()->json([
            'message' => $entry->wasRecentlyCreated ? 'ক্লাস রুটিনে বসেছে।' : 'ক্লাস বদলানো হয়েছে।',
            'entry'   => RoutineService::formatEntry($entry),
        ], $entry->wasRecentlyCreated ? 201 : 200);
    }

    // DELETE /api/admin/routine/{entry}
    public function destroy(RoutineEntry $entry)
    {
        $entry->delete();
        ActivityLog::record('routine.removed', 'রুটিন থেকে একটি ক্লাস সরানো হয়েছে', '🗑️');

        return response()->json(['message' => 'ক্লাস রুটিন থেকে সরানো হয়েছে।']);
    }

    private function teacherBusy(string $teacherName, RoutineEntry $clash, string $periodName, int $day)
    {
        $className = SchoolClass::whereKey($clash->section->school_class_id)->value('name');
        $dayName   = collect(RoutineService::days())->firstWhere('key', $day)['name'] ?? '';

        return response()->json([
            'message' => "{$teacherName} {$dayName} {$periodName}-এ {$className} ({$clash->section->name})-তে আছেন। একই সময়ে দুই জায়গায় বসানো যাবে না।",
            'errors'  => ['teacher_id' => ['এই সময়ে শিক্ষক অন্য ক্লাসে ব্যস্ত।']],
        ], 422);
    }
}