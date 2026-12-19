<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubjectRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $id = $this->route('subject')?->id;

        return [
            'school_class_id' => 'required|exists:school_classes,id',
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('subjects', 'name')
                    ->where('school_class_id', $this->school_class_id)
                    ->ignore($id),
            ],
            'code' => 'nullable|string|max:20',
        ];
    }

    public function messages(): array
    {
        return [
            'school_class_id.required' => 'Class বেছে নিন।',
            'school_class_id.exists'   => 'এই Class পাওয়া যায়নি।',
            'name.required'            => 'বিষয়ের নাম দিন।',
            'name.unique'              => 'এই Class-এ এই বিষয় আগেই আছে।',
        ];
    }
}