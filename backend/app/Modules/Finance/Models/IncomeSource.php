<?php

namespace App\Modules\Finance\Models;

use App\Shared\Traits\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

class IncomeSource extends Model
{
    use BelongsToUser;

    protected $table = 'dp_income_sources';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'name',
        'type',
        'amount',
        'currency',
        'frequency',
        'is_active',
        'start_date',
        'end_date',
        'payer_name',
        'payment_method',
        'pay_day',
        'tax_rate',
        'notes',
        'custom_fields',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'float',
            'is_active' => 'boolean',
            'pay_day' => 'integer',
            'tax_rate' => 'float',
            'custom_fields' => 'array',
        ];
    }
}
