<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Person;
use App\Support\BankLedger;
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

        $response = $this->get('/dashboard?mode=month&y=2026&m=3');
        $response->assertOk()->assertSee('expenseHistoryChart')->assertSee('incomeHistoryChart');
        $this->assertEquals(140, $response->viewData('totalExpense'));
        $this->assertEquals(500, $response->viewData('totalIncome'));
        $this->assertCount(31, $response->viewData('monthLineLabels'));
        $this->assertEquals(140, array_sum($response->viewData('monthLineExpense')));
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
            'mode' => 'custom', 'from' => '2026-01-15', 'to' => '2026-04-20',
            'expense_interval' => 'month', 'income_interval' => 'year',
            'expense_types' => [$food, $travel], 'income_types' => [$salary],
        ]));
        $response->assertOk();
        $this->assertEquals(1325, $response->viewData('totalExpense'));
        $this->assertEquals(1500, $response->viewData('totalIncome'));
        $this->assertEquals(1325, array_sum($response->viewData('monthLineExpense')));
        $this->assertCount(4, $response->viewData('monthLineLabels'));
        $this->assertEquals(1325, $response->viewData('pieExpenseRows')->sum('total'));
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

    public function test_yearly_global_period_and_owner_scope_apply_to_all_charts(): void
    {
        $food = $this->type('expense_types', 'Makanan');
        $other = User::create(['name' => 'Other', 'email' => 'other-history@example.test', 'password' => 'password']);
        $this->transaction('expenses', $food, '2025-02-03', 90);
        $this->transaction('expenses', $food, '2025-02-03', 100, $other->id);
        $this->transaction('expenses', $food, '2025-02-03', 300, null, true);
        $this->transaction('expenses', $food, '2026-02-03', 400);

        $response = $this->get('/dashboard?'.http_build_query([
            'mode' => 'year', 'y' => 2025, 'uid' => $this->user->id,
        ]));
        $response->assertOk();
        $this->assertSame('year', $response->viewData('mode'));
        $this->assertSame(2025, $response->viewData('ySel'));
        $this->assertEquals(90, $response->viewData('totalExpense'));
        $this->assertCount(12, $response->viewData('monthLineLabels'));
        $this->assertSame('month', $response->viewData('expenseInterval'));
        $this->assertCount(12, $response->viewData('historyExpenseTrend')['labels']);
        $this->assertEquals(90, $response->viewData('historyExpenseTrend')['series'][0]['values'][1]);
    }

    public function test_partial_month_prorates_budget_and_limits_the_heatmap(): void
    {
        $food = $this->type('expense_types', 'Makanan');
        DB::table('budgets')->insert([
            'user_id' => (string) $this->user->id, 'expense_type_id' => (string) $food,
            'year' => 2026, 'month' => 1, 'amount' => 3100,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->transaction('expenses', $food, '2026-01-16', 50);
        $this->transaction('expenses', $food, '2026-01-21', 300);

        $response = $this->get('/dashboard?mode=custom&from=2026-01-15&to=2026-01-20');
        $response->assertOk();
        $this->assertEquals(50, $response->viewData('totalExpense'));
        $this->assertCount(6, $response->viewData('heatmap'));
        $this->assertEquals(600, array_sum($response->viewData('monthLineBudget')));
        $this->assertEquals(600, $response->viewData('budgetComparisonData')[0]['budget']);
        $this->assertEquals(50, $response->viewData('budgetComparisonData')[0]['expense']);
        $this->assertSame(8.3, $response->viewData('budgetComparisonData')[0]['percentage']);
    }

    public function test_budget_percentage_is_undefined_without_a_budget(): void
    {
        $food = $this->type('expense_types', 'Makanan');
        $this->transaction('expenses', $food, '2026-01-16', 50);

        $response = $this->get('/dashboard?mode=month&y=2026&m=1')->assertOk();
        $this->assertNull($response->viewData('budgetComparisonData')[0]['percentage']);
        $response->assertSee('Tanpa anggaran');
    }

    public function test_balance_is_a_snapshot_at_the_global_end_date(): void
    {
        DB::table('opening_balances')->where('id', $this->accountId)->update(['opening_amount' => 1000]);
        $salary = $this->type('income_types', 'Gaji');
        $food = $this->type('expense_types', 'Makanan');
        $this->transaction('incomes', $salary, '2026-01-10', 200);
        $this->transaction('expenses', $food, '2026-02-10', 50);
        BankLedger::rebuildAccount($this->accountId);

        $january = $this->get('/dashboard?mode=month&y=2026&m=1')->assertOk();
        $february = $this->get('/dashboard?mode=month&y=2026&m=2')->assertOk();
        $this->assertEquals(1200, $january->viewData('totalBalance'));
        $this->assertEquals(1150, $february->viewData('totalBalance'));
        $this->assertEquals(1200, $january->viewData('pieValues')[0]);
    }

    public function test_debt_and_receivable_snapshots_use_settlement_dates(): void
    {
        $person = Person::create(['name' => 'Kontak']);
        $base = [
            'user_id' => (string) $this->user->id,
            'opening_balance_id' => (string) $this->accountId,
            'bank_id' => 1, 'person_id' => $person->id,
            'transaction_date' => '2026-01-10', 'due_date' => '2026-12-31',
            'payment_amount' => 0, 'status' => 'pending', 'comment' => '-',
            'created_at' => now(), 'updated_at' => now(),
        ];
        $payableId = DB::table('payables')->insertGetId($base + ['loan_amount' => 100]);
        $receivableId = DB::table('receivables')->insertGetId($base + ['loan_amount' => 80]);
        foreach ([['payments', 'payable_id', $payableId, 40], ['cash_receipts', 'receivable_id', $receivableId, 30]] as [$table, $key, $id, $amount]) {
            DB::table($table)->insert([
                'user_id' => $this->user->id, $key => $id,
                'opening_balance_id' => $this->accountId,
                'paid_at' => '2026-02-10', 'amount' => $amount,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $january = $this->get('/dashboard?mode=month&y=2026&m=1')->assertOk();
        $february = $this->get('/dashboard?mode=month&y=2026&m=2')->assertOk();
        $this->assertEquals(100, $january->viewData('totalDebt'));
        $this->assertEquals(80, $january->viewData('assetsReceivable'));
        $this->assertEquals(60, $february->viewData('totalDebt'));
        $this->assertEquals(50, $february->viewData('assetsReceivable'));
    }
}
