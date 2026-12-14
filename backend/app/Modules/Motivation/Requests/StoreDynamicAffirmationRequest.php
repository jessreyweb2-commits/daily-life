<?php

namespace App\Modules\Motivation\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDynamicAffirmationRequest extends FormRequest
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
            'text' => ['required', 'string', 'max:500'],
            'custom_cue' => ['nullable', 'string', 'max:120'],
        ];
    }
}
