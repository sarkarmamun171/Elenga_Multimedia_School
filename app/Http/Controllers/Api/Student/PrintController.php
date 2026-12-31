<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Api\FeeController;
use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Payment;
use App\Services\PrintData;
use Illuminate\Http\Request;

class PrintController extends Controller
{
    // GET /api/student/print/marksheet?exam_id=  — শুধু নিজের, শুধু প্রকাশিত পরীক্ষার
    public function marksheet(Request $request)
    {
        $request->validate(['exam_id' => ['required', 'integer']]);

        $student = $request->user()->student;
        if (!$student) {
            return response()->json(['message' => 'Student-এর তথ্য পাওয়া যায়নি।'], 404);
        }

        $exam = Exam::where('is_published', true)
            ->where('academic_session_id', $student->academic_session_id)
            ->find($request->exam_id);

        if (!$exam) {
            return response()->json(['message' => 'এই পরীক্ষার ফল পাওয়া যায়নি।'], 404);
        }

        return response()->json(PrintData::marksheet($student, $exam));
    }

    // GET /api/student/payments/{payment}/receipt — শুধু নিজের বিলের রশিদ
    public function receipt(Request $request, Payment $payment)
    {
        $student = $request->user()->student;

        if (!$student || (int) $payment->invoice->student_id !== (int) $student->id) {
            // অন্যের রশিদ চাইলে "নেই" বলা হয়, "তোমার নয়" নয়
            return response()->json(['message' => 'রশিদ পাওয়া যায়নি।'], 404);
        }

        // রশিদের আকার Admin/Staff-এর রশিদের হুবহু এক, তাই একই জায়গা থেকে নেওয়া
        return app(FeeController::class)->showReceipt($payment);
    }
}
