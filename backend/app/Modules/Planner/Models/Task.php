<?php

namespace App\Modules\Planner\Models;

use App\Modules\Planner\Enums\TaskPriority;
use App\Shared\Traits\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    use BelongsToUser;

    protected $table = 'dp_tasks';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'title',
        'notes',
        'priority',
        'task_date',
        'due_at',
        'completed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'priority' => TaskPriority::class,
            'due_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }
}
