<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\FeeStructureRequest;
use App\Models\AcademicSession;
use App\Models\ActivityLog;
use App\Models\FeeStructure;
use Illuminate\Http\Request;

class FeeStructureController extends Controller
{
    // GET /api/admin/fee-structures?class_id=
    public function index(Request $request)
    {
        $session = AcademicSession::where('is_current', true)->first();

        $items = $session
            ? FeeStructure::with('schoolClass:id,name')
                ->where('academic_session_id', $session->id)
                ->when($request->filled('class_id'), fn ($q) => $q->where('school_class_id', $request->class_id))
                ->orderBy('school_class_id')->orderBy('name')->get()
            : collect();

        return response()->json(['session' => $session?->name, 'fee_structures' => $items]);
    }

    // POST /api/admin/fee-structures
    public function store(FeeStructureRequest $request)
    {
        $session = AcademicSession::where('is_current', true)->first();
        if (!$session) {
            return response()->json(['message' => 'আগে একটি চলতি Academic Session ঠিক করুন।'], 422);
        }

        $data = $request->validated();

        $exists = FeeStructure::where('academic_session_id', $session->id)
            ->where('school_class_id', $data['school_class_id'])
            ->where('name', $data['name'])->exists();
        if ($exists) {
            return response()->json([
                'message' => 'এই Class-এ এই নামের ফি আগেই আছে।',
                'errors'  => ['name' => ['এই Class-এ এই নামের ফি আগেই আছে।']],
            ], 422);
        }

        $fee = FeeStructure::create([
            'academic_session_id' => $session->id,
            'school_class_id'     => $data['school_class_id'],
            'name'                => $data['name'],
            'amount'              => $data['amount'],
            'frequency'           => $data['frequency'],
            'due_day'             => $data['due_day'] ?? 10,
        ]);

        ActivityLog::record('fee.structure_created', "নতুন ফি: {$fee->name} (৳{$fee->amount})", '💳');

        return response()->json(['message' => 'ফি যুক্ত হয়েছে।', 'fee_structure' => $fee], 201);
    }

    // PUT /api/admin/fee-structures/{feeStructure}
    public function update(FeeStructureRequest $request, FeeStructure $feeStructure)
    {
        $data = $request->validated();

        // শুধু টাকা/তারিখ বদলানো যাবে; বিল তৈরি হয়ে গেলে Class বা ধরন বদলানো যাবে না
        if ($feeStructure->invoices()->exists()
            && ((int) $data['school_class_id'] !== $feeStructure->school_class_id
                || $data['frequency'] !== $feeStructure->frequency)) {
            return response()->json([
                'message' => 'এই ফি থেকে বিল তৈরি হয়ে গেছে, তাই Class বা ধরন বদলানো যাবে না।'
            ], 422);
        }

        $feeStructure->update([
            'school_class_id' => $data['school_class_id'],
            'name'            => $data['name'],
            'amount'          => $data['amount'],
            'frequency'       => $data['frequency'],
            'due_day'         => $data['due_day'] ?? $feeStructure->due_day,
        ]);

        return response()->json([
            'message' => 'ফি হালনাগাদ হয়েছে। (আগে তৈরি হওয়া বিলের টাকা বদলায়নি)',
            'fee_structure' => $feeStructure,
        ]);
    }

    // DELETE /api/admin/fee-structures/{feeStructure}
    public function destroy(FeeStructure $feeStructure)
    {
        if ($feeStructure->invoices()->exists()) {
            return response()->json(['message' => 'এই ফি থেকে বিল তৈরি হয়ে গেছে, মোছা যাবে না।'], 422);
        }

        $feeStructure->delete();

        return response()->json(['message' => 'ফি মুছে ফেলা হয়েছে।']);
    }
}