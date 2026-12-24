<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentRequest;
use App\Models\AcademicSession;
use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\SchoolSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Auth\Middleware\Authenticate;

class FeeController extends Controller
{
    private function status(float $amount, float $paid): string
    {
        if (round($amount - $paid, 2) <= 0) return 'paid';
        return $paid > 0 ? 'partial' : 'unpaid';
    }

    private function format(Invoice $i): array
    {
        $amount = (float) $i->amount;
        $paid   = (float) $i->paid_amount;
        $due    = round($amount - $paid, 2);

        return [
            'id'         => $i->id,
            'student_id' => $i->student_id,
            'student'    => $i->student->user->name,
            'roll'       => $i->student->roll,
            'class'      => $i->student->schoolClass->name,
            'section'    => $i->student->section->name,
            'title'      => $i->title,
            'period'     => $i->period,
            'amount'     => $amount,
            'paid'       => $paid,
            'due'        => $due,
            'status'     => $this->status($amount, $paid),
            'due_date'   => $i->due_date->format('Y-m-d'),
            'overdue'    => $due > 0 && $i->due_date->lt(today()),
        ];
    }

    // GET /api/{admin|staff}/invoices?class_id=&section_id=&status=&month=&search=&page=
    public function invoices(Request $request)
    {
        $session = AcademicSession::where('is_current', true)->first();
        if (!$session) {
            return response()->json([
                'invoices' => [], 'meta' => ['current_page' => 1, 'last_page' => 1, 'total' => 0],
                'summary' => ['billed' => 0, 'collected' => 0, 'due' => 0], 'session' => null,
            ]);
        }

        $query = Invoice::with(['student.user:id,name', 'student.schoolClass:id,name', 'student.section:id,name'])
            ->whereHas('student', function ($q) use ($request, $session) {
                $q->where('academic_session_id', $session->id)
                  ->when($request->filled('class_id'), fn ($w) => $w->where('school_class_id', $request->class_id))
                  ->when($request->filled('section_id'), fn ($w) => $w->where('section_id', $request->section_id))
                  ->when($request->filled('search'), function ($w) use ($request) {
                      $s = $request->search;
                      $w->where(function ($x) use ($s) {
                          $x->where('roll', $s)
                            ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$s}%"));
                      });
                  });
            })
            ->when($request->filled('month'), fn ($q) => $q->where('period', $request->month))
            ->when($request->status === 'unpaid', fn ($q) => $q->where('paid_amount', 0))
            ->when($request->status === 'partial', fn ($q) => $q->where('paid_amount', '>', 0)->whereColumn('paid_amount', '<', 'amount'))
            ->when($request->status === 'paid', fn ($q) => $q->whereColumn('paid_amount', '>=', 'amount'))
            ->orderBy('due_date')->orderBy('id');

        // মোট হিসাব (একই ছাঁকনিতে), তালিকা আনার আগে
        $totals = (clone $query)->toBase()
            ->selectRaw('COALESCE(SUM(amount),0) as billed, COALESCE(SUM(paid_amount),0) as collected')
            ->first();

        $page = $query->paginate(15)->through(fn ($i) => $this->format($i));

        return response()->json([
            'session'  => $session->name,
            'invoices' => $page->items(),
            'meta'     => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
            'summary'  => [
                'billed'    => (float) $totals->billed,
                'collected' => (float) $totals->collected,
                'due'       => round((float) $totals->billed - (float) $totals->collected, 2),
            ],
        ]);
    }

    // POST /api/{admin|staff}/payments
    public function pay(PaymentRequest $request)
    {
        $data = $request->validated();

        // lockForUpdate: একই বিলে দুজন একসাথে টাকা নিলে একজন অপেক্ষা করে, বকেয়ার বেশি যায় না
        $result = DB::transaction(function () use ($data) {
            $invoice = Invoice::lockForUpdate()->findOrFail($data['invoice_id']);
            $due = round((float) $invoice->amount - (float) $invoice->paid_amount, 2);
            $amount = round((float) $data['amount'], 2);

            if ($due <= 0) {
                return ['error' => 'এই বিল আগেই সম্পূর্ণ পরিশোধিত।'];
            }
            if ($amount > $due) {
                return ['error' => "বকেয়া মাত্র ৳{$due}। এর বেশি টাকা নেওয়া যাবে না।"];
            }

            $payment = Payment::create([
                'invoice_id'  => $invoice->id,
                'amount'      => $amount,
                'paid_on'     => $data['paid_on'],
                'method'      => $data['method'],
                'reference'   => $data['reference'] ?? null,
                'note'        => $data['note'] ?? null,
                'received_by' => auth()->id(),
            ]);
            $payment->update(['receipt_no' => 'RCP-' . str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT)]);

            $invoice->update(['paid_amount' => round((float) $invoice->paid_amount + $amount, 2)]);

            return ['payment' => $payment];
        });

        if (isset($result['error'])) {
            return response()->json([
                'message' => $result['error'],
                'errors'  => ['amount' => [$result['error']]],
            ], 422);
        }

        $payment = $result['payment'];
        $receipt = $this->receipt($payment);
        ActivityLog::record('payment.received', "৳{$payment->amount} আদায়: {$receipt['student']['name']} ({$payment->receipt_no})", '💰');

        return response()->json(['message' => 'টাকা জমা নেওয়া হয়েছে।', 'receipt' => $receipt], 201);
    }

    // GET /api/{admin|staff}/payments/{payment}/receipt
    public function showReceipt(Payment $payment)
    {
        return response()->json(['receipt' => $this->receipt($payment)]);
    }

    private function receipt(Payment $p): array
    {
        $p->load(['invoice.student.user', 'invoice.student.schoolClass', 'invoice.student.section', 'receiver']);
        $inv = $p->invoice;
        $school = SchoolSetting::current();

        return [
            'receipt_no' => $p->receipt_no,
            'school'     => $school->only(['name', 'address', 'phone']),
            'student'    => [
                'name'    => $inv->student->user->name,
                'class'   => $inv->student->schoolClass->name,
                'section' => $inv->student->section->name,
                'roll'    => $inv->student->roll,
            ],
            'invoice'    => [
                'title'  => $inv->title,
                'amount' => (float) $inv->amount,
                'paid'   => (float) $inv->paid_amount,
                'due'    => round((float) $inv->amount - (float) $inv->paid_amount, 2),
            ],
            'payment'    => [
                'amount'    => (float) $p->amount,
                'paid_on'   => $p->paid_on->format('Y-m-d'),
                'method'    => $p->method,
                'reference' => $p->reference,
            ],
            'received_by' => $p->receiver?->name,
        ];
    }
}