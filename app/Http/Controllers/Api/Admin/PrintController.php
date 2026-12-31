<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Exam;
use App\Models\Student;
use App\Services\PrintData;
use Illuminate\Http\Request;

class PrintController extends Controller
{
    // GET /api/admin/print/marksheet?student_id=&exam_id=
    public function marksheet(Request $request)
    {
        $d = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'exam_id'    => ['required', 'integer', 'exists:exams,id'],
        ]);

        $student = Student::findOrFail($d['student_id']);
        $exam    = Exam::findOrFail($d['exam_id']);

        if ((int) $exam->academic_session_id !== (int) $student->academic_session_id) {
            return response()->json([
                'message' => 'এই পরীক্ষা এই Student-এর Session-এর নয়।',
            ], 422);
        }

        return response()->json(PrintData::marksheet($student, $exam));
    }

    // GET /api/admin/print/id-cards?student_id=   (একজন)
    // GET /api/admin/print/id-cards?class_id=&section_id=   (পুরো Section)
    public function idCards(Request $request)
    {
        $d = $request->validate([
            'student_id' => ['nullable', 'integer', 'exists:students,id'],
            'class_id'   => ['required_without:student_id', 'nullable', 'integer', 'exists:school_classes,id'],
            'section_id' => ['required_without:student_id', 'nullable', 'integer', 'exists:sections,id'],
        ]);

        $session = AcademicSession::where('is_current', true)->first();
        if (!$session) {
            return response()->json(['message' => 'আগে একটি চলতি Academic Session ঠিক করুন।'], 422);
        }

        $students = Student::with(['user:id,name,is_active', 'schoolClass:id,name', 'section:id,name'])
            ->where('academic_session_id', $session->id)
            ->whereHas('user', fn ($u) => $u->where('is_active', true))
            ->when(!empty($d['student_id']), fn ($q) => $q->whereKey($d['student_id']))
            ->when(empty($d['student_id']), fn ($q) => $q
                ->where('school_class_id', $d['class_id'])
                ->where('section_id', $d['section_id']))
            ->orderBy('roll')
            ->get();

        return response()->json([
            'school'  => PrintData::school(),
            'session' => $session->name,
            'cards'   => $students->map(fn ($s) => PrintData::idCard($s))->values(),
        ]);
    }
}
