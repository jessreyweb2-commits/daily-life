<?php

namespace App\Modules\Planner\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTimeEntryRequest extends FormRequest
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
            'entry_date' => ['sometimes', 'date_format:Y-m-d'],
            'minutes' => ['sometimes', 'integer', 'min:1', 'max:1440'],
        ];
    }
}
