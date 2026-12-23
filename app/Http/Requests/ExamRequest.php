<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ExamRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'name'       => 'required|string|max:100',
            'full_marks' => 'required|integer|min:10|max:1000',
            'start_date' => 'required|date',
            'end_date'   => 'required|date|after_or_equal:start_date',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'            => 'পরীক্ষার নাম দিন।',
            'full_marks.required'      => 'পূর্ণমান দিন।',
            'full_marks.integer'       => 'পূর্ণমান সংখ্যায় লিখুন।',
            'start_date.required'      => 'শুরুর তারিখ দিন।',
            'end_date.required'        => 'শেষের তারিখ দিন।',
            'end_date.after_or_equal'  => 'শেষের তারিখ শুরুর আগে হতে পারে না।',
        ];
    }
}