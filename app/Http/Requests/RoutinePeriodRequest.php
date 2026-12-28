<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RoutinePeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'       => ['required', 'string', 'max:50'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time'   => ['required', 'date_format:H:i', 'after:start_time'],
            'is_break'   => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'          => 'ঘণ্টার নাম লিখুন।',
            'start_time.required'    => 'শুরুর সময় দিন।',
            'start_time.date_format' => 'শুরুর সময় ঘণ্টা:মিনিট (যেমন 09:00) আকারে দিন।',
            'end_time.required'      => 'শেষের সময় দিন।',
            'end_time.date_format'   => 'শেষের সময় ঘণ্টা:মিনিট (যেমন 09:45) আকারে দিন।',
            'end_time.after'         => 'শেষের সময় শুরুর সময়ের পরে হতে হবে।',
        ];
    }
}