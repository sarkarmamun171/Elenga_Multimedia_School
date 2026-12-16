<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    // true = এই request করার অনুমতি আছে। আসল অনুমতি route-এর role middleware-ই দেখে।
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            // super_admin বাদ: কেউ নতুন Super Admin বানাতে পারবে না
            'role'     => ['required', Rule::in(['admin', 'staff', 'student'])],
        ];
    }

    // বাংলায় error বার্তা
    public function messages(): array
    {
        return [
            'name.required'     => 'নাম দেওয়া আবশ্যক।',
            'email.required'    => 'Email দেওয়া আবশ্যক।',
            'email.email'       => 'সঠিক Email লিখুন।',
            'email.unique'      => 'এই Email দিয়ে আগেই account আছে।',
            'password.required' => 'Password দেওয়া আবশ্যক।',
            'password.min'      => 'Password কমপক্ষে ৮ অক্ষরের হতে হবে।',
            'role.required'     => 'Role বেছে নিন।',
            'role.in'           => 'এই Role বেছে নেওয়া যাবে না।',
        ];
    }
}