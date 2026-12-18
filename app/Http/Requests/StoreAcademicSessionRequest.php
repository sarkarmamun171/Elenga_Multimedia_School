<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAcademicSessionRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'name'       => 'required|string|max:50|unique:academic_sessions,name',
            'start_date' => 'required|date',
            'end_date'   => 'required|date|after:start_date',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'     => 'Session-এর নাম দিন (যেমন 2026)।',
            'name.unique'       => 'এই নামে session আগেই আছে।',
            'start_date.required' => 'শুরুর তারিখ দিন।',
            'end_date.required' => 'শেষের তারিখ দিন।',
            'end_date.after'    => 'শেষের তারিখ শুরুর তারিখের পরে হতে হবে।',
        ];
    }
}