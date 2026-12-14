<?php

namespace App\Modules\Finance\Services;

use App\Models\User;
use App\Modules\Finance\Models\IncomeSource;
use Illuminate\Database\Eloquent\Collection;

class IncomeSourceService
{
    /**
     * @return Collection<int, IncomeSource>
     */
    public function listForUser(User $user, ?bool $activeOnly = null): Collection
    {
        $query = IncomeSource::query()
            ->ownedBy($user)
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->orderBy('id');

        if ($activeOnly !== null) {
            $query->where('is_active', $activeOnly);
        }

        return $query->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): IncomeSource
    {
        return IncomeSource::query()->create([
            'user_id' => $user->id,
            'name' => trim((string) $data['name']),
            'type' => $data['type'],
            'amount' => round((float) $data['amount'], 2),
            'currency' => $this->normalizeCurrency($data['currency'] ?? 'USD'),
            'frequency' => $data['frequency'],
            'is_active' => $data['is_active'] ?? true,
            'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null,
            'payer_name' => $this->nullableTrim($data['payer_name'] ?? null),
            'payment_method' => $data['payment_method'] ?? null,
            'pay_day' => $data['pay_day'] ?? null,
            'tax_rate' => isset($data['tax_rate']) ? round((float) $data['tax_rate'], 2) : null,
            'notes' => $this->nullableTrim($data['notes'] ?? null),
            'custom_fields' => $this->normalizeCustomFields($data['custom_fields'] ?? null),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(IncomeSource $source, array $data): IncomeSource
    {
        $source->fill([
            'name' => array_key_exists('name', $data) ? trim((string) $data['name']) : $source->name,
            'type' => $data['type'] ?? $source->type,
            'amount' => array_key_exists('amount', $data) ? round((float) $data['amount'], 2) : $source->amount,
            'currency' => array_key_exists('currency', $data)
                ? $this->normalizeCurrency($data['currency'])
                : $source->currency,
            'frequency' => $data['frequency'] ?? $source->frequency,
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $source->is_active,
            'start_date' => array_key_exists('start_date', $data) ? $data['start_date'] : $source->start_date,
            'end_date' => array_key_exists('end_date', $data) ? $data['end_date'] : $source->end_date,
        ]);

        $this->applyDetails($source, $data);

        $source->save();

        return $source->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateDetails(IncomeSource $source, array $data): IncomeSource
    {
        $this->applyDetails($source, $data);
        $source->save();

        return $source->refresh();
    }

    public function delete(IncomeSource $source): void
    {
        $source->delete();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function applyDetails(IncomeSource $source, array $data): void
    {
        if (array_key_exists('payer_name', $data)) {
            $source->payer_name = $this->nullableTrim($data['payer_name']);
        }

        if (array_key_exists('payment_method', $data)) {
            $source->payment_method = $data['payment_method'];
        }

        if (array_key_exists('pay_day', $data)) {
            $source->pay_day = $data['pay_day'];
        }

        if (array_key_exists('tax_rate', $data)) {
            $source->tax_rate = $data['tax_rate'] !== null ? round((float) $data['tax_rate'], 2) : null;
        }

        if (array_key_exists('notes', $data)) {
            $source->notes = $this->nullableTrim($data['notes']);
        }

        if (array_key_exists('custom_fields', $data)) {
            $source->custom_fields = $this->normalizeCustomFields($data['custom_fields']);
        }
    }

    private function normalizeCurrency(?string $currency): string
    {
        return strtoupper(trim($currency ?: 'USD'));
    }

    private function nullableTrim(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * @param  array<int, array{label: string, value: string}>|null  $fields
     * @return list<array{label: string, value: string}>|null
     */
    private function normalizeCustomFields(?array $fields): ?array
    {
        if ($fields === null) {
            return null;
        }

        $normalized = [];

        foreach ($fields as $field) {
            $label = trim((string) ($field['label'] ?? ''));
            $value = trim((string) ($field['value'] ?? ''));

            if ($label !== '' && $value !== '') {
                $normalized[] = [
                    'label' => $label,
                    'value' => $value,
                ];
            }
        }

        return $normalized;
    }
}
