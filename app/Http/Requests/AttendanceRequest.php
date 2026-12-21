<?php

namespace App\Http\Requests;

use App\Models\Section;
use App\Models\Student;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AttendanceRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'school_class_id'        => 'required|exists:school_classes,id',
            'section_id'             => 'required|exists:sections,id',
            // আজ বা আগের তারিখ, ভবিষ্যৎ নয়
            'date'                   => 'required|date|before_or_equal:today',
            'records'                => 'required|array|min:1',
            'records.*.student_id'   => 'required|integer|exists:students,id',
            'records.*.status'       => ['required', Rule::in(['present', 'absent', 'late', 'leave'])],
            'records.*.note'         => 'nullable|string|max:255',
        ];
    }

    // Section ওই Class-এর কি না, আর প্রতিটি Student ওই Section-এর কি না
    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            if ($v->errors()->isNotEmpty()) return;

            $ok = Section::where('id', $this->section_id)
                ->where('school_class_id', $this->school_class_id)->exists();
            if (!$ok) {
                $v->errors()->add('section_id', 'এই Section নির্বাচিত Class-এর নয়।');
                return;
            }

            $ids = collect($this->records)->pluck('student_id')->unique();
            $valid = Student::whereIn('id', $ids)
                ->where('school_class_id', $this->school_class_id)
                ->where('section_id', $this->section_id)
                ->count();

            if ($valid !== $ids->count()) {
                $v->errors()->add('records', 'তালিকায় এমন Student আছে যে এই Class-Section-এর নয়।');
            }
        });
    }

    public function messages(): array
    {
        return [
            'school_class_id.required'     => 'Class বেছে নিন।',
            'section_id.required'          => 'Section বেছে নিন।',
            'date.required'                => 'তারিখ দিন।',
            'date.before_or_equal'         => 'ভবিষ্যতের তারিখে উপস্থিতি নেওয়া যাবে না।',
            'records.required'             => 'কমপক্ষে একজন Student-এর উপস্থিতি দিন।',
            'records.*.status.in'          => 'উপস্থিতির অবস্থা সঠিক নয়।',
        ];
    }
}