<?php

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

// Student ভর্তির একমাত্র জায়গা: Admin-এর ফর্ম ও অনলাইন আবেদন, দুটোই এটা ব্যবহার করে
class StudentEnrollment
{
    // ফেরত: [Student, সাধারণ-লেখা পাসওয়ার্ড]
    public static function enroll(array $data, AcademicSession $session): array
    {
        return DB::transaction(function () use ($data, $session) {
            $code     = StudentCode::next();
            $password = $data['password'] ?? self::randomPassword();

            // forceCreate: সব মান আমাদের নিজের তৈরি, তাই fillable-এর ওপর নির্ভর নেই
            $user = User::forceCreate([
                'name'                 => $data['name'],
                'email'                => $data['email'] ?? strtolower($code) . '@students.local',
                'password'             => Hash::make($password),
                'role'                 => 'student',
                'is_active'            => true,
                'must_change_password' => true,
            ]);

            $student = Student::forceCreate([
                'user_id'             => $user->id,
                'student_code'        => $code,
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

            return [$student, $password];
        });
    }

    // ৬টি অক্ষর + ২টি সংখ্যা (০/ও, l/1 ইত্যাদি গুলিয়ে যাওয়া অক্ষর বাদ)
    private static function randomPassword(): string
    {
        $letters = 'abcdefghjkmnpqrstuvwxyz';
        $digits  = '23456789';
        $chars   = [];

        for ($i = 0; $i < 6; $i++) $chars[] = $letters[random_int(0, strlen($letters) - 1)];
        for ($i = 0; $i < 2; $i++) $chars[] = $digits[random_int(0, strlen($digits) - 1)];

        // নিরাপদ এলোমেলো সাজানো (shuffle() যথেষ্ট নিরাপদ নয়)
        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }

        return implode('', $chars);
    }
}