<?php

namespace App\Modules\Finance\Requests;

use App\Modules\Finance\Support\FinanceOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExpenseRequest extends FormRequest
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
        return [
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', Rule::in(FinanceOptions::EXPENSE_CATEGORIES)],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999.99'],
            'currency' => ['sometimes', 'string', 'size:3', 'alpha'],
            'expense_date' => ['nullable', 'date_format:Y-m-d'],
            'payment_method' => ['nullable', 'string', Rule::in(FinanceOptions::PAYMENT_METHODS)],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
