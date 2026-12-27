<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AdmissionApplyRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'student_name'    => 'required|string|max:255',
            'date_of_birth'   => 'required|date|before:today',
            'gender'          => 'nullable|in:male,female,other',
            'school_class_id' => 'required|exists:school_classes,id',
            'guardian_name'   => 'required|string|max:255',
            'guardian_phone'  => ['required', 'string', 'max:20', 'regex:/^[0-9+\- ]{6,20}$/'],
            'address'         => 'nullable|string|max:255',
            'previous_school' => 'nullable|string|max:255',
            'website'         => 'nullable|string', // লুকানো ফাঁদ-ঘর: মানুষ কখনো ভরে না
        ];
    }

    public function messages(): array
    {
        return [
            'student_name.required'    => 'শিক্ষার্থীর নাম দিন।',
            'date_of_birth.required'   => 'জন্মতারিখ দিন।',
            'date_of_birth.before'     => 'জন্মতারিখ আজকের আগের হতে হবে।',
            'school_class_id.required' => 'কোন Class-এ ভর্তি হতে চান বেছে নিন।',
            'school_class_id.exists'   => 'এই Class পাওয়া যায়নি।',
            'guardian_name.required'   => 'অভিভাবকের নাম দিন।',
            'guardian_phone.required'  => 'অভিভাবকের ফোন নম্বর দিন।',
            'guardian_phone.regex'     => 'ফোন নম্বর সঠিক নয়।',
        ];
    }
}