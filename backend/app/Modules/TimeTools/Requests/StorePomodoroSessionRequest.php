<?php

namespace App\Modules\TimeTools\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePomodoroSessionRequest extends FormRequest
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
            'mode' => ['sometimes', 'in:focus,short_break,long_break'],
            'focus_minutes' => ['sometimes', 'integer', 'min:1', 'max:120'],
            'break_minutes' => ['sometimes', 'integer', 'min:1', 'max:60'],
        ];
    }
}
