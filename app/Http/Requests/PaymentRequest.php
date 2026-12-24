<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'invoice_id' => 'required|exists:invoices,id',
            'amount'     => 'required|numeric|min:0.01|max:9999999',
            'paid_on'    => 'required|date|before_or_equal:today',
            'method'     => ['required', Rule::in(['cash', 'bkash', 'nagad', 'bank'])],
            'reference'  => 'nullable|string|max:100',
            'note'       => 'nullable|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'invoice_id.required'     => 'বিল বেছে নিন।',
            'amount.required'         => 'টাকার পরিমাণ দিন।',
            'amount.numeric'          => 'টাকা সংখ্যায় লিখুন।',
            'amount.min'              => 'টাকা শূন্যের বেশি হতে হবে।',
            'paid_on.required'        => 'তারিখ দিন।',
            'paid_on.before_or_equal' => 'ভবিষ্যতের তারিখে টাকা জমা হয় না।',
            'method.required'         => 'পদ্ধতি বেছে নিন।',
        ];
    }
}