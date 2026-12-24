<?php

namespace App\Services;

use App\Models\SchoolSetting;
use App\Models\Student;

class StudentCode
{
    // পরের ID: ELG-2026-0001, ELG-2026-0002 ...
    public static function next(): string
    {
        $prefix = SchoolSetting::current()->school_code ?: 'ELG';
        $start  = strtoupper($prefix) . '-' . now()->year . '-';

        $last = Student::where('student_code', 'like', $start . '%')
            ->lockForUpdate()
            ->orderByDesc('student_code')
            ->value('student_code');

        $number = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $start . str_pad($number, 4, '0', STR_PAD_LEFT);
    }
}