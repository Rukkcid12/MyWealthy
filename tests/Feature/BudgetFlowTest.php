<?php

namespace Tests\Feature;

use App\Models\ExpenseType;
use App\Models\User;
use App\Services\BudgetAutoGenerator;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Database\Seeders\IamSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BudgetFlowTest extends TestCase
{
    private User $admin;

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
        $this->admin = User::create(['name' => 'Admin', 'email' => 'budget-admin@example.test', 'password' => 'password']);
        $this->artisan('iam:admin', ['email' => $this->admin->email])->assertSuccessful();
        $this->actingAs($this->admin->refresh());
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function addExpense(int $typeId, string $date, int $amount, bool $deleted = false): void
    {
        DB::table('expenses')->insert([
            'user_id' => (string) $this->admin->id,
            'opening_balance_id' => '1', 'bank_id' => '1',
            'expense_type_id' => (string) $typeId,
            'transaction_date' => $date, 'amount' => $amount,
            'description' => 'Pengeluaran uji', 'deleted_at' => $deleted ? now() : null,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_saving_the_same_budget_updates_one_row_and_menu_is_in_master_data(): void
    {
        $type = ExpenseType::create(['name' => 'Belanja', 'description' => 'Pengeluaran rumah tangga']);
        $input = ['month' => 1, 'year' => 2027, 'anggaran' => [$type->id => '100.000']];
        $this->post(route('anggaran.store'), $input)->assertSessionHasNoErrors();
        $this->post(route('anggaran.store'), array_replace_recursive($input, ['anggaran' => [$type->id => '125.000']]))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, DB::table('budgets')->count());
        $this->assertDatabaseHas('budgets', [
            'user_id' => $this->admin->id, 'year' => 2027, 'month' => 1,
            'expense_type_id' => $type->id, 'amount' => 125000, 'deleted_at' => null,
        ]);
        $this->get(route('anggaran.index', ['month' => 1, 'year' => 2027]))
            ->assertOk()->assertSee('125.000');

        $html = $this->get(route('dashboard'))->assertOk()->getContent();
        preg_match('/<summary aria-label="Master Data".*?<\/summary>(.*?)<\/details>/s', $html, $master);
        $this->assertNotEmpty($master);
        $this->assertStringContainsString('href="'.route('anggaran.index').'"', $master[1]);
    }

    public function test_migration_keeps_the_latest_legacy_budget_before_adding_unique_index(): void
    {
        Schema::table('budgets', fn (Blueprint $table) => $table->dropUnique('budgets_owner_period_type_unique'));
        $base = [
            'user_id' => (string) $this->admin->id, 'year' => 2027, 'month' => 2,
            'expense_type_id' => '3', 'deleted_at' => null, 'created_at' => '2026-01-01 00:00:00',
        ];
        DB::table('budgets')->insert($base + ['amount' => 100000, 'updated_at' => '2026-01-01 00:00:00']);
        DB::table('budgets')->insert($base + ['amount' => 150000, 'updated_at' => '2026-02-01 00:00:00']);

        $migration = require database_path('migrations/2026_12_28_000001_make_budgets_unique.php');
        $migration->up();

        $this->assertSame(1, DB::table('budgets')->count());
        $this->assertDatabaseHas('budgets', ['amount' => 150000]);
        $this->assertNotEmpty(collect(Schema::getIndexes('budgets'))->firstWhere('name', 'budgets_owner_period_type_unique'));
    }

    public function test_automatic_budget_averages_twelve_complete_months_and_ignores_deleted_expenses(): void
    {
        $type = ExpenseType::create(['name' => 'Belanja', 'description' => '-']);
        $this->addExpense($type->id, '2025-12-31', 12000);
        $this->addExpense($type->id, '2026-01-01', 1200);
        $this->addExpense($type->id, '2026-12-31', 1200);
        $this->addExpense($type->id, '2026-12-15', 12000, true);
        $this->addExpense($type->id, '2027-01-01', 12000);

        $target = CarbonImmutable::parse('2027-01-01', 'Asia/Jakarta');
        $generator = app(BudgetAutoGenerator::class);
        $this->assertSame(1, $generator->generate($target));
        $this->assertDatabaseHas('budgets', [
            'user_id' => (string) $this->admin->id, 'year' => 2027, 'month' => 1,
            'expense_type_id' => (string) $type->id, 'amount' => 200, 'source' => 'auto',
        ]);
        $this->assertSame(0, $generator->generate($target));
        $this->assertSame(1, DB::table('budgets')->count());
    }

    public function test_manual_edit_stays_manual_while_unchanged_auto_budget_keeps_its_source(): void
    {
        $food = ExpenseType::create(['name' => 'Makanan', 'description' => '-']);
        $travel = ExpenseType::create(['name' => 'Transportasi', 'description' => '-']);
        $unused = ExpenseType::create(['name' => 'Belum dipakai', 'description' => '-']);
        $this->addExpense($food->id, '2026-06-01', 1200);
        $this->addExpense($travel->id, '2026-06-01', 2400);
        $target = CarbonImmutable::parse('2027-01-01', 'Asia/Jakarta');
        $generator = app(BudgetAutoGenerator::class);
        $generator->generate($target);

        $this->post(route('anggaran.store'), [
            'year' => 2027, 'month' => 1,
            'anggaran' => [$food->id => '500', $travel->id => '200', $unused->id => ''],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('budgets', ['expense_type_id' => $food->id, 'amount' => 500, 'source' => 'manual']);
        $this->assertDatabaseHas('budgets', ['expense_type_id' => $travel->id, 'amount' => 200, 'source' => 'auto']);
        $this->assertDatabaseMissing('budgets', ['expense_type_id' => $unused->id]);

        $this->addExpense($food->id, '2026-12-15', 1200);
        $this->addExpense($travel->id, '2026-12-15', 1200);
        $generator->generate($target, force: true);
        $this->assertDatabaseHas('budgets', ['expense_type_id' => $food->id, 'amount' => 500, 'source' => 'manual']);
        $this->assertDatabaseHas('budgets', ['expense_type_id' => $travel->id, 'amount' => 300, 'source' => 'auto']);
    }

    public function test_explicit_manual_value_even_when_equal_or_zero_is_not_overwritten(): void
    {
        Carbon::setTestNow(CarbonImmutable::parse('2027-01-02 10:00:00', 'Asia/Jakarta'));
        $type = ExpenseType::create(['name' => 'Makanan', 'description' => '-']);
        $this->addExpense($type->id, '2026-12-10', 1200);
        $target = CarbonImmutable::parse('2027-01-01', 'Asia/Jakarta');
        $generator = app(BudgetAutoGenerator::class);
        $generator->generate($target);

        $this->post(route('anggaran.store'), [
            'year' => 2027, 'month' => 1,
            'mode' => [$type->id => 'manual'], 'anggaran' => [$type->id => '100'],
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('budgets', ['expense_type_id' => $type->id, 'amount' => 100, 'source' => 'manual']);

        $this->addExpense($type->id, '2026-12-15', 1200);
        $generator->generate($target, force: true);
        $this->assertDatabaseHas('budgets', ['expense_type_id' => $type->id, 'amount' => 100, 'source' => 'manual']);

        $this->post(route('anggaran.store'), [
            'year' => 2027, 'month' => 1,
            'mode' => [$type->id => 'auto'], 'anggaran' => [$type->id => ''],
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('budgets', ['expense_type_id' => $type->id, 'amount' => 200, 'source' => 'auto']);

        $this->post(route('anggaran.store'), [
            'year' => 2027, 'month' => 1,
            'mode' => [$type->id => 'manual'], 'anggaran' => [$type->id => '0'],
        ])->assertSessionHasNoErrors();
        $generator->generate($target, force: true);
        $this->assertDatabaseHas('budgets', ['expense_type_id' => $type->id, 'amount' => 0, 'source' => 'manual']);

        $this->post(route('anggaran.store'), [
            'year' => 2027, 'month' => 1,
            'mode' => [$type->id => 'manual'], 'anggaran' => [$type->id => ''],
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('budgets', ['expense_type_id' => $type->id, 'amount' => 200, 'source' => 'auto']);
    }

    public function test_automatic_mode_leaves_no_budget_without_history_or_for_a_future_month(): void
    {
        Carbon::setTestNow(CarbonImmutable::parse('2027-01-02 10:00:00', 'Asia/Jakarta'));
        $type = ExpenseType::create(['name' => 'Belum dipakai', 'description' => '-']);

        foreach ([1, 2] as $month) {
            $this->post(route('anggaran.store'), [
                'year' => 2027, 'month' => $month,
                'mode' => [$type->id => 'manual'], 'anggaran' => [$type->id => '0'],
            ])->assertSessionHasNoErrors();
            $this->assertDatabaseHas('budgets', ['year' => 2027, 'month' => $month, 'expense_type_id' => $type->id, 'source' => 'manual']);

            $this->post(route('anggaran.store'), [
                'year' => 2027, 'month' => $month,
                'mode' => [$type->id => 'auto'], 'anggaran' => [$type->id => ''],
            ])->assertSessionHasNoErrors();
            $this->assertDatabaseMissing('budgets', ['year' => 2027, 'month' => $month, 'expense_type_id' => $type->id]);
        }
    }

    public function test_opening_dashboard_generates_current_month_even_without_scheduler(): void
    {
        Carbon::setTestNow(CarbonImmutable::parse('2027-01-02 10:00:00', 'Asia/Jakarta'));
        $type = ExpenseType::create(['name' => 'Makanan', 'description' => '-']);
        $this->addExpense($type->id, '2026-12-10', 1200);

        $this->get(route('dashboard'))->assertOk();

        $this->assertDatabaseHas('budgets', [
            'user_id' => (string) $this->admin->id, 'year' => 2027, 'month' => 1,
            'expense_type_id' => (string) $type->id, 'amount' => 100, 'source' => 'auto',
        ]);
        $this->assertDatabaseHas('budget_generation_runs', ['year' => 2027, 'month' => 1]);
    }
}
