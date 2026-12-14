<?php

namespace App\Modules\TimeTools\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePomodoroSessionRequest extends FormRequest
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
            'action' => ['required', 'in:pause,resume,complete,cancel'],
        ];
    }
}
