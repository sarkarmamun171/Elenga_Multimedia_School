<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class FeeController extends Controller
{
    // GET /api/student/fees
    public function index(Request $request)
    {
        $student = $request->user()->student;
        if (!$student) {
            return response()->json(['summary' => null, 'invoices' => []]);
        }

        $invoices = $student->invoices()->with('payments')->orderBy('due_date')->get();

        $billed = (float) $invoices->sum('amount');
        $paid   = (float) $invoices->sum('paid_amount');

        return response()->json([
            'summary'  => [
                'billed' => $billed,
                'paid'   => $paid,
                'due'    => round($billed - $paid, 2),
            ],
            'invoices' => $invoices->map(function ($i) {
                $due = round((float) $i->amount - (float) $i->paid_amount, 2);
                return [
                    'id'       => $i->id,
                    'title'    => $i->title,
                    'amount'   => (float) $i->amount,
                    'paid'     => (float) $i->paid_amount,
                    'due'      => $due,
                    'due_date' => $i->due_date->format('Y-m-d'),
                    'overdue'  => $due > 0 && $i->due_date->lt(today()),
                   'payments' => $i->payments->map(fn ($p) => [
                        'id'         => $p->id,          // ← নতুন
                        'receipt_no' => $p->receipt_no,
                        'amount'     => (float) $p->amount,
                        'paid_on'    => $p->paid_on->format('Y-m-d'),
                        'method'     => $p->method,
                    ])->values(),
                ];
            })->values(),
        ]);
    }
}