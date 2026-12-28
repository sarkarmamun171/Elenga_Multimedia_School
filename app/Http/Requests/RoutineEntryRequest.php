<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoutineEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'section_id'        => ['required', 'integer', 'exists:sections,id'],
            'day'               => ['required', 'integer', Rule::in(config('routine.working_days', [0, 1, 2, 3, 4]))],
            'routine_period_id' => ['required', 'integer', 'exists:routine_periods,id'],
            'subject_id'        => ['required', 'integer', 'exists:subjects,id'],
            'teacher_id'        => ['nullable', 'integer', 'exists:users,id'],
            'room'              => ['nullable', 'string', 'max:30'],
        ];
    }

    public function messages(): array
    {
        return [
            'section_id.required'        => 'Section বেছে নিন।',
            'day.in'                     => 'এই দিনে স্কুল বন্ধ। কর্মদিবস বেছে নিন।',
            'routine_period_id.required' => 'ঘণ্টা বেছে নিন।',
            'subject_id.required'        => 'বিষয় বেছে নিন।',
            'teacher_id.exists'          => 'শিক্ষক পাওয়া যায়নি।',
        ];
    }
}