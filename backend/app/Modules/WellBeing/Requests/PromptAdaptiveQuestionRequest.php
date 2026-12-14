<?php

namespace App\Modules\WellBeing\Requests;

use App\Modules\WellBeing\Support\WellBeingOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PromptAdaptiveQuestionRequest extends FormRequest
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
            'mood' => ['nullable', 'string', Rule::in(WellBeingOptions::MOODS)],
            'answer' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
