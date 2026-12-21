<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StaffRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $staff  = $this->route('staff');
        $isEdit = (bool) $staff;

        return [
            'name'     => 'required|string|max:255',
            'email'    => ['required', 'email', Rule::unique('users', 'email')->ignore($staff?->user_id)],
            'password' => [$isEdit ? 'nullable' : 'required', 'string', 'min:8'],

            'type'          => ['required', Rule::in(['teacher', 'office'])],
            'designation'   => 'required|string|max:255',
            'phone'         => ['required', 'string', 'max:20', 'regex:/^[0-9+\- ]{6,20}$/'],
            'qualification' => 'nullable|string|max:255',
            'salary'        => 'nullable|numeric|min:0|max:9999999',
            'joining_date'  => 'required|date',
            'date_of_birth' => 'nullable|date|before:today',
            'gender'        => 'nullable|in:male,female,other',
            'address'       => 'nullable|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'         => 'নাম দেওয়া আবশ্যক।',
            'email.required'        => 'Email দেওয়া আবশ্যক।',
            'email.unique'          => 'এই Email আগেই ব্যবহৃত।',
            'password.required'     => 'Password দেওয়া আবশ্যক।',
            'password.min'          => 'Password কমপক্ষে ৮ অক্ষরের হতে হবে।',
            'type.required'         => 'ধরন বেছে নিন (শিক্ষক/অফিস)।',
            'designation.required'  => 'পদবি দিন।',
            'phone.required'        => 'ফোন নম্বর দিন।',
            'phone.regex'           => 'ফোন নম্বর সঠিক নয়।',
            'salary.numeric'        => 'বেতন সংখ্যায় লিখুন।',
            'joining_date.required' => 'যোগদানের তারিখ দিন।',
            'date_of_birth.before'  => 'জন্মতারিখ আজকের আগের হতে হবে।',
        ];
    }
}