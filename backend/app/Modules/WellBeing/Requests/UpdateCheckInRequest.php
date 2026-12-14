<?php

namespace App\Modules\WellBeing\Requests;

use App\Modules\WellBeing\Support\WellBeingOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCheckInRequest extends FormRequest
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
            'check_in_time' => ['sometimes', 'required', 'date_format:H:i'],
            'days_of_week' => ['nullable', 'array', 'max:7'],
            'days_of_week.*' => ['required', 'string', Rule::in(WellBeingOptions::WEEKDAYS)],
            'prompt_note' => ['nullable', 'string', 'max:1000'],
            'enabled' => ['sometimes', 'boolean'],
            'mark_completed' => ['sometimes', 'boolean'],
        ];
    }
}
