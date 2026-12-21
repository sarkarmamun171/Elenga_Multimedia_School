<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AttendanceRequest;
use App\Models\AcademicSession;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceController extends Controller
{
    // GET /api/{admin|staff}/attendance?class_id=&section_id=&date=2026-12-21
    // Student তালিকা + ওই দিনের আগের রেকর্ড (থাকলে)
    public function index(Request $request)
    {
        $request->validate([
            'class_id'   => 'required|exists:school_classes,id',
            'section_id' => 'required|exists:sections,id',
            'date'       => 'required|date',
        ]);

        $session = AcademicSession::where('is_current', true)->first();
        if (!$session) {
            return response()->json(['message' => 'আগে একটি চলতি Academic Session ঠিক করুন।'], 422);
        }

        $students = Student::with('user:id,name')
            ->where('academic_session_id', $session->id)
            ->where('school_class_id', $request->class_id)
            ->where('section_id', $request->section_id)
            ->whereHas('user', fn ($q) => $q->where('is_active', true))   // বন্ধ account বাদ
            ->orderBy('roll')
            ->get();

        // ওই দিনের জমা দেওয়া রেকর্ড: [student_id => রেকর্ড]
        $existing = Attendance::whereIn('student_id', $students->pluck('id'))
            ->whereDate('date', $request->date)
            ->get()
            ->keyBy('student_id');

        return response()->json([
            'taken' => $existing->isNotEmpty(),
            'students' => $students->map(fn ($s) => [
                'student_id' => $s->id,
                'roll'       => $s->roll,
                'name'       => $s->user->name,
                'status'     => $existing[$s->id]->status ?? null,
                'note'       => $existing[$s->id]->note ?? null,
            ]),
        ]);
    }

    // POST /api/{admin|staff}/attendance — জমা বা হালনাগাদ
    public function store(AttendanceRequest $request)
    {
        $data = $request->validated();

        DB::transaction(function () use ($data) {
            foreach ($data['records'] as $r) {
                Attendance::updateOrCreate(
                    ['student_id' => $r['student_id'], 'date' => $data['date']],
                    [
                        'school_class_id' => $data['school_class_id'],
                        'section_id'      => $data['section_id'],
                        'status'          => $r['status'],
                        'note'            => $r['note'] ?? null,
                        'taken_by'        => auth()->id(),
                    ]
                );
            }
        });

        $absent = collect($data['records'])->where('status', 'absent')->count();
        ActivityLog::record(
            'attendance.taken',
            "উপস্থিতি নেওয়া হয়েছে ({$data['date']}): মোট " . count($data['records']) . " জন, অনুপস্থিত {$absent} জন",
            '🗓️'
        );

        return response()->json(['message' => 'উপস্থিতি সংরক্ষণ হয়েছে।']);
    }
}