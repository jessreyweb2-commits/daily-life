<?php

namespace App\Modules\Motivation\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GenerateDynamicAffirmationRequest extends FormRequest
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
            'context' => ['required', 'in:focus,calm,energy,confidence,reset'],
            'custom_cue' => ['nullable', 'string', 'max:120'],
        ];
    }
}
