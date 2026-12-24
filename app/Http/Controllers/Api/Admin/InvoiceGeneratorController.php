<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\GenerateInvoicesRequest;
use App\Models\AcademicSession;
use App\Models\ActivityLog;
use App\Models\FeeStructure;
use App\Models\Invoice;
use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class InvoiceGeneratorController extends Controller
{
    // POST /api/admin/invoices/generate
    // একটি Class (বা Section)-এর সব Student-এর জন্য একসাথে বিল
    public function generate(GenerateInvoicesRequest $request)
    {
        $data = $request->validated();

        $session = AcademicSession::where('is_current', true)->first();
        if (!$session) {
            return response()->json(['message' => 'আগে একটি চলতি Academic Session ঠিক করুন।'], 422);
        }

        $structures = FeeStructure::where('academic_session_id', $session->id)
            ->where('school_class_id', $data['school_class_id'])->get();
        if ($structures->isEmpty()) {
            return response()->json(['message' => 'এই Class-এর জন্য কোনো ফি নির্ধারণ করা নেই।'], 422);
        }

        $students = Student::where('academic_session_id', $session->id)
            ->where('school_class_id', $data['school_class_id'])
            ->when(!empty($data['section_id']), fn ($q) => $q->where('section_id', $data['section_id']))
            ->whereHas('user', fn ($q) => $q->where('is_active', true))   // বন্ধ account-এর বিল নয়
            ->pluck('id');
        if ($students->isEmpty()) {
            return response()->json(['message' => 'এই Class-Section-এ কোনো সক্রিয় Student নেই।'], 422);
        }

        $now = now();
        $rows = [];
        foreach ($structures as $fs) {
            $monthly = $fs->frequency === 'monthly';
            $day = str_pad((string) min($fs->due_day, 28), 2, '0', STR_PAD_LEFT);
            $dueDate = Carbon::createFromFormat('Y-m-d', "{$data['month']}-{$day}")->format('Y-m-d');
            $title = $monthly ? "{$fs->name} ({$data['month']})" : $fs->name;

            foreach ($students as $studentId) {
                $rows[] = [
                    'student_id'       => $studentId,
                    'fee_structure_id' => $fs->id,
                    'title'            => $title,
                    'period'           => $monthly ? $data['month'] : 'once',
                    'amount'           => $fs->amount,
                    'paid_amount'      => 0,
                    'due_date'         => $dueDate,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ];
            }
        }

        // insertOrIgnore: unique নিয়মে আগে থেকে থাকা বিল নিজে থেকে বাদ পড়ে। তাই আবার চালালে ডুপ্লিকেট হয় না
        $created = 0;
        DB::transaction(function () use ($rows, &$created) {
            foreach (array_chunk($rows, 500) as $chunk) {
                $created += Invoice::insertOrIgnore($chunk);
            }
        });

        $class = SchoolClass::find($data['school_class_id']);
        ActivityLog::record('invoices.generated', "বিল তৈরি: {$class->name}, {$data['month']} ({$created} টি)", '🧾');

        return response()->json([
            'message' => $created > 0
                ? "{$created} টি নতুন বিল তৈরি হয়েছে।"
                : 'সব বিল আগেই তৈরি করা আছে, নতুন কিছু তৈরি হয়নি।',
            'created' => $created,
            'skipped' => count($rows) - $created,
        ]);
    }
}