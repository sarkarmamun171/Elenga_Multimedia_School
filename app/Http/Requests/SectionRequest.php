<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SectionRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $id = $this->route('section')?->id;

        return [
            'school_class_id' => 'required|exists:school_classes,id',
            'name' => [
                'required', 'string', 'max:20',
                // একই class-এ একই section নাম নয়
                Rule::unique('sections', 'name')
                    ->where('school_class_id', $this->school_class_id)
                    ->ignore($id),
            ],
            'capacity' => 'nullable|integer|min:1|max:500',
        ];
    }

    public function messages(): array
    {
        return [
            'school_class_id.required' => 'Class বেছে নিন।',
            'school_class_id.exists'   => 'এই Class পাওয়া যায়নি।',
            'name.required'            => 'Section-এর নাম দিন।',
            'name.unique'              => 'এই Class-এ এই নামের Section আগেই আছে।',
            'capacity.integer'         => 'ধারণক্ষমতা সংখ্যায় লিখুন।',
        ];
    }
}