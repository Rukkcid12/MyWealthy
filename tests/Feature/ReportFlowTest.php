<?php

namespace Tests\Feature;

use App\Models\CashBank;
use App\Models\ExpenseType;
use App\Models\IncomeType;
use App\Models\OpeningBalance;
use App\Models\User;
use App\Support\CurrentAmount;
use Database\Seeders\IamSeeder;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;

class ReportFlowTest extends TestCase
{
    private User $admin;
    private User $other;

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
        $this->admin = User::create(['name' => 'Admin', 'email' => 'report-admin@example.test', 'password' => 'password']);
        $this->artisan('iam:admin', ['email' => $this->admin->email])->assertSuccessful();
        $this->other = User::create(['name' => 'Sari', 'email' => 'report-sari@example.test', 'password' => 'password']);
        $this->actingAs($this->admin->refresh());
    }

    private function account(User $owner, string $name, int $opening = 0): OpeningBalance
    {
        $bank = CashBank::create([
            'bank_name' => $name, 'bank_id' => '12345', 'user_id' => (string) $owner->id, 'category' => 'Bank',
        ]);

        return OpeningBalance::create([
            'name' => $name, 'bank_id' => (string) $bank->id, 'user_id' => (string) $owner->id,
            'category' => 'Bank', 'opening_amount' => $opening, 'current_amount' => $opening,
            'effective_date' => '2026-01-01', 'notes' => 'Mulai',
        ]);
    }

    private function transaction(string $table, OpeningBalance $account, string $typeColumn, int $typeId, string $date, int $amount, string $description, bool $deleted = false): void
    {
        DB::table($table)->insert([
            'user_id' => (string) $account->user_id,
            'opening_balance_id' => (string) $account->id,
            'bank_id' => (string) $account->bank_id,
            $typeColumn => (string) $typeId,
            'transaction_date' => $date,
            'amount' => $amount,
            'description' => $description,
            'deleted_at' => $deleted ? now() : null,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_income_and_expense_reports_share_active_filtered_source_data(): void
    {
        $mine = $this->account($this->admin, 'Bank Admin');
        $theirs = $this->account($this->other, 'Bank Sari');
        $food = ExpenseType::create(['name' => 'Makan', 'description' => '-']);
        $travel = ExpenseType::create(['name' => 'Jalan', 'description' => '-']);
        $salary = IncomeType::create(['name' => 'Gaji', 'description' => '-']);

        $this->transaction('expenses', $mine, 'expense_type_id', $food->id, '2026-03-04', 100, 'Belanja sayur');
        $this->transaction('expenses', $mine, 'expense_type_id', $travel->id, '2026-03-05', 40, 'Naik kereta');
        $this->transaction('expenses', $mine, 'expense_type_id', $food->id, '2026-03-06', 999, 'Sudah dihapus', true);
        $this->transaction('expenses', $theirs, 'expense_type_id', $food->id, '2026-03-07', 70, 'Belanja Sari');
        $this->transaction('incomes', $mine, 'income_type_id', $salary->id, '2026-03-08', 300, 'Gaji bulanan');
        $this->transaction('incomes', $theirs, 'income_type_id', $salary->id, '2026-03-09', 200, 'Gaji Sari');
        $this->transaction('incomes', $mine, 'income_type_id', $salary->id, '2026-03-10', 900, 'Dihapus', true);

        $dates = ['start_date' => '2026-03-01', 'end_date' => '2026-03-31'];
        $expenses = $this->get(route('reports.expenses', $dates));
        $expenses->assertOk()->assertSee('Laporan pengeluaran')->assertDontSee('Sudah dihapus');
        $this->assertEquals(210, $expenses->viewData('summary')->total);
        $this->assertSame(3, (int) $expenses->viewData('summary')->transaction_count);
        $this->assertSame(3, $expenses->viewData('history')->total());

        $filtered = $this->get(route('reports.expenses', $dates + [
            'owner' => $this->admin->id, 'expense_type' => $food->id, 'q' => 'sayur',
        ]));
        $filtered->assertOk()->assertSee('Belanja sayur')->assertDontSee('Belanja Sari');
        $this->assertEquals(100, $filtered->viewData('summary')->total);
        $this->assertSame(1, $filtered->viewData('history')->total());

        $incomes = $this->get(route('reports.incomes', $dates + ['owner' => $this->other->id]));
        $incomes->assertOk()->assertSee('Gaji Sari')->assertDontSee('Dihapus');
        $this->assertEquals(200, $incomes->viewData('summary')->total);
        $this->assertSame(1, $incomes->viewData('history')->total());
    }

    public function test_bank_mutation_uses_journal_for_opening_running_balance_pagination_and_csv(): void
    {
        $account = $this->account($this->admin, 'Bank Utama', 100);
        $salary = IncomeType::create(['name' => 'Gaji', 'description' => '-']);
        $food = ExpenseType::create(['name' => 'Makan', 'description' => '-']);
        $this->transaction('incomes', $account, 'income_type_id', $salary->id, '2026-01-10', 200, 'Gaji');
        for ($number = 1; $number <= 51; $number++) {
            $this->transaction('expenses', $account, 'expense_type_id', $food->id, '2026-02-02', 1, 'Belanja #'.$number);
        }
        CurrentAmount::sync($account->id);

        $filters = ['account_id' => $account->id, 'start_date' => '2026-02-01', 'end_date' => '2026-02-28'];
        $pageTwo = $this->get(route('reports.account-mutation', $filters + ['per_page' => 10, 'page' => 2]));
        $pageTwo->assertOk()->assertSee('Transaksi Keluar');
        $this->assertEquals(300, $pageTwo->viewData('summary')['opening']);
        $this->assertEquals(51, $pageTwo->viewData('summary')['credit']);
        $this->assertEquals(249, $pageTwo->viewData('summary')['closing']);
        $this->assertSame(51, $pageTwo->viewData('rows')->total());
        $this->assertEquals(289, $pageTwo->viewData('rows')->first()['running']);
        $this->assertDatabaseHas('bank_balance', [
            'opening_balance_id' => $account->id, 'year' => 2026, 'month' => 2, 'closing_amount' => 249,
        ]);

        $export = $this->get(route('reports.account-mutation.export', $filters));
        $export->assertOk();
        ob_start();
        $export->baseResponse->sendContent();
        $csv = ob_get_clean();
        $this->assertStringContainsString('Saldo awal periode', $csv);
        $this->assertStringContainsString('Saldo akhir', $csv);
        $this->assertStringContainsString('249,00', $csv);
    }

    public function test_bank_mutation_handles_no_accounts(): void
    {
        $this->get(route('reports.account-mutation'))->assertOk()->assertSee('Belum ada akun');
    }

    public function test_member_scope_and_all_member_grant_apply_to_dashboard_reports_mutation_and_export(): void
    {
        $mine = $this->account($this->other, 'Bank Sari', 100);
        $theirs = $this->account($this->admin, 'Bank Admin', 200);
        $salary = IncomeType::create(['name' => 'Gaji', 'description' => '-']);
        $food = ExpenseType::create(['name' => 'Makan', 'description' => '-']);
        $this->transaction('incomes', $mine, 'income_type_id', $salary->id, '2026-03-05', 20, 'Pemasukan Sari');
        $this->transaction('incomes', $theirs, 'income_type_id', $salary->id, '2026-03-05', 40, 'Pemasukan Admin');
        $this->transaction('expenses', $mine, 'expense_type_id', $food->id, '2026-03-06', 5, 'Pengeluaran Sari');
        $this->transaction('expenses', $theirs, 'expense_type_id', $food->id, '2026-03-06', 10, 'Pengeluaran Admin');
        CurrentAmount::sync($mine->id);
        CurrentAmount::sync($theirs->id);

        $groupId = DB::table('iam_groups')->insertGetId(['name' => 'Pembaca laporan', 'active' => true, 'administrator' => false]);
        DB::table('iam_members')->insert(['user_id' => $this->other->id, 'group_id' => $groupId]);
        foreach (['dashboard', 'reports.incomes', 'reports.expenses', 'reports.account-mutation'] as $menuRoute) {
            $menuId = DB::table('iam_menus')->where('route', $menuRoute)->value('id');
            $viewId = DB::table('iam_actions')->where(['menu_id' => $menuId, 'code' => 'view'])->value('id');
            DB::table('iam_grants')->insert(['group_id' => $groupId, 'action_id' => $viewId, 'effect' => 'allow']);
        }
        $mutationMenu = DB::table('iam_menus')->where('route', 'reports.account-mutation')->value('id');
        $exportId = DB::table('iam_actions')->where(['menu_id' => $mutationMenu, 'code' => 'export'])->value('id');
        DB::table('iam_grants')->insert(['group_id' => $groupId, 'action_id' => $exportId, 'effect' => 'allow']);

        $this->actingAs($this->other->refresh());
        $dates = ['start_date' => '2026-03-01', 'end_date' => '2026-03-31'];
        $this->get(route('reports.incomes', $dates + ['owner' => $this->admin->id]))
            ->assertOk()->assertSee('Pemasukan Sari')->assertDontSee('Pemasukan Admin');
        $this->get(route('reports.expenses', $dates + ['owner' => 'all']))
            ->assertOk()->assertSee('Pengeluaran Sari')->assertDontSee('Pengeluaran Admin');
        $this->get(route('reports.incomes', $dates + ['account' => $theirs->id]))->assertForbidden();
        $mutation = $this->get(route('reports.account-mutation', $dates + ['owner' => $this->admin->id]));
        $mutation->assertOk()->assertSee('Bank Sari')->assertDontSee('Pemasukan Admin');
        $this->assertEquals(100, $mutation->viewData('summary')['opening']);
        $this->assertEquals(115, $mutation->viewData('summary')['closing']);
        $this->get(route('reports.account-mutation', $dates + ['account_id' => $theirs->id]))->assertForbidden();
        $this->get(route('reports.account-mutation.export', $dates + ['account_id' => $theirs->id]))->assertForbidden();
        $ownCsvResponse = $this->get(route('reports.account-mutation.export', $dates + ['owner' => $this->admin->id]));
        $ownCsvResponse->assertOk();
        ob_start();
        $ownCsvResponse->baseResponse->sendContent();
        $ownCsv = ob_get_clean();
        $this->assertStringContainsString('Bank Sari', $ownCsv);
        $this->assertStringNotContainsString('Bank Admin', $ownCsv);
        $dashboardDates = ['mode' => 'custom', 'from' => '2026-03-01', 'to' => '2026-03-31'];
        $ownDashboard = $this->get(route('dashboard', $dashboardDates + ['uid' => 'all']));
        $ownDashboard->assertOk()->assertDontSee('Semua anggota</option>', false);
        $this->assertEquals(20, $ownDashboard->viewData('totalIncome'));
        $this->assertEquals(5, $ownDashboard->viewData('totalExpense'));
        $recent = $this->get(route('dashboard.recent-transactions', ['uid' => 'all']));
        $recent->assertOk()->assertSee('Pemasukan Sari')->assertDontSee('Pemasukan Admin');

        foreach (['dashboard', 'reports.incomes', 'reports.expenses', 'reports.account-mutation'] as $menuRoute) {
            $menuId = DB::table('iam_menus')->where('route', $menuRoute)->value('id');
            $allId = DB::table('iam_actions')->where(['menu_id' => $menuId, 'code' => 'view_all'])->value('id');
            DB::table('iam_grants')->insert(['group_id' => $groupId, 'action_id' => $allId, 'effect' => 'allow']);
        }
        $this->get(route('reports.incomes', $dates + ['owner' => $this->admin->id]))
            ->assertOk()->assertSee('Pemasukan Admin')->assertDontSee('Pemasukan Sari');
        $this->get(route('reports.expenses', $dates))
            ->assertOk()->assertSee('Pengeluaran Admin')->assertSee('Pengeluaran Sari');
        $allMutation = $this->get(route('reports.account-mutation', $dates));
        $allMutation->assertOk()->assertSee('Bank Admin')->assertSee('Bank Sari');
        $this->assertEquals(300, $allMutation->viewData('summary')['opening']);
        $this->assertEquals(345, $allMutation->viewData('summary')['closing']);
        $this->assertEquals(320, $allMutation->viewData('rows')->first()['running']);
        $this->get(route('dashboard.recent-transactions', ['uid' => 'all']))
            ->assertOk()->assertSee('Pemasukan Admin')->assertSee('Pemasukan Sari');
        $allDashboard = $this->get(route('dashboard', $dashboardDates + ['uid' => 'all']));
        $allDashboard->assertOk()->assertSee('Semua anggota</option>', false);
        $this->assertEquals(60, $allDashboard->viewData('totalIncome'));
        $this->assertEquals(15, $allDashboard->viewData('totalExpense'));
    }
}
