<?php

namespace App\Modules\WellBeing\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMoodReflectionRequest extends FormRequest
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
            'answer' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
