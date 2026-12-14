<?php

namespace App\Modules\WellBeing\Requests;

use App\Modules\WellBeing\Support\WellBeingOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMoodEntryRequest extends FormRequest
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
            'mood' => ['sometimes', 'required', 'string', Rule::in(WellBeingOptions::MOODS)],
            'entry_date' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'energy_level' => ['nullable', 'integer', 'min:1', 'max:5'],
            'stress_level' => ['nullable', 'integer', 'min:1', 'max:5'],
            'tags' => ['nullable', 'array', 'max:10'],
            'tags.*' => ['required', 'string', 'max:32'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
