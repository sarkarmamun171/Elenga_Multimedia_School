<?php

namespace App\Http\Requests;

use App\Models\Section;
use Illuminate\Foundation\Http\FormRequest;

class GenerateInvoicesRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'school_class_id' => 'required|exists:school_classes,id',
            'section_id'      => 'nullable|exists:sections,id',
            'month'           => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],   // 2026-12
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            if ($v->errors()->isNotEmpty() || !$this->section_id) return;

            $ok = Section::where('id', $this->section_id)
                ->where('school_class_id', $this->school_class_id)->exists();
            if (!$ok) {
                $v->errors()->add('section_id', 'এই Section নির্বাচিত Class-এর নয়।');
            }
        });
    }

    public function messages(): array
    {
        return [
            'school_class_id.required' => 'Class বেছে নিন।',
            'month.required'           => 'মাস বেছে নিন।',
            'month.regex'              => 'মাসের ফরম্যাট ঠিক নয় (যেমন 2026-12)।',
        ];
    }
}