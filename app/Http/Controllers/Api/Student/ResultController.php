<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Services\ResultService;
use Illuminate\Http\Request;

class ResultController extends Controller
{
    // GET /api/student/results
    public function index(Request $request)
    {
        $student = $request->user()->student;
        if (!$student) {
            return response()->json(['results' => []]);
        }

        // শুধু প্রকাশিত পরীক্ষা, শুধু নিজের session-এর
        $exams = Exam::where('is_published', true)
            ->where('academic_session_id', $student->academic_session_id)
            ->orderByDesc('end_date')->get();

        $results = $exams->map(function ($exam) use ($student) {
            $sum = ResultService::forStudent($student, $exam);
            return [
                'exam'       => $exam->name,
                'full_marks' => $exam->full_marks,
                'date'       => $exam->end_date->format('Y-m-d'),
            ] + $sum;
        });

        return response()->json(['results' => $results]);
    }
}