<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ExamRequest;
use App\Models\AcademicSession;
use App\Models\ActivityLog;
use App\Models\Exam;

class ExamController extends Controller
{
    // GET /api/{admin|staff}/exams — চলতি session-এর পরীক্ষা
    public function index()
    {
        $session = AcademicSession::where('is_current', true)->first();

        $exams = $session
            ? Exam::where('academic_session_id', $session->id)->withCount('marks')->orderByDesc('start_date')->get()
            : collect();

        return response()->json(['session' => $session?->name, 'exams' => $exams]);
    }

    // POST /api/admin/exams
    public function store(ExamRequest $request)
    {
        $session = AcademicSession::where('is_current', true)->first();
        if (!$session) {
            return response()->json(['message' => 'আগে একটি চলতি Academic Session ঠিক করুন।'], 422);
        }

        $data = $request->validated();

        if (Exam::where('academic_session_id', $session->id)->where('name', $data['name'])->exists()) {
            return response()->json([
                'message' => 'এই নামে পরীক্ষা আগেই আছে।',
                'errors'  => ['name' => ['এই নামে পরীক্ষা আগেই আছে।']],
            ], 422);
        }

        $exam = Exam::create($data + ['academic_session_id' => $session->id]);
        ActivityLog::record('exam.created', "নতুন পরীক্ষা: {$exam->name}", '📝');

        return response()->json(['message' => 'পরীক্ষা তৈরি হয়েছে।', 'exam' => $exam], 201);
    }

    // PUT /api/admin/exams/{exam}
    public function update(ExamRequest $request, Exam $exam)
    {
        $data = $request->validated();

        // নম্বর দেওয়া হয়ে গেলে পূর্ণমান বদলালে পুরোনো নম্বর অর্থহীন হয়ে যেত
        if ($exam->marks()->exists() && (int) $data['full_marks'] !== $exam->full_marks) {
            return response()->json([
                'message' => 'নম্বর দেওয়া হয়ে গেছে, তাই পূর্ণমান বদলানো যাবে না।',
                'errors'  => ['full_marks' => ['নম্বর দেওয়া হয়ে গেছে, পূর্ণমান বদলানো যাবে না।']],
            ], 422);
        }

        $duplicate = Exam::where('academic_session_id', $exam->academic_session_id)
            ->where('name', $data['name'])->where('id', '!=', $exam->id)->exists();
        if ($duplicate) {
            return response()->json([
                'message' => 'এই নামে পরীক্ষা আগেই আছে।',
                'errors'  => ['name' => ['এই নামে পরীক্ষা আগেই আছে।']],
            ], 422);
        }

        $exam->update($data);

        return response()->json(['message' => 'পরীক্ষা হালনাগাদ হয়েছে।', 'exam' => $exam]);
    }

    // DELETE /api/admin/exams/{exam}
    public function destroy(Exam $exam)
    {
        if ($exam->marks()->exists()) {
            return response()->json(['message' => 'এই পরীক্ষায় নম্বর দেওয়া আছে, মোছা যাবে না।'], 422);
        }

        $name = $exam->name;
        $exam->delete();
        ActivityLog::record('exam.deleted', "পরীক্ষা মুছে ফেলা হয়েছে: {$name}", '🗑️');

        return response()->json(['message' => 'পরীক্ষা মুছে ফেলা হয়েছে।']);
    }

    // PATCH /api/admin/exams/{exam}/toggle-publish — ফল প্রকাশ/অপ্রকাশ
    public function togglePublish(Exam $exam)
    {
        $exam->is_published = !$exam->is_published;
        $exam->save();

        ActivityLog::record(
            $exam->is_published ? 'exam.published' : 'exam.unpublished',
            $exam->is_published ? "ফল প্রকাশিত: {$exam->name}" : "ফল অপ্রকাশিত করা হয়েছে: {$exam->name}",
            $exam->is_published ? '📢' : '🔒'
        );

        return response()->json([
            'message'      => $exam->is_published ? 'ফল প্রকাশ করা হয়েছে। এখন Student-রা দেখতে পাবে।' : 'ফল অপ্রকাশিত করা হয়েছে।',
            'is_published' => $exam->is_published,
        ]);
    }
}