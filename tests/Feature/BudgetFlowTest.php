<?php

namespace Tests\Feature;

use App\Models\ExpenseType;
use App\Models\User;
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
}
