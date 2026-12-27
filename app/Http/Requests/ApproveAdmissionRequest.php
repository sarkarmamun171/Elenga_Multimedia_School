<?php

namespace App\Http\Requests;

use App\Models\Section;
use Illuminate\Foundation\Http\FormRequest;

class ApproveAdmissionRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'school_class_id' => 'nullable|exists:school_classes,id', // না দিলে আবেদনের Class
            'section_id'      => 'required|exists:sections,id',
            'roll'            => 'required|integer|min:1|max:999',
            'admission_date'  => 'nullable|date',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            $application = $this->route('application');
            $classId = $this->school_class_id ?: $application?->school_class_id;

            if ($this->section_id && $classId) {
                $ok = Section::where('id', $this->section_id)->where('school_class_id', $classId)->exists();
                if (!$ok) {
                    $v->errors()->add('section_id', 'এই Section নির্বাচিত Class-এর নয়।');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'section_id.required' => 'Section বেছে নিন।',
            'roll.required'       => 'Roll নম্বর দিন।',
        ];
    }
}