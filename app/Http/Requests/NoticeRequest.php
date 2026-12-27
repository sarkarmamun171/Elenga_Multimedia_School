<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class NoticeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // role middleware আগেই আটকায়
    }

    public function rules(): array
    {
        return [
            'title'           => ['required', 'string', 'max:150'],
            'body'            => ['required', 'string', 'max:5000'],
            'audience'        => ['required', 'in:all,student,staff,class'],
            'school_class_id' => ['required_if:audience,class', 'nullable', 'exists:school_classes,id'],
            'is_pinned'       => ['boolean'],
            'expires_on'      => ['nullable', 'date', 'after_or_equal:today'],
            'show_on_website' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required'                => 'নোটিশের শিরোনাম দিন।',
            'title.max'                     => 'শিরোনাম ১৫০ অক্ষরের বেশি হবে না।',
            'body.required'                 => 'নোটিশের বিস্তারিত লিখুন।',
            'audience.required'             => 'কাদের জন্য নোটিশ তা বাছুন।',
            'audience.in'                   => 'লক্ষ্য সঠিক নয়।',
            'school_class_id.required_if'   => 'নির্দিষ্ট Class-এর নোটিশে Class বাছতে হবে।',
            'school_class_id.exists'        => 'এই Class পাওয়া যায়নি।',
            'expires_on.after_or_equal'     => 'মেয়াদ আজকের আগের তারিখ হতে পারে না।',
        ];
    }

    // audience class না হলে class_id ফেলে দিই, যাতে ভুল তথ্য না থাকে
    // protected function passedValidation(): void
    // {
    //     if ($this->audience !== 'class') {
    //         $this->merge(['school_class_id' => null]);
    //     }
    // }
}