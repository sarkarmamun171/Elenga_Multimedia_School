<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSchoolSettingRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'name'             => 'required|string|max:255',
            'address'          => 'nullable|string|max:255',
            'phone'            => 'nullable|string|max:30',
            'email'            => 'nullable|email|max:255',
            'established_year' => 'nullable|integer|min:1800|max:' . date('Y'),
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'          => 'স্কুলের নাম দেওয়া আবশ্যক।',
            'email.email'            => 'সঠিক Email লিখুন।',
            'established_year.max'   => 'প্রতিষ্ঠার বছর ভবিষ্যতের হতে পারে না।',
            'established_year.integer' => 'বছর সংখ্যায় লিখুন।',
        ];
    }
}