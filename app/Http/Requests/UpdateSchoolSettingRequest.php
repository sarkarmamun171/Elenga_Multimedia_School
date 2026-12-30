<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSchoolSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // role middleware আগেই আটকায়
    }

    // Student ID-তে সবসময় বড় হাতের অক্ষর
    protected function prepareForValidation(): void
    {
        if ($this->has('school_code')) {
            $this->merge(['school_code' => strtoupper(trim((string) $this->school_code))]);
        }
    }

    public function rules(): array
    {
        return [
            'name'                    => ['required', 'string', 'max:150'],
            'address'                 => ['nullable', 'string', 'max:255'],
            'phone'                   => ['nullable', 'string', 'max:30'],
            'email'                   => ['nullable', 'email', 'max:150'],
            'established_year'        => ['nullable', 'integer', 'min:1800', 'max:' . date('Y')],
            'school_code'             => ['sometimes', 'required', 'alpha', 'min:2', 'max:10'],
            'tagline'                 => ['nullable', 'string', 'max:150'],
            'about_text'              => ['nullable', 'string', 'max:3000'],
            'principal_name'          => ['nullable', 'string', 'max:100'],
            'principal_message'       => ['nullable', 'string', 'max:2000'],
            'facebook_url'            => ['nullable', 'url', 'max:255'],
            'show_results_on_website' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'                  => 'স্কুলের নাম দিন।',
            'email.email'                    => 'সঠিক ইমেইল দিন।',
            'established_year.integer'       => 'প্রতিষ্ঠার বছর সংখ্যায় দিন।',
            'established_year.min'           => 'প্রতিষ্ঠার বছর ১৮০০-এর আগে হতে পারে না।',
            'established_year.max'           => 'প্রতিষ্ঠার বছর ভবিষ্যতের হতে পারে না।',
            'school_code.required'           => 'স্কুল কোড খালি রাখা যাবে না।',
            'school_code.alpha'              => 'স্কুল কোডে শুধু ইংরেজি অক্ষর থাকবে (যেমন ELG)।',
            'school_code.min'                => 'স্কুল কোড কমপক্ষে ২ অক্ষরের হবে।',
            'school_code.max'                => 'স্কুল কোড ১০ অক্ষরের বেশি হবে না।',
            'tagline.max'                    => 'Slogan ১৫০ অক্ষরের বেশি হবে না।',
            'facebook_url.url'               => 'সঠিক লিংক দিন (https:// দিয়ে শুরু)।',
            'show_results_on_website.boolean' => 'ফল দেখার সুইচ চালু বা বন্ধ হতে হবে।',
        ];
    }
}