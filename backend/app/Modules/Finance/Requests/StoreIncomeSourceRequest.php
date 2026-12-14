<?php

namespace App\Modules\Finance\Requests;

use App\Modules\Finance\Support\FinanceOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIncomeSourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', Rule::in(FinanceOptions::INCOME_TYPES)],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999.99'],
            'currency' => ['sometimes', 'string', 'size:3', 'alpha'],
            'frequency' => ['required', 'string', Rule::in(FinanceOptions::INCOME_FREQUENCIES)],
            'is_active' => ['sometimes', 'boolean'],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ], IncomeDetailsRules::rules());
    }
}
