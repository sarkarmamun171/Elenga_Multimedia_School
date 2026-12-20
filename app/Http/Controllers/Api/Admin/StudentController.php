<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StudentRequest;
use App\Models\AcademicSession;
use App\Models\ActivityLog;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class StudentController extends Controller
{
    // একজন Student-কে JSON-এ কীভাবে দেখাবে (এক জায়গায়, তিন জায়গায় ব্যবহার)
    private function format(Student $s): array
    {
        return [
            'id'              => $s->id,
            'user_id'         => $s->user_id,
            'name'            => $s->user->name,
            'email'           => $s->user->email,
            'is_active'       => $s->user->is_active,
            'school_class_id' => $s->school_class_id,
            'class'           => $s->schoolClass->name,
            'section_id'      => $s->section_id,
            'section'         => $s->section->name,
            'roll'            => $s->roll,
            'guardian_name'   => $s->guardian_name,
            'guardian_phone'  => $s->guardian_phone,
            'date_of_birth'   => $s->date_of_birth?->format('Y-m-d'),
            'gender'          => $s->gender,
            'address'         => $s->address,
            'admission_date'  => $s->admission_date->format('Y-m-d'),
        ];
    }

    // GET /api/admin/students?search=&class_id=&section_id=&page=
    public function index(Request $request)
    {
        $current = AcademicSession::where('is_current', true)->first();

        $query = Student::with(['user:id,name,email,is_active', 'schoolClass:id,name', 'section:id,name'])
            ->when($current, fn ($q) => $q->where('academic_session_id', $current->id))
            ->when($request->filled('class_id'), fn ($q) => $q->where('school_class_id', $request->class_id))
            ->when($request->filled('section_id'), fn ($q) => $q->where('section_id', $request->section_id))
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = $request->search;
                $q->where(function ($w) use ($s) {
                    $w->where('roll', $s)
                      ->orWhere('guardian_phone', 'like', "%{$s}%")
                      ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$s}%")
                                                         ->orWhere('email', 'like', "%{$s}%"));
                });
            })
            ->orderBy('school_class_id')->orderBy('section_id')->orderBy('roll');

        $page = $query->paginate(10)->through(fn ($s) => $this->format($s));

        return response()->json([
            'students' => $page->items(),
            'meta'     => [
                'current_page' => $page->currentPage(),
                'last_page'    => $page->lastPage(),
                'total'        => $page->total(),
            ],
            'session'  => $current?->name,
        ]);
    }

    // POST /api/admin/students — ভর্তি
    public function store(StudentRequest $request)
    {
        $session = AcademicSession::where('is_current', true)->first();
        if (!$session) {
            return response()->json([
                'message' => 'আগে একটি চলতি Academic Session ঠিক করুন।'
            ], 422);
        }

        $data = $request->validated();

        try {
            // দুটো টেবিলে একসাথে: হয় দুটোই হবে, নয় কোনোটাই না
            $student = DB::transaction(function () use ($data, $session) {
                $user = User::create([
                    'name'      => $data['name'],
                    'email'     => $data['email'],
                    'password'  => Hash::make($data['password']),
                    'role'      => 'student',
                    'is_active' => true,
                ]);

                return Student::create([
                    'user_id'             => $user->id,
                    'school_class_id'     => $data['school_class_id'],
                    'section_id'          => $data['section_id'],
                    'academic_session_id' => $session->id,
                    'roll'                => $data['roll'],
                    'guardian_name'       => $data['guardian_name'],
                    'guardian_phone'      => $data['guardian_phone'],
                    'date_of_birth'       => $data['date_of_birth'] ?? null,
                    'gender'              => $data['gender'] ?? null,
                    'address'             => $data['address'] ?? null,
                    'admission_date'      => $data['admission_date'],
                ]);
            });
        } catch (QueryException $e) {
            // unique_roll_per_section ভাঙলে
            if ($e->getCode() === '23000') {
                return response()->json([
                    'message' => 'এই Class ও Section-এ এই Roll আগেই আছে।',
                    'errors'  => ['roll' => ['এই Roll আগেই ব্যবহৃত।']],
                ], 422);
            }
            throw $e;
        }

        $student->load(['user', 'schoolClass', 'section']);
        ActivityLog::record('student.admitted', "নতুন ভর্তি: {$student->user->name} ({$student->schoolClass->name})", '🎓');

        return response()->json([
            'message' => 'Student ভর্তি সম্পন্ন হয়েছে।',
            'student' => $this->format($student),
        ], 201);
    }

    // PUT /api/admin/students/{student}
    public function update(StudentRequest $request, Student $student)
    {
        $data = $request->validated();

        try {
            DB::transaction(function () use ($data, $student) {
                $student->user->name  = $data['name'];
                $student->user->email = $data['email'];
                if (!empty($data['password'])) {
                    $student->user->password = Hash::make($data['password']);
                }
                $student->user->save();

                $student->update([
                    'school_class_id' => $data['school_class_id'],
                    'section_id'      => $data['section_id'],
                    'roll'            => $data['roll'],
                    'guardian_name'   => $data['guardian_name'],
                    'guardian_phone'  => $data['guardian_phone'],
                    'date_of_birth'   => $data['date_of_birth'] ?? null,
                    'gender'          => $data['gender'] ?? null,
                    'address'         => $data['address'] ?? null,
                    'admission_date'  => $data['admission_date'],
                ]);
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

        $student->refresh()->load(['user', 'schoolClass', 'section']);
        ActivityLog::record('student.updated', "Student-এর তথ্য হালনাগাদ: {$student->user->name}", '✏️');

        return response()->json([
            'message' => 'Student-এর তথ্য হালনাগাদ হয়েছে।',
            'student' => $this->format($student),
        ]);
    }

    // PATCH /api/admin/students/{student}/toggle-status — মোছার বদলে বন্ধ
    public function toggleStatus(Student $student)
    {
        $user = $student->user;
        $user->is_active = !$user->is_active;
        $user->save();

        if (!$user->is_active) {
            $user->tokens()->delete();
        }

        ActivityLog::record(
            $user->is_active ? 'student.activated' : 'student.deactivated',
            $user->is_active ? "{$user->name} আবার চালু" : "{$user->name}-এর account বন্ধ",
            $user->is_active ? '✅' : '🚫'
        );

        return response()->json([
            'message'   => $user->is_active ? 'Student চালু করা হয়েছে।' : 'Student-এর account বন্ধ করা হয়েছে।',
            'is_active' => $user->is_active,
        ]);
    }
}