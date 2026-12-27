<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdmissionApplyRequest;
use App\Models\AdmissionApplication;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Services\SmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdmissionPublicController extends Controller
{
    // ফর্মের Class-এর তালিকা (শুধু নাম, আর কিছু নয়)
    public function classes()
    {
        return response()->json(['classes' => SchoolClass::orderBy('id')->get(['id', 'name'])]);
    }

    public function apply(AdmissionApplyRequest $request)
    {
        // বট ফাঁদ-ঘর ভরে ফেলে: ভুয়া সফলতা দেখাই, কিছুই সংরক্ষণ করি না
        if ($request->filled('website')) {
            return response()->json(['message' => 'আবেদন জমা হয়েছে।', 'application_no' => 'ADM-' . now()->year . '-0000'], 201);
        }

        $data = $request->validated();
        unset($data['website']);
        $data['guardian_phone'] = AdmissionApplication::normalizePhone($data['guardian_phone']);

        // একই শিক্ষার্থীর অপেক্ষমাণ আবেদন থাকলে আবার নয়
        $dup = AdmissionApplication::where('status', 'pending')
            ->where('guardian_phone', $data['guardian_phone'])
            ->whereDate('date_of_birth', $data['date_of_birth'])
            ->whereRaw('LOWER(student_name) = ?', [mb_strtolower($data['student_name'])])
            ->first();

        if ($dup) {
            return response()->json([
                'message' => "এই শিক্ষার্থীর আবেদন আগেই জমা আছে। আবেদন নম্বর: {$dup->application_no}",
            ], 422);
        }

        $application = DB::transaction(function () use ($data) {
            $data['application_no'] = AdmissionApplication::nextNumber();
            return AdmissionApplication::create($data);
        });

        $school = SchoolSetting::current()->name;
        SmsService::send(
            $application->guardian_phone,
            "{$school}: ভর্তির আবেদন গৃহীত হয়েছে। আবেদন নম্বর {$application->application_no}। অবস্থা জানতে ওয়েবসাইটে এই নম্বর ও ফোন নম্বর দিন।",
            'admission.received'
        );

        return response()->json([
            'message'        => 'আপনার আবেদন জমা হয়েছে। আবেদন নম্বরটি সংরক্ষণ করুন।',
            'application_no' => $application->application_no,
        ], 201);
    }

    // আবেদনের অবস্থা: নম্বর ও ফোন, দুটোই মিলতে হবে
    public function status(Request $request)
    {
        $data = $request->validate([
            'application_no' => 'required|string|max:30',
            'guardian_phone' => 'required|string|max:20',
        ], [
            'application_no.required' => 'আবেদন নম্বর দিন।',
            'guardian_phone.required' => 'আবেদনে দেওয়া ফোন নম্বর দিন।',
        ]);

        $application = AdmissionApplication::with('schoolClass:id,name')
            ->where('application_no', strtoupper(trim($data['application_no'])))
            ->where('guardian_phone', AdmissionApplication::normalizePhone($data['guardian_phone']))
            ->first();

        // কোনটা ভুল তা বলি না, যাতে অনুমান করে খোঁজা না যায়
        if (!$application) {
            return response()->json(['message' => 'আবেদন নম্বর ও ফোন নম্বর মিলছে না।'], 404);
        }

        return response()->json([
            'application' => [
                'application_no' => $application->application_no,
                'student_name'   => $application->student_name,
                'class'          => $application->schoolClass?->name,
                'status'         => $application->status,
                'reject_reason'  => $application->status === 'rejected' ? $application->reject_reason : null,
                'applied_on'     => $application->created_at->toDateString(),
            ],
        ]);
    }
}