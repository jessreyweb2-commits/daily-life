<?php

namespace App\Modules\Finance\Services;

use App\Models\User;
use App\Modules\Finance\Models\Expense;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

class ExpenseService
{
    public function todayDate(User $user): string
    {
        return now($user->timezone ?? config('app.timezone'))->toDateString();
    }

    /**
     * @param  array{date?: string|null, month?: string|null, category?: string|null, all?: bool}  $filters
     * @return array{expenses: Collection<int, Expense>, meta: array<string, mixed>}
     */
    public function listForUser(User $user, array $filters = []): array
    {
        $timezone = $user->timezone ?? config('app.timezone');
        $date = $filters['date'] ?? null;
        $all = (bool) ($filters['all'] ?? false);
        $month = $date || $all ? null : ($filters['month'] ?? Carbon::now($timezone)->format('Y-m'));
        $category = $filters['category'] ?? null;

        $query = Expense::query()
            ->ownedBy($user)
            ->orderByDesc('expense_date')
            ->orderByDesc('id');

        if ($date) {
            $query->where('expense_date', $date);
        } elseif ($month) {
            $monthStart = Carbon::createFromFormat('Y-m', $month, $timezone)->startOfMonth()->toDateString();
            $monthEnd = Carbon::createFromFormat('Y-m', $month, $timezone)->endOfMonth()->toDateString();
            $query->whereBetween('expense_date', [$monthStart, $monthEnd]);
        } else {
            $query->limit(100);
        }

        if ($category) {
            $query->where('category', $category);
        }

        $expenses = $query->get();

        return [
            'expenses' => $expenses,
            'meta' => $this->buildMeta($expenses, $timezone, $date, $month, $category),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): Expense
    {
        return Expense::query()->create([
            'user_id' => $user->id,
            'title' => trim((string) $data['title']),
            'category' => $data['category'],
            'amount' => round((float) $data['amount'], 2),
            'currency' => strtoupper(trim((string) ($data['currency'] ?? 'USD'))),
            'expense_date' => $data['expense_date'] ?? $this->todayDate($user),
            'payment_method' => $data['payment_method'] ?? null,
            'notes' => isset($data['notes']) && trim((string) $data['notes']) !== ''
                ? trim((string) $data['notes'])
                : null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Expense $expense, array $data): Expense
    {
        $expense->fill([
            'title' => array_key_exists('title', $data) ? trim((string) $data['title']) : $expense->title,
            'category' => $data['category'] ?? $expense->category,
            'amount' => array_key_exists('amount', $data) ? round((float) $data['amount'], 2) : $expense->amount,
            'currency' => array_key_exists('currency', $data)
                ? strtoupper(trim((string) $data['currency']))
                : $expense->currency,
            'expense_date' => $data['expense_date'] ?? $expense->expense_date,
            'payment_method' => array_key_exists('payment_method', $data)
                ? $data['payment_method']
                : $expense->payment_method,
            'notes' => array_key_exists('notes', $data)
                ? (isset($data['notes']) && trim((string) $data['notes']) !== '' ? trim((string) $data['notes']) : null)
                : $expense->notes,
        ]);

        $expense->save();

        return $expense->refresh();
    }

    public function delete(Expense $expense): void
    {
        $expense->delete();
    }

    /**
     * @param  Collection<int, Expense>  $expenses
     * @return array<string, mixed>
     */
    private function buildMeta(
        Collection $expenses,
        string $timezone,
        ?string $date,
        ?string $month,
        ?string $category,
    ): array {
        $totalsByCurrency = [];
        $categoryTotals = [];

        foreach ($expenses as $expense) {
            $currency = $expense->currency;
            $amount = (float) $expense->amount;

            if (! isset($totalsByCurrency[$currency])) {
                $totalsByCurrency[$currency] = [
                    'currency' => $currency,
                    'total' => 0.0,
                ];
            }

            $totalsByCurrency[$currency]['total'] = round($totalsByCurrency[$currency]['total'] + $amount, 2);

            $categoryKey = "{$expense->category}|{$currency}";
            if (! isset($categoryTotals[$categoryKey])) {
                $categoryTotals[$categoryKey] = [
                    'category' => $expense->category,
                    'currency' => $currency,
                    'total' => 0.0,
                    'count' => 0,
                ];
            }

            $categoryTotals[$categoryKey]['total'] = round($categoryTotals[$categoryKey]['total'] + $amount, 2);
            $categoryTotals[$categoryKey]['count']++;
        }

        ksort($totalsByCurrency);

        $sortedCategories = array_values($categoryTotals);
        usort($sortedCategories, fn (array $a, array $b) => $b['total'] <=> $a['total']);

        return [
            'timezone' => $timezone,
            'date' => $date,
            'month' => $month,
            'category' => $category,
            'count' => $expenses->count(),
            'totals_by_currency' => array_values($totalsByCurrency),
            'category_totals' => $sortedCategories,
        ];
    }
}
