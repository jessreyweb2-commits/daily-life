<?php

namespace App\Modules\Finance\Services;

use App\Models\User;
use App\Modules\Finance\Models\IncomeSource;
use Carbon\Carbon;

class IncomeProjectionService
{
    public static function monthlyGross(IncomeSource $source): float
    {
        $amount = (float) $source->amount;

        $monthly = match ($source->frequency) {
            'weekly' => $amount * 52 / 12,
            'biweekly' => $amount * 26 / 12,
            'semimonthly' => $amount * 2,
            'monthly' => $amount,
            'quarterly' => $amount / 3,
            'yearly' => $amount / 12,
            default => 0.0,
        };

        return round($monthly, 2);
    }

    public static function applyTax(float $gross, ?float $taxRate): float
    {
        $rate = max(0.0, min(100.0, (float) ($taxRate ?? 0.0)));

        return round($gross * (1 - ($rate / 100)), 2);
    }

    /**
     * @return array<string, mixed>
     */
    public function project(User $user, int $months = 6, ?string $currencyFilter = null): array
    {
        $months = max(1, min(12, $months));
        $timezone = $user->timezone ?? config('app.timezone');
        $today = Carbon::now($timezone);
        $baseMonth = $today->copy()->startOfMonth();
        $normalizedCurrency = $currencyFilter ? strtoupper(trim($currencyFilter)) : null;

        $sources = IncomeSource::query()
            ->ownedBy($user)
            ->where('is_active', true)
            ->when($normalizedCurrency, fn ($query) => $query->where('currency', $normalizedCurrency))
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        $currencyTotals = [];
        $sourceBreakdowns = [];
        $timeline = [];

        for ($i = 0; $i < $months; $i++) {
            $monthStart = $baseMonth->copy()->addMonths($i);
            $timeline[$monthStart->format('Y-m')] = [
                'month' => $monthStart->format('Y-m'),
                'label' => $monthStart->format('F Y'),
                'start_date' => $monthStart->toDateString(),
                'end_date' => $monthStart->copy()->endOfMonth()->toDateString(),
                'currencies' => [],
            ];
        }

        foreach ($sources as $source) {
            $currency = $source->currency;
            if (! isset($currencyTotals[$currency])) {
                $currencyTotals[$currency] = [
                    'currency' => $currency,
                    'monthly_gross' => 0.0,
                    'monthly_net' => 0.0,
                    'annual_gross' => 0.0,
                    'annual_net' => 0.0,
                    'horizon_gross' => 0.0,
                    'horizon_net' => 0.0,
                ];
            }

            $monthlyGross = self::monthlyGross($source);
            $monthlyNet = self::applyTax($monthlyGross, $source->tax_rate);
            $annualGross = round($monthlyGross * 12, 2);
            $annualNet = round($monthlyNet * 12, 2);

            $currencyTotals[$currency]['monthly_gross'] = round($currencyTotals[$currency]['monthly_gross'] + $monthlyGross, 2);
            $currencyTotals[$currency]['monthly_net'] = round($currencyTotals[$currency]['monthly_net'] + $monthlyNet, 2);
            $currencyTotals[$currency]['annual_gross'] = round($currencyTotals[$currency]['annual_gross'] + $annualGross, 2);
            $currencyTotals[$currency]['annual_net'] = round($currencyTotals[$currency]['annual_net'] + $annualNet, 2);

            $horizonGross = 0.0;
            $horizonNet = 0.0;

            foreach ($timeline as $monthKey => &$bucket) {
                [$monthGross, $monthNet] = $this->sourceContributionForMonth(
                    $source,
                    $monthKey,
                    $bucket['start_date'],
                    $bucket['end_date'],
                    $baseMonth->format('Y-m'),
                    $monthlyGross,
                    $monthlyNet,
                );

                if ($monthGross <= 0.0) {
                    continue;
                }

                $horizonGross = round($horizonGross + $monthGross, 2);
                $horizonNet = round($horizonNet + $monthNet, 2);

                if (! isset($bucket['currencies'][$currency])) {
                    $bucket['currencies'][$currency] = [
                        'currency' => $currency,
                        'gross' => 0.0,
                        'net' => 0.0,
                    ];
                }

                $bucket['currencies'][$currency]['gross'] = round($bucket['currencies'][$currency]['gross'] + $monthGross, 2);
                $bucket['currencies'][$currency]['net'] = round($bucket['currencies'][$currency]['net'] + $monthNet, 2);
            }
            unset($bucket);

            $currencyTotals[$currency]['horizon_gross'] = round($currencyTotals[$currency]['horizon_gross'] + $horizonGross, 2);
            $currencyTotals[$currency]['horizon_net'] = round($currencyTotals[$currency]['horizon_net'] + $horizonNet, 2);

            $sourceBreakdowns[] = [
                'id' => $source->id,
                'name' => $source->name,
                'type' => $source->type,
                'currency' => $currency,
                'frequency' => $source->frequency,
                'amount' => round((float) $source->amount, 2),
                'tax_rate' => $source->tax_rate !== null ? round((float) $source->tax_rate, 2) : null,
                'monthly_gross' => $monthlyGross,
                'monthly_net' => $monthlyNet,
                'annual_gross' => $annualGross,
                'annual_net' => $annualNet,
                'horizon_gross' => $horizonGross,
                'horizon_net' => $horizonNet,
            ];
        }

        $formattedTimeline = array_values(array_map(function (array $bucket): array {
            return [
                'month' => $bucket['month'],
                'label' => $bucket['label'],
                'totals_by_currency' => array_values($bucket['currencies']),
            ];
        }, $timeline));

        ksort($currencyTotals);

        return [
            'data' => [
                'totals_by_currency' => array_values($currencyTotals),
                'sources' => $sourceBreakdowns,
                'timeline' => $formattedTimeline,
            ],
            'meta' => [
                'timezone' => $timezone,
                'as_of_date' => $today->toDateString(),
                'months' => $months,
                'active_sources_count' => $sources->count(),
                'currencies' => array_keys($currencyTotals),
            ],
        ];
    }

    /**
     * @return array{0: float, 1: float}
     */
    private function sourceContributionForMonth(
        IncomeSource $source,
        string $monthKey,
        string $monthStart,
        string $monthEnd,
        string $currentMonthKey,
        float $monthlyGross,
        float $monthlyNet,
    ): array {
        if ($source->frequency === 'one_time') {
            $targetMonth = $source->start_date ? substr($source->start_date, 0, 7) : $currentMonthKey;

            if ($targetMonth !== $monthKey) {
                return [0.0, 0.0];
            }

            $gross = round((float) $source->amount, 2);

            return [$gross, self::applyTax($gross, $source->tax_rate)];
        }

        if ($source->start_date && $source->start_date > $monthEnd) {
            return [0.0, 0.0];
        }

        if ($source->end_date && $source->end_date < $monthStart) {
            return [0.0, 0.0];
        }

        return [$monthlyGross, $monthlyNet];
    }
}
