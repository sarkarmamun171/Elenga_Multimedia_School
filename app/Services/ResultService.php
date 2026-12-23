<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\Mark;
use App\Models\Student;
use App\Models\Subject;

class ResultService
{
    // একজন Student, একটি পরীক্ষা
    public static function forStudent(Student $student, Exam $exam): array
    {
        $subjects = Subject::where('school_class_id', $student->school_class_id)->orderBy('name')->get();

        $marks = Mark::where('exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->get()
            ->keyBy('subject_id');

        return GradeCalculator::summarize($subjects, $marks, $exam->full_marks);
    }
}