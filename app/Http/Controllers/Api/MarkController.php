<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MarkRequest;
use App\Models\ActivityLog;
use App\Models\Exam;
use App\Models\Mark;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MarkController extends Controller
{
    // GET /api/{admin|staff}/marks?exam_id=&class_id=&section_id=&subject_id=
    public function index(Request $request)
    {
        $request->validate([
            'exam_id'    => 'required|exists:exams,id',
            'class_id'   => 'required|exists:school_classes,id',
            'section_id' => 'required|exists:sections,id',
            'subject_id' => 'required|exists:subjects,id',
        ]);

        $exam = Exam::findOrFail($request->exam_id);

        if (!Subject::where('id', $request->subject_id)->where('school_class_id', $request->class_id)->exists()) {
            return response()->json(['message' => 'এই বিষয় নির্বাচিত Class-এর নয়।'], 422);
        }

        $students = Student::with('user:id,name')
            ->where('academic_session_id', $exam->academic_session_id)
            ->where('school_class_id', $request->class_id)
            ->where('section_id', $request->section_id)
            ->whereHas('user', fn ($q) => $q->where('is_active', true))
            ->orderBy('roll')
            ->get();

        $existing = Mark::where('exam_id', $exam->id)
            ->where('subject_id', $request->subject_id)
            ->whereIn('student_id', $students->pluck('id'))
            ->get()->keyBy('student_id');

        return response()->json([
            'full_marks'   => $exam->full_marks,
            'is_published' => $exam->is_published,
            'students'     => $students->map(fn ($s) => [
                'student_id' => $s->id,
                'roll'       => $s->roll,
                'name'       => $s->user->name,
                'marks'      => isset($existing[$s->id]) && $existing[$s->id]->marks !== null
                                    ? (float) $existing[$s->id]->marks : null,
                'is_absent'  => $existing[$s->id]->is_absent ?? false,
            ]),
        ]);
    }

    // POST /api/{admin|staff}/marks
    public function store(MarkRequest $request)
    {
        $data = $request->validated();

        DB::transaction(function () use ($data) {
            foreach ($data['records'] as $r) {
                $absent = (bool) ($r['is_absent'] ?? false);
                $marks  = ($absent || !isset($r['marks']) || $r['marks'] === '') ? null : $r['marks'];

                Mark::updateOrCreate(
                    ['exam_id' => $data['exam_id'], 'student_id' => $r['student_id'], 'subject_id' => $data['subject_id']],
                    ['marks' => $marks, 'is_absent' => $absent, 'entered_by' => auth()->id()]
                );
            }
        });

        $exam = Exam::find($data['exam_id']);
        $subject = Subject::find($data['subject_id']);
        ActivityLog::record('marks.saved', "নম্বর সংরক্ষণ: {$exam->name} · {$subject->name} (" . count($data['records']) . " জন)", '✍️');

        return response()->json(['message' => 'নম্বর সংরক্ষণ হয়েছে।']);
    }
}