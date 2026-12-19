<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SchoolClassRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        // সম্পাদনায় route-এর {class} থাকে, নিজের নাম আবার দিলে error নয়
        $id = $this->route('class')?->id;

        return [
            'name'          => ['required', 'string', 'max:100', Rule::unique('school_classes', 'name')->ignore($id)],
            'numeric_order' => 'required|integer|min:1|max:20',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'          => 'Class-এর নাম দিন।',
            'name.unique'            => 'এই নামে Class আগেই আছে।',
            'numeric_order.required' => 'ক্রম নম্বর দিন।',
            'numeric_order.integer'  => 'ক্রম সংখ্যায় লিখুন।',
        ];
    }
}