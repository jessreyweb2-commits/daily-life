<?php

namespace App\Modules\TimeTools\Requests;

use App\Modules\TimeTools\Models\ScheduledEvent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateScheduledEventRequest extends FormRequest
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
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'scheduled_date' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'start_time' => ['sometimes', 'required', 'date_format:H:i'],
            'end_time' => ['sometimes', 'required', 'date_format:H:i'],
            'status' => ['sometimes', 'in:scheduled,completed,cancelled'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->hasAny(['start_time', 'end_time'])) {
                return;
            }

            /** @var ScheduledEvent|null $event */
            $event = $this->route('scheduledEvent');
            $start = $this->input('start_time') ?? ($event ? substr((string) $event->start_time, 0, 5) : null);
            $end = $this->input('end_time') ?? ($event ? substr((string) $event->end_time, 0, 5) : null);

            if ($start !== null && $end !== null && $end <= $start) {
                $validator->errors()->add('end_time', 'The end time field must be a date after start time.');
            }
        });
    }
}
