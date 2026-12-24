<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FeeStructureRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'school_class_id' => 'required|exists:school_classes,id',
            'name'            => 'required|string|max:100',
            'amount'          => 'required|numeric|min:1|max:9999999',
            'frequency'       => ['required', Rule::in(['monthly', 'once'])],
            'due_day'         => 'nullable|integer|min:1|max:28',
        ];
    }

    public function messages(): array
    {
        return [
            'school_class_id.required' => 'Class বেছে নিন।',
            'name.required'            => 'ফি-এর নাম দিন।',
            'amount.required'          => 'টাকার পরিমাণ দিন।',
            'amount.numeric'           => 'টাকা সংখ্যায় লিখুন।',
            'amount.min'               => 'টাকা শূন্যের বেশি হতে হবে।',
            'frequency.required'       => 'ধরন বেছে নিন (মাসিক/একবার)।',
            'due_day.max'              => 'তারিখ ১ থেকে ২৮-এর মধ্যে দিন।',
        ];
    }
}