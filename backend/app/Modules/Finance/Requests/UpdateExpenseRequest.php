<?php

namespace App\Modules\Finance\Requests;

use App\Modules\Finance\Support\FinanceOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateExpenseRequest extends FormRequest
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
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'category' => ['sometimes', 'required', 'string', Rule::in(FinanceOptions::EXPENSE_CATEGORIES)],
            'amount' => ['sometimes', 'required', 'numeric', 'gt:0', 'max:999999999.99'],
            'currency' => ['sometimes', 'required', 'string', 'size:3', 'alpha'],
            'expense_date' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'payment_method' => ['nullable', 'string', Rule::in(FinanceOptions::PAYMENT_METHODS)],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
