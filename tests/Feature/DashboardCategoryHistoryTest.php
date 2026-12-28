<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\IamSeeder;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;

class DashboardCategoryHistoryTest extends TestCase
{
    private User $user;
    private int $accountId;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
            'session.driver' => 'array',
            'cache.default' => 'array',
            'app.key' => 'base64:'.base64_encode(random_bytes(32)),
        ]);
        DB::purge('sqlite');
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        $this->seed(IamSeeder::class);
        $this->user = User::create(['name' => 'Owner', 'email' => 'history@example.test', 'password' => 'password']);
        $this->artisan('iam:admin', ['email' => $this->user->email])->assertSuccessful();
        $this->actingAs($this->user->refresh());

        $this->accountId = DB::table('opening_balances')->insertGetId([
            'name' => 'Bank Utama', 'category' => 'bank', 'opening_amount' => 0,
            'current_amount' => 0, 'effective_date' => '2026-01-01', 'notes' => '-',
            'user_id' => (string) $this->user->id, 'bank_id' => '1',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function type(string $table, string $name): int
    {
        return DB::table($table)->insertGetId([
            'name' => $name, 'description' => '-', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function transaction(string $table, int $typeId, string $date, int $amount, ?int $userId = null, bool $deleted = false): void
    {
        DB::table($table)->insert([
            'user_id' => (string) ($userId ?? $this->user->id),
            'opening_balance_id' => (string) $this->accountId,
            $table === 'expenses' ? 'expense_type_id' : 'income_type_id' => (string) $typeId,
            'bank_id' => '1', 'transaction_date' => $date,
            'amount' => $amount, 'description' => 'Riwayat',
            'deleted_at' => $deleted ? now() : null,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_monthly_history_shows_both_charts_and_all_types_by_default(): void
    {
        $food = $this->type('expense_types', 'Makanan');
        $travel = $this->type('expense_types', 'Transportasi');
        $salary = $this->type('income_types', 'Gaji');
        $this->transaction('expenses', $food, '2026-03-03', 100);
        $this->transaction('expenses', $travel, '2026-03-03', 40);
        $this->transaction('incomes', $salary, '2026-03-04', 500);
        $this->transaction('expenses', $food, '2026-04-03', 999);

        $response = $this->get('/dashboard?history_period=month&history_year=2026&history_month=3');
        $response->assertOk()->assertSee('expenseHistoryChart')->assertSee('incomeHistoryChart');
        $this->assertSame([], $response->viewData('selectedExpenseTypes'));
        $this->assertCount(31, $response->viewData('historyExpenseTrend')['labels']);
        $this->assertSame(['Makanan', 'Transportasi'], array_column($response->viewData('historyExpenseTrend')['series'], 'name'));
        $this->assertEquals(100, $response->viewData('historyExpenseTrend')['series'][0]['values'][2]);
        $this->assertEquals(40, $response->viewData('historyExpenseTrend')['series'][1]['values'][2]);
        $this->assertEquals(500, $response->viewData('historyIncomeTrend')['series'][0]['values'][3]);
    }

    public function test_custom_range_and_each_charts_type_and_interval_filters(): void
    {
        $food = $this->type('expense_types', 'Makanan');
        $travel = $this->type('expense_types', 'Transportasi');
        $rent = $this->type('expense_types', 'Sewa');
        $salary = $this->type('income_types', 'Gaji');
        $gift = $this->type('income_types', 'Hadiah');
        $this->transaction('expenses', $food, '2026-01-16', 100);
        $this->transaction('expenses', $food, '2026-02-02', 25);
        $this->transaction('expenses', $travel, '2026-01-18', 400);
        $this->transaction('expenses', $rent, '2026-01-18', 800);
        $this->transaction('incomes', $salary, '2026-04-20', 600);
        $this->transaction('incomes', $gift, '2026-03-01', 900);
        $this->transaction('expenses', $food, '2026-01-14', 300);
        $this->transaction('incomes', $salary, '2026-04-21', 300);

        $response = $this->get('/dashboard?'.http_build_query([
            'history_period' => 'custom', 'history_from' => '2026-01-15', 'history_to' => '2026-04-20',
            'expense_interval' => 'month', 'income_interval' => 'year',
            'expense_types' => [$food, $travel], 'income_types' => [$salary],
        ]));
        $response->assertOk();
        $this->assertSame([$food, $travel], $response->viewData('selectedExpenseTypes'));
        $this->assertSame([$salary], $response->viewData('selectedIncomeTypes'));
        $expense = $response->viewData('historyExpenseTrend');
        $income = $response->viewData('historyIncomeTrend');
        $this->assertCount(4, $expense['labels']);
        $this->assertSame([100.0, 25.0, 0.0, 0.0], $expense['series'][0]['values']);
        $this->assertSame([400.0, 0.0, 0.0, 0.0], $expense['series'][1]['values']);
        $this->assertSame(['2026'], $income['labels']);
        $this->assertSame([600.0], $income['series'][0]['values']);
    }

    public function test_yearly_history_keeps_main_dashboard_period_and_owner_scope_independent(): void
    {
        $food = $this->type('expense_types', 'Makanan');
        $other = User::create(['name' => 'Other', 'email' => 'other-history@example.test', 'password' => 'password']);
        $this->transaction('expenses', $food, '2025-02-03', 90);
        $this->transaction('expenses', $food, '2025-02-03', 100, $other->id);
        $this->transaction('expenses', $food, '2025-02-03', 300, null, true);
        $this->transaction('expenses', $food, '2026-02-03', 400);

        $response = $this->get('/dashboard?'.http_build_query([
            'mode' => 'month', 'y' => 2026, 'm' => 3, 'uid' => $this->user->id,
            'history_period' => 'year', 'history_year' => 2025,
        ]));
        $response->assertOk();
        $this->assertSame('month', $response->viewData('mode'));
        $this->assertSame(2026, $response->viewData('ySel'));
        $this->assertSame(2025, $response->viewData('historyYear'));
        $this->assertSame('month', $response->viewData('expenseInterval'));
        $this->assertCount(12, $response->viewData('historyExpenseTrend')['labels']);
        $this->assertEquals(90, $response->viewData('historyExpenseTrend')['series'][0]['values'][1]);
    }
}
