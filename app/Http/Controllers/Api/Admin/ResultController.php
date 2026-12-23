<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Mark;
use App\Models\Student;
use App\Models\Subject;
use App\Services\GradeCalculator;
use Illuminate\Http\Request;

class ResultController extends Controller
{
    // GET /api/admin/results?exam_id=&class_id=&section_id=
    public function index(Request $request)
    {
        $request->validate([
            'exam_id'    => 'required|exists:exams,id',
            'class_id'   => 'required|exists:school_classes,id',
            'section_id' => 'required|exists:sections,id',
        ]);

        $exam = Exam::findOrFail($request->exam_id);

        $subjects = Subject::where('school_class_id', $request->class_id)->orderBy('name')->get();

        $students = Student::with('user:id,name')
            ->where('academic_session_id', $exam->academic_session_id)
            ->where('school_class_id', $request->class_id)
            ->where('section_id', $request->section_id)
            ->orderBy('roll')->get();

        // একবারে সব নম্বর এনে Student অনুযায়ী ভাগ (প্রতিজনের জন্য আলাদা query নয়)
        $marks = Mark::where('exam_id', $exam->id)
            ->whereIn('student_id', $students->pluck('id'))
            ->get()->groupBy('student_id');

        $list = $students->map(function ($s) use ($subjects, $marks, $exam) {
            $byStudent = ($marks[$s->id] ?? collect())->keyBy('subject_id');
            $sum = GradeCalculator::summarize($subjects, $byStudent, $exam->full_marks);

            return [
                'student_id' => $s->id,
                'roll'       => $s->roll,
                'name'       => $s->user->name,
                'total'      => $sum['total'],
                'gpa'        => $sum['gpa'],
                'passed'     => $sum['passed'],
                'complete'   => $sum['complete'],
                'rank'       => null,
            ];
        });

        // মেধাক্রম: পাস আগে, তারপর GPA, তারপর মোট নম্বর। অসম্পূর্ণ ফলের ক্রম নেই
        $ranked = $list->filter(fn ($r) => $r['complete'] && $r['passed'])
            ->sortBy([['gpa', 'desc'], ['total', 'desc']])
            ->values();
        $rankMap = [];
        foreach ($ranked as $i => $r) {
            $rankMap[$r['student_id']] = $i + 1;
        }
        $list = $list->map(function ($r) use ($rankMap) {
            $r['rank'] = $rankMap[$r['student_id']] ?? null;
            return $r;
        });

        return response()->json([
            'exam'     => ['id' => $exam->id, 'name' => $exam->name, 'is_published' => $exam->is_published, 'full_marks' => $exam->full_marks],
            'subjects' => $subjects->count(),
            'results'  => $list->values(),
        ]);
    }
}