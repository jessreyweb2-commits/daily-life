<?php

namespace App\Modules\TimeTools\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAlarmRequest extends FormRequest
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
            'label' => ['required', 'string', 'max:255'],
            'alarm_time' => ['required', 'date_format:H:i'],
            'days_of_week' => ['sometimes', 'nullable', 'array'],
            'days_of_week.*' => ['string', 'in:mon,tue,wed,thu,fri,sat,sun'],
            'enabled' => ['sometimes', 'boolean'],
        ];
    }
}
