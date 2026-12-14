<?php

namespace App\Modules\Planner\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTaskRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:255'],
            'priority' => ['sometimes', 'in:low,medium,high'],
            'task_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'due_at' => ['nullable', 'date'],
        ];
    }
}
