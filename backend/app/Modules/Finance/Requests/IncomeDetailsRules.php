<?php

namespace App\Modules\Finance\Requests;

use App\Modules\Finance\Support\FinanceOptions;
use Illuminate\Validation\Rule;

final class IncomeDetailsRules
{
    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'payer_name' => ['nullable', 'string', 'max:255'],
            'payment_method' => ['nullable', 'string', Rule::in(FinanceOptions::PAYMENT_METHODS)],
            'pay_day' => ['nullable', 'integer', 'min:1', 'max:31'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'custom_fields' => ['nullable', 'array', 'max:20'],
            'custom_fields.*.label' => ['required', 'string', 'max:64'],
            'custom_fields.*.value' => ['required', 'string', 'max:255'],
        ];
    }
}
