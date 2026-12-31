<?php

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\Exam;
use App\Models\SchoolSetting;
use App\Models\Student;

class PrintData
{
    // প্রতিটি কাগজের মাথার স্কুল-তথ্য
    public static function school(): array
    {
        $s = SchoolSetting::current();

        return [
            'name'    => $s->name,
            'address' => $s->address,
            'phone'   => $s->phone,
            'email'   => $s->email,
            'tagline' => $s->tagline,
        ];
    }

    // একজন Student, একটি পরীক্ষা: হিসাব আগের ResultService-ই করে
    public static function marksheet(Student $student, Exam $exam): array
    {
        $student->loadMissing(['user:id,name', 'schoolClass:id,name', 'section:id,name']);

        return [
            'school'  => self::school(),
            'session' => AcademicSession::whereKey($exam->academic_session_id)->value('name'),
            'student' => [
                'name'          => $student->user->name,
                'student_code'  => $student->student_code,
                'class'         => $student->schoolClass->name,
                'section'       => $student->section->name,
                'roll'          => $student->roll,
                'guardian_name' => $student->guardian_name,
                'date_of_birth' => $student->date_of_birth?->format('Y-m-d'),
            ],
            'exam'    => [
                'name'         => $exam->name,
                'full_marks'   => $exam->full_marks,
                'date'         => $exam->end_date?->format('Y-m-d'),
                'is_published' => $exam->is_published,
            ],
            'result'  => ResultService::forStudent($student, $exam),
        ];
    }

    // ID কার্ডে শুধু যা কার্ডে ছাপা হবে
    public static function idCard(Student $student): array
    {
        return [
            'name'           => $student->user->name,
            'student_code'   => $student->student_code,
            'class'          => $student->schoolClass->name,
            'section'        => $student->section->name,
            'roll'           => $student->roll,
            'guardian_phone' => $student->guardian_phone,
        ];
    }
}
