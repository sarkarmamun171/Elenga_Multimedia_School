<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ApproveAdmissionRequest;
use App\Models\AcademicSession;
use App\Models\ActivityLog;
use App\Models\AdmissionApplication;
use App\Models\SchoolSetting;
use App\Services\SmsService;
use App\Services\StudentEnrollment;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdmissionController extends Controller
{
    // GET /api/admin/admissions?status=&search=&page=
    public function index(Request $request)
    {
        $query = AdmissionApplication::with(['schoolClass:id,name', 'student:id,student_code', 'reviewer:id,name'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = $request->search;
                $digits = preg_replace('/\D/', '', $s);
                $q->where(function ($w) use ($s, $digits) {
                    $w->where('student_name', 'like', "%{$s}%")
                      ->orWhere('application_no', 'like', "%{$s}%");
                    if ($digits !== '') {
                        $w->orWhere('guardian_phone', 'like', "%{$digits}%");
                    }
                });
            })
            ->latest('id');

        $page = $query->paginate(10)->through(fn ($a) => $this->format($a));

        return response()->json([
            'applications' => $page->items(),
            'meta'         => [
                'current_page' => $page->currentPage(),
                'last_page'    => $page->lastPage(),
                'total'        => $page->total(),
            ],
            'counts' => [
                'pending'  => AdmissionApplication::where('status', 'pending')->count(),
                'approved' => AdmissionApplication::where('status', 'approved')->count(),
                'rejected' => AdmissionApplication::where('status', 'rejected')->count(),
            ],
        ]);
    }

    // POST /api/admin/admissions/{application}/approve
    public function approve(ApproveAdmissionRequest $request, AdmissionApplication $application)
    {
        $session = AcademicSession::where('is_current', true)->first();
        if (!$session) {
            return response()->json(['message' => 'আগে একটি চলতি Academic Session ঠিক করুন।'], 422);
        }

        $data = $request->validated();

        try {
            $result = DB::transaction(function () use ($application, $data, $session, $request) {
                // দুজন Admin একসাথে Approve করলে একজনই পারবে
                $fresh = AdmissionApplication::lockForUpdate()->find($application->id);
                if ($fresh->status !== 'pending') {
                    return null;
                }

                [$student, $password] = StudentEnrollment::enroll([
                    'name'            => $fresh->student_name,
                    'school_class_id' => $data['school_class_id'] ?? $fresh->school_class_id,
                    'section_id'      => $data['section_id'],
                    'roll'            => $data['roll'],
                    'guardian_name'   => $fresh->guardian_name,
                    'guardian_phone'  => $fresh->guardian_phone,
                    'date_of_birth'   => $fresh->date_of_birth->toDateString(),
                    'gender'          => $fresh->gender,
                    'address'         => $fresh->address,
                    'admission_date'  => $data['admission_date'] ?? now()->toDateString(),
                ], $session);

                $fresh->update([
                    'status'      => 'approved',
                    'student_id'  => $student->id,
                    'reviewed_by' => $request->user()->id,
                    'reviewed_at' => now(),
                ]);

                return [$student, $password];
            });
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                return response()->json([
                    'message' => 'এই Class ও Section-এ এই Roll আগেই আছে।',
                    'errors'  => ['roll' => ['এই Roll আগেই ব্যবহৃত।']],
                ], 422);
            }
            throw $e;
        }

        if ($result === null) {
            return response()->json(['message' => 'এই আবেদন আগেই নিষ্পত্তি হয়েছে।'], 422);
        }

        [$student, $password] = $result;
        $student->load(['user', 'schoolClass', 'section']);

        $school = SchoolSetting::current()->name;
        SmsService::send(
            $student->guardian_phone,
            "{$school}: {$student->user->name}-এর ভর্তি গৃহীত হয়েছে। Student ID: {$student->student_code}, পাসওয়ার্ড: {$password}। প্রথমবার ঢুকে পাসওয়ার্ড বদলে নিন।",
            'admission.approved',
            "{$school}: {$student->user->name}-এর ভর্তি গৃহীত হয়েছে। Student ID: {$student->student_code}, পাসওয়ার্ড: ******।" // লগে পাসওয়ার্ড থাকে না
        );

        ActivityLog::record('admission.approved', "ভর্তি গৃহীত: {$student->user->name} ({$student->schoolClass->name})", '🎓');

        return response()->json([
            'message' => 'আবেদন গৃহীত হয়েছে ও Student তৈরি হয়েছে।',
            'student' => [
                'id'      => $student->id,
                'name'    => $student->user->name,
                'class'   => $student->schoolClass->name,
                'section' => $student->section->name,
                'roll'    => $student->roll,
            ],
            // এই পাসওয়ার্ড শুধু এখানেই একবার দেখা যায়, Database-এ শুধু hash থাকে
            'credentials' => [
                'student_code' => $student->student_code,
                'password'     => $password,
                'note'         => 'পাসওয়ার্ডটি এখনই লিখে বা ছাপিয়ে নিন। এটি আর দেখা যাবে না।',
            ],
        ]);
    }

    // POST /api/admin/admissions/{application}/reject
    public function reject(Request $request, AdmissionApplication $application)
    {
        $data = $request->validate(
            ['reason' => 'required|string|max:255'],
            ['reason.required' => 'বাতিলের কারণ লিখুন।']
        );

        $done = DB::transaction(function () use ($application, $data, $request) {
            $fresh = AdmissionApplication::lockForUpdate()->find($application->id);
            if ($fresh->status !== 'pending') {
                return false;
            }
            $fresh->update([
                'status'        => 'rejected',
                'reject_reason' => $data['reason'],
                'reviewed_by'   => $request->user()->id,
                'reviewed_at'   => now(),
            ]);
            return true;
        });

        if (!$done) {
            return response()->json(['message' => 'এই আবেদন আগেই নিষ্পত্তি হয়েছে।'], 422);
        }

        $school = SchoolSetting::current()->name;
        SmsService::send(
            $application->guardian_phone,
            "{$school}: আবেদন {$application->application_no} গৃহীত হয়নি। কারণ: {$data['reason']}। বিস্তারিত জানতে স্কুল অফিসে যোগাযোগ করুন।",
            'admission.rejected'
        );

        ActivityLog::record('admission.rejected', "ভর্তির আবেদন বাতিল: {$application->student_name}", '🚫');

        return response()->json(['message' => 'আবেদন বাতিল করা হয়েছে।']);
    }

    private function format(AdmissionApplication $a): array
    {
        return [
            'id'              => $a->id,
            'application_no'  => $a->application_no,
            'student_name'    => $a->student_name,
            'date_of_birth'   => $a->date_of_birth->format('Y-m-d'),
            'gender'          => $a->gender,
            'school_class_id' => $a->school_class_id,
            'class'           => $a->schoolClass?->name,
            'guardian_name'   => $a->guardian_name,
            'guardian_phone'  => $a->guardian_phone,
            'address'         => $a->address,
            'previous_school' => $a->previous_school,
            'status'          => $a->status,
            'reject_reason'   => $a->reject_reason,
            'student_code'    => $a->student?->student_code,
            'reviewed_by'     => $a->reviewer?->name,
            'created_at'      => $a->created_at->toDateString(),
        ];
    }
}