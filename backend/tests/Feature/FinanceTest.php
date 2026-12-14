<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\IncomeSource;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FinanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_manage_income_sources_and_custom_details(): void
    {
        $user = $this->onboardedUser(['timezone' => 'Asia/Manila']);
        Sanctum::actingAs($user);

        $created = $this->postJson('/api/v1/finance/income-sources', [
            'name' => 'Primary Engineering Salary',
            'type' => 'salary',
            'amount' => 3000,
            'currency' => 'usd',
            'frequency' => 'monthly',
            'start_date' => '2026-01-01',
        ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Primary Engineering Salary')
            ->assertJsonPath('data.currency', 'USD')
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.monthly_equivalent', 3000)
            ->assertJsonPath('data.net_monthly_equivalent', 3000)
            ->json('data');

        // D02: Attach custom income details via dedicated endpoint.
        $this->patchJson("/api/v1/finance/income-sources/{$created['id']}/details", [
            'payer_name' => 'Acme Labs Inc.',
            'payment_method' => 'direct_deposit',
            'pay_day' => 15,
            'tax_rate' => 20,
            'notes' => 'Paid every 15th of the month.',
            'custom_fields' => [
                ['label' => 'Cost Center', 'value' => 'ENG-42'],
                ['label' => 'Department', 'value' => 'Platform'],
            ],
        ])
            ->assertOk()
            ->assertJsonPath('data.payer_name', 'Acme Labs Inc.')
            ->assertJsonPath('data.payment_method', 'direct_deposit')
            ->assertJsonPath('data.pay_day', 15)
            ->assertJsonPath('data.tax_rate', 20)
            ->assertJsonPath('data.net_monthly_equivalent', 2400)
            ->assertJsonCount(2, 'data.custom_fields');

        // D01: Create an inactive second source and verify active filtering.
        $paused = $this->postJson('/api/v1/finance/income-sources', [
            'name' => 'Paused Consulting',
            'type' => 'freelance',
            'amount' => 500,
            'currency' => 'USD',
            'frequency' => 'weekly',
            'is_active' => false,
        ])
            ->assertCreated()
            ->assertJsonPath('data.is_active', false)
            ->json('data');

        $this->getJson('/api/v1/finance/income-sources')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/v1/finance/income-sources?active=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $created['id']);

        // Update and delete paused source.
        $this->patchJson("/api/v1/finance/income-sources/{$paused['id']}", [
            'amount' => 600,
            'is_active' => true,
        ])
            ->assertOk()
            ->assertJsonPath('data.amount', 600)
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.monthly_equivalent', 2600);

        $this->deleteJson("/api/v1/finance/income-sources/{$paused['id']}")
            ->assertNoContent();

        $this->assertDatabaseCount('dp_income_sources', 1);
    }

    public function test_automatic_income_projection_calculates_gross_net_and_timeline_in_user_timezone(): void
    {
        // 2026-12-13 16:30 UTC is 2026-12-14 00:30 in Asia/Manila.
        $this->travelTo(Carbon::parse('2026-12-13 16:30:00', 'UTC'));

        $user = $this->onboardedUser(['timezone' => 'Asia/Manila']);
        Sanctum::actingAs($user);

        // Active monthly salary: 4000 USD with 25% tax -> 3000 net/mo.
        $this->postJson('/api/v1/finance/income-sources', [
            'name' => 'Salary',
            'type' => 'salary',
            'amount' => 4000,
            'currency' => 'USD',
            'frequency' => 'monthly',
            'tax_rate' => 25,
        ])->assertCreated();

        // Active one-time bonus in 2027-01: 1000 USD with 10% tax -> 900 net in Jan 2027 only.
        $this->postJson('/api/v1/finance/income-sources', [
            'name' => 'January Bonus',
            'type' => 'other',
            'amount' => 1000,
            'currency' => 'USD',
            'frequency' => 'one_time',
            'start_date' => '2027-01-15',
            'tax_rate' => 10,
        ])->assertCreated();

        // Active EUR source starting in 2027-02 only.
        $this->postJson('/api/v1/finance/income-sources', [
            'name' => 'EU Retainer',
            'type' => 'freelance',
            'amount' => 1200,
            'currency' => 'EUR',
            'frequency' => 'monthly',
            'start_date' => '2027-02-01',
        ])->assertCreated();

        // Inactive source must be excluded from projections.
        $this->postJson('/api/v1/finance/income-sources', [
            'name' => 'Inactive Side Gig',
            'type' => 'freelance',
            'amount' => 9999,
            'currency' => 'USD',
            'frequency' => 'monthly',
            'is_active' => false,
        ])->assertCreated();

        $response = $this->getJson('/api/v1/finance/income-projection?months=3')
            ->assertOk()
            ->assertJsonPath('meta.as_of_date', '2026-12-14')
            ->assertJsonPath('meta.timezone', 'Asia/Manila')
            ->assertJsonPath('meta.months', 3)
            ->assertJsonPath('meta.active_sources_count', 3)
            ->assertJsonCount(3, 'data.timeline')
            ->assertJsonPath('data.timeline.0.month', '2026-12')
            ->assertJsonPath('data.timeline.1.month', '2027-01')
            ->assertJsonPath('data.timeline.2.month', '2027-02')
            ->json();

        $usdSummary = collect($response['data']['totals_by_currency'])->firstWhere('currency', 'USD');
        $this->assertEquals(4000.0, $usdSummary['monthly_gross']);
        $this->assertEquals(3000.0, $usdSummary['monthly_net']);
        // 3 months of 4000 + 1000 one-time bonus = 13000 gross; 3*3000 + 900 = 9900 net.
        $this->assertEquals(13000.0, $usdSummary['horizon_gross']);
        $this->assertEquals(9900.0, $usdSummary['horizon_net']);

        // Timeline month 2 (2027-01) should include the one-time bonus (4000+1000=5000 gross, 3900 net).
        $janUsd = collect($response['data']['timeline'][1]['totals_by_currency'])->firstWhere('currency', 'USD');
        $this->assertEquals(5000.0, $janUsd['gross']);
        $this->assertEquals(3900.0, $janUsd['net']);

        // Currency filter returns only USD.
        $this->getJson('/api/v1/finance/income-projection?months=3&currency=USD')
            ->assertOk()
            ->assertJsonCount(1, 'data.totals_by_currency')
            ->assertJsonPath('data.totals_by_currency.0.currency', 'USD');
    }

    public function test_a_user_can_log_filter_update_and_delete_manual_expenses(): void
    {
        $this->travelTo(Carbon::parse('2026-12-13 16:30:00', 'UTC'));

        $user = $this->onboardedUser(['timezone' => 'Asia/Manila']);
        Sanctum::actingAs($user);

        // Expense 1: defaults to user's local date (2026-12-14).
        $first = $this->postJson('/api/v1/finance/expenses', [
            'title' => 'Groceries',
            'category' => 'food',
            'amount' => 45.5,
            'currency' => 'USD',
            'payment_method' => 'card',
            'notes' => 'Market run',
        ])
            ->assertCreated()
            ->assertJsonPath('data.expense_date', '2026-12-14')
            ->assertJsonPath('data.amount', 45.5)
            ->json('data');

        // Expense 2: same month, different date & category.
        $second = $this->postJson('/api/v1/finance/expenses', [
            'title' => 'Metro Pass',
            'category' => 'transport',
            'amount' => 20,
            'currency' => 'USD',
            'expense_date' => '2026-12-05',
        ])
            ->assertCreated()
            ->json('data');

        // Expense 3: previous month (excluded from default December query).
        $this->postJson('/api/v1/finance/expenses', [
            'title' => 'November Internet',
            'category' => 'utilities',
            'amount' => 60,
            'currency' => 'USD',
            'expense_date' => '2026-11-20',
        ])->assertCreated();

        $this->getJson('/api/v1/finance/expenses')
            ->assertOk()
            ->assertJsonPath('meta.month', '2026-12')
            ->assertJsonPath('meta.count', 2)
            ->assertJsonPath('meta.totals_by_currency.0.total', 65.5)
            ->assertJsonCount(2, 'meta.category_totals');

        $this->getJson('/api/v1/finance/expenses?date=2026-12-14')
            ->assertOk()
            ->assertJsonPath('meta.count', 1)
            ->assertJsonPath('data.0.id', $first['id']);

        $this->getJson('/api/v1/finance/expenses?all=1&category=utilities')
            ->assertOk()
            ->assertJsonPath('meta.count', 1)
            ->assertJsonPath('data.0.title', 'November Internet');

        $this->patchJson("/api/v1/finance/expenses/{$second['id']}", [
            'amount' => 25,
            'category' => 'utilities',
        ])
            ->assertOk()
            ->assertJsonPath('data.amount', 25)
            ->assertJsonPath('data.category', 'utilities');

        $this->deleteJson("/api/v1/finance/expenses/{$first['id']}")
            ->assertNoContent();

        $this->assertDatabaseCount('dp_expenses', 2);
    }

    public function test_finance_records_are_strictly_private_and_isolated_from_other_users_admins_and_guests(): void
    {
        $owner = $this->onboardedUser(['timezone' => 'UTC']);
        $other = $this->onboardedUser(['timezone' => 'UTC']);
        $admin = User::factory()->admin()->create();

        Sanctum::actingAs($owner);
        $sourceId = $this->postJson('/api/v1/finance/income-sources', [
            'name' => 'Private Salary',
            'type' => 'salary',
            'amount' => 5000,
            'frequency' => 'monthly',
        ])->assertCreated()->json('data.id');

        $expenseId = $this->postJson('/api/v1/finance/expenses', [
            'title' => 'Private Rent',
            'category' => 'housing',
            'amount' => 1500,
        ])->assertCreated()->json('data.id');

        $sourceModel = IncomeSource::query()->findOrFail($sourceId);
        $expenseModel = Expense::query()->findOrFail($expenseId);

        // Policy strictly denies admin read & write on private finance models.
        $this->assertFalse(Gate::forUser($admin)->allows('viewAny', IncomeSource::class));
        $this->assertFalse(Gate::forUser($admin)->allows('view', $sourceModel));
        $this->assertFalse(Gate::forUser($admin)->allows('update', $sourceModel));
        $this->assertFalse(Gate::forUser($admin)->allows('delete', $sourceModel));
        $this->assertFalse(Gate::forUser($admin)->allows('viewAny', Expense::class));
        $this->assertFalse(Gate::forUser($admin)->allows('view', $expenseModel));
        $this->assertFalse(Gate::forUser($admin)->allows('update', $expenseModel));
        $this->assertFalse(Gate::forUser($admin)->allows('delete', $expenseModel));

        // Other user cannot see or mutate owner's records.
        Sanctum::actingAs($other);
        $this->getJson('/api/v1/finance/income-sources')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/finance/income-projection')
            ->assertOk()
            ->assertJsonPath('meta.active_sources_count', 0);
        $this->getJson('/api/v1/finance/expenses')->assertOk()->assertJsonCount(0, 'data');

        $this->patchJson("/api/v1/finance/income-sources/{$sourceId}", ['amount' => 100])->assertForbidden();
        $this->patchJson("/api/v1/finance/income-sources/{$sourceId}/details", ['notes' => 'x'])->assertForbidden();
        $this->deleteJson("/api/v1/finance/income-sources/{$sourceId}")->assertForbidden();
        $this->patchJson("/api/v1/finance/expenses/{$expenseId}", ['amount' => 1])->assertForbidden();
        $this->deleteJson("/api/v1/finance/expenses/{$expenseId}")->assertForbidden();

        // Admin is forbidden from all finance endpoints.
        Sanctum::actingAs($admin);
        $this->getJson('/api/v1/finance/income-sources')->assertForbidden();
        $this->postJson('/api/v1/finance/income-sources', [
            'name' => 'Admin Attempt',
            'type' => 'salary',
            'amount' => 100,
            'frequency' => 'monthly',
        ])->assertForbidden();
        $this->getJson('/api/v1/finance/income-projection')->assertForbidden();
        $this->getJson('/api/v1/finance/expenses')->assertForbidden();
        $this->postJson('/api/v1/finance/expenses', [
            'title' => 'Admin Expense',
            'category' => 'other',
            'amount' => 10,
        ])->assertForbidden();

        // Guests are unauthorized.
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/finance/income-sources')->assertUnauthorized();
        $this->getJson('/api/v1/finance/income-projection')->assertUnauthorized();
        $this->getJson('/api/v1/finance/expenses')->assertUnauthorized();
    }

    public function test_finance_endpoints_validate_inputs(): void
    {
        Sanctum::actingAs($this->onboardedUser(['timezone' => 'UTC']));

        $this->postJson('/api/v1/finance/income-sources', [
            'name' => '',
            'type' => 'crypto',
            'amount' => 0,
            'frequency' => 'hourly',
            'start_date' => '2026-12-20',
            'end_date' => '2026-12-01',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'type', 'amount', 'frequency', 'end_date']);

        $sourceId = $this->postJson('/api/v1/finance/income-sources', [
            'name' => 'Contract',
            'type' => 'freelance',
            'amount' => 1000,
            'frequency' => 'monthly',
            'start_date' => '2026-12-10',
        ])->assertCreated()->json('data.id');

        // Partial PATCH end_date before stored start_date must fail validation.
        $this->patchJson("/api/v1/finance/income-sources/{$sourceId}", [
            'end_date' => '2026-12-01',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['end_date']);

        $this->patchJson("/api/v1/finance/income-sources/{$sourceId}/details", [
            'pay_day' => 35,
            'tax_rate' => 150,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['pay_day', 'tax_rate']);

        $this->postJson('/api/v1/finance/expenses', [
            'title' => 'Bad Expense',
            'category' => 'invalid-cat',
            'amount' => -10,
            'expense_date' => '14-12-2026',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category', 'amount', 'expense_date']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function onboardedUser(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => 'user',
            'timezone' => 'UTC',
            'onboarding_completed_at' => now(),
        ], $attributes));
    }
}
