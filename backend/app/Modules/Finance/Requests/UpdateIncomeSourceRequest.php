<?php

namespace App\Modules\Finance\Requests;

use App\Modules\Finance\Models\IncomeSource;
use App\Modules\Finance\Support\FinanceOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateIncomeSourceRequest extends FormRequest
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
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'type' => ['sometimes', 'required', 'string', Rule::in(FinanceOptions::INCOME_TYPES)],
            'amount' => ['sometimes', 'required', 'numeric', 'gt:0', 'max:999999999.99'],
            'currency' => ['sometimes', 'required', 'string', 'size:3', 'alpha'],
            'frequency' => ['sometimes', 'required', 'string', Rule::in(FinanceOptions::INCOME_FREQUENCIES)],
            'is_active' => ['sometimes', 'boolean'],
            'start_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'end_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
        ], IncomeDetailsRules::rules());
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var IncomeSource|null $source */
                $source = $this->route('incomeSource');

                $startDate = $this->has('start_date')
                    ? $this->input('start_date')
                    : $source?->start_date;
                $endDate = $this->has('end_date')
                    ? $this->input('end_date')
                    : $source?->end_date;

                if ($startDate && $endDate && $endDate < $startDate) {
                    $validator->errors()->add('end_date', 'The end date must be on or after the start date.');
                }
            },
        ];
    }
}
