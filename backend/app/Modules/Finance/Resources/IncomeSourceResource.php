<?php

namespace App\Modules\Finance\Resources;

use App\Modules\Finance\Models\IncomeSource;
use App\Modules\Finance\Services\IncomeProjectionService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin IncomeSource
 */
class IncomeSourceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $monthlyGross = IncomeProjectionService::monthlyGross($this->resource);
        $monthlyNet = IncomeProjectionService::applyTax($monthlyGross, $this->tax_rate);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type,
            'amount' => round((float) $this->amount, 2),
            'currency' => $this->currency,
            'frequency' => $this->frequency,
            'is_active' => (bool) $this->is_active,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'payer_name' => $this->payer_name,
            'payment_method' => $this->payment_method,
            'pay_day' => $this->pay_day,
            'tax_rate' => $this->tax_rate !== null ? round((float) $this->tax_rate, 2) : null,
            'notes' => $this->notes,
            'custom_fields' => $this->custom_fields ?? [],
            'monthly_equivalent' => $monthlyGross,
            'net_monthly_equivalent' => $monthlyNet,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
