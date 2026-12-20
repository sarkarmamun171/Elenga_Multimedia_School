<?php

namespace App\Http\Requests;

use App\Models\Section;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;



class StudentRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $student = $this->route('student');   // সম্পাদনায় থাকে, ভর্তিতে null
        $isEdit  = (bool) $student;

        return [
            'name'  => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($student?->user_id)],
            'password' => [$isEdit ? 'nullable' : 'required', 'string', 'min:8'],

            'school_class_id' => 'required|exists:school_classes,id',
            'section_id'      => 'required|exists:sections,id',
            'roll'            => 'required|integer|min:1|max:999',

            'guardian_name'  => 'required|string|max:255',
            'guardian_phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\- ]{6,20}$/'],
            'date_of_birth'  => 'nullable|date|before:today',
            'gender'         => 'nullable|in:male,female,other',
            'address'        => 'nullable|string|max:255',
            'admission_date' => 'required|date',
        ];
    }

    // অতিরিক্ত যাচাই: section সত্যিই ওই class-এর কি না
    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            if ($this->section_id && $this->school_class_id) {
                $ok = Section::where('id', $this->section_id)
                    ->where('school_class_id', $this->school_class_id)
                    ->exists();
                if (!$ok) {
                    $v->errors()->add('section_id', 'এই Section নির্বাচিত Class-এর নয়।');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'name.required'           => 'নাম দেওয়া আবশ্যক।',
            'email.required'          => 'Email দেওয়া আবশ্যক।',
            'email.unique'            => 'এই Email আগেই ব্যবহৃত।',
            'password.required'       => 'Password দেওয়া আবশ্যক।',
            'password.min'            => 'Password কমপক্ষে ৮ অক্ষরের হতে হবে।',
            'school_class_id.required'=> 'Class বেছে নিন।',
            'section_id.required'     => 'Section বেছে নিন।',
            'roll.required'           => 'Roll নম্বর দিন।',
            'guardian_name.required'  => 'অভিভাবকের নাম দিন।',
            'guardian_phone.required' => 'অভিভাবকের ফোন নম্বর দিন।',
            'guardian_phone.regex'    => 'ফোন নম্বর সঠিক নয়।',
            'date_of_birth.before'    => 'জন্মতারিখ আজকের আগের হতে হবে।',
            'admission_date.required' => 'ভর্তির তারিখ দিন।',
        ];
    }
}