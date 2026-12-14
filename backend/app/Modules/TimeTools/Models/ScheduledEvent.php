<?php

namespace App\Modules\TimeTools\Models;

use App\Shared\Traits\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

class ScheduledEvent extends Model
{
    use BelongsToUser;

    protected $table = 'dp_scheduled_events';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'title',
        'notes',
        'scheduled_date',
        'start_time',
        'end_time',
        'status',
    ];
}
