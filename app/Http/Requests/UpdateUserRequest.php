<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // route-এর {user} থেকে বর্তমান user-কে পাওয়া
        $userId = $this->route('user')->id;

        return [
            'name'     => 'required|string|max:255',
            // ignore: নিজের email আবার দিলে "আগেই আছে" error দেবে না
            'email'    => ['required', 'email', Rule::unique('users', 'email')->ignore($userId)],
            // nullable: খালি রাখলে password বদলাবে না
            'password' => 'nullable|string|min:8',
            'role'     => ['required', Rule::in(['admin', 'staff', 'student'])],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'  => 'নাম দেওয়া আবশ্যক।',
            'email.required' => 'Email দেওয়া আবশ্যক।',
            'email.email'    => 'সঠিক Email লিখুন।',
            'email.unique'   => 'এই Email অন্য কারও account-এ আছে।',
            'password.min'   => 'Password কমপক্ষে ৮ অক্ষরের হতে হবে।',
            'role.required'  => 'Role বেছে নিন।',
            'role.in'        => 'এই Role বেছে নেওয়া যাবে না।',
        ];
    }
}