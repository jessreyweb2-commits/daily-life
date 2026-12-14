<?php

namespace App\Modules\Motivation\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDailyQuoteRequest extends FormRequest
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
            'is_favorite' => ['required', 'boolean'],
        ];
    }
}
