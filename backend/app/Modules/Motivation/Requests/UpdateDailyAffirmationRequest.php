<?php

namespace App\Modules\Motivation\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDailyAffirmationRequest extends FormRequest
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
            'acknowledged' => ['sometimes', 'boolean'],
            'is_favorite' => ['sometimes', 'boolean'],
        ];
    }
}
