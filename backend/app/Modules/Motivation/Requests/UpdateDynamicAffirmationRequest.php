<?php

namespace App\Modules\Motivation\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDynamicAffirmationRequest extends FormRequest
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
            'context' => ['sometimes', 'in:focus,calm,energy,confidence,reset'],
            'text' => ['sometimes', 'required', 'string', 'max:500'],
            'custom_cue' => ['sometimes', 'nullable', 'string', 'max:120'],
            'is_favorite' => ['sometimes', 'boolean'],
        ];
    }
}
