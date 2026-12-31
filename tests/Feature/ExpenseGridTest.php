<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\IamSeeder;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;

class ExpenseGridTest extends TestCase
{
    private User $user;
    private int $accountId;
    private int $typeId;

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
        $this->user = User::create(['name' => 'Owner', 'email' => 'expense-grid@example.test', 'password' => 'password']);
        $this->artisan('iam:admin', ['email' => $this->user->email])->assertSuccessful();
        $this->user->refresh();
        $this->actingAs($this->user);

        $this->accountId = DB::table('opening_balances')->insertGetId([
            'name' => 'Bank Utama', 'category' => 'bank', 'opening_amount' => 100000,
            'current_amount' => 100000, 'effective_date' => '2026-01-01', 'notes' => '-',
            'user_id' => (string) $this->user->id, 'bank_id' => '1',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->typeId = DB::table('expense_types')->insertGetId([
            'name' => 'Belanja', 'description' => 'Kebutuhan rumah',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function addExpense(string $description, int $amount, ?int $userId = null): void
    {
        DB::table('expenses')->insert([
            'user_id' => (string) ($userId ?? $this->user->id),
            'opening_balance_id' => (string) $this->accountId,
            'expense_type_id' => (string) $this->typeId,
            'bank_id' => '1', 'transaction_date' => '2026-12-01',
            'amount' => $amount, 'description' => $description,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_default_pagination_shows_fifty_expenses_and_keeps_history_tab(): void
    {
        for ($index = 1; $index <= 51; $index++) $this->addExpense("Belanja {$index}", $index * 100);

        $response = $this->get('/pengeluaran/transaksi?tab=history');
        $response->assertOk()->assertSee('Riwayat pengeluaran')->assertSee('Filter kolom');
        $rows = $response->viewData('expenses');
        $this->assertSame(51, $rows->total());
        $this->assertSame(50, $rows->count());
        $this->assertSame(50, $rows->perPage());
        $this->assertStringContainsString('tab=history', $rows->url(2));

        $secondPage = $this->get('/pengeluaran/transaksi?tab=history&page=2')->viewData('expenses');
        $this->assertSame(1, $secondPage->count());
        $this->assertSame(2, $secondPage->currentPage());
    }

    public function test_expense_search_grid_rules_and_types_page_share_the_grid(): void
    {
        $this->addExpense('Belanja harian', 100);
        $this->addExpense('Tagihan internet', 500);
        $this->addExpense('Belanja mingguan', 300);
        $other = User::create(['name' => 'Other', 'email' => 'other-expense@example.test', 'password' => 'password']);
        $this->addExpense('Belanja orang lain', 900, $other->id);

        $rules = json_encode(['mode' => 'all', 'filters' => [
            ['field' => 'description', 'operator' => 'contains', 'value' => 'Belanja'],
            ['field' => 'amount', 'operator' => 'gt', 'value' => '100'],
        ]]);
        $response = $this->get('/pengeluaran/transaksi?'.http_build_query(['tab' => 'history', 'grid_filters' => $rules]));
        $response->assertOk();
        $this->assertSame(1, $response->viewData('expenses')->total());
        $this->assertSame('Belanja mingguan', $response->viewData('expenses')->first()->description);

        $this->get('/pengeluaran/jenis?q=Belanja')->assertOk()->assertSee('Daftar jenis')->assertSee('Filter kolom');
    }

    public function test_entry_form_saves_expense_and_opens_history(): void
    {
        $this->get('/pengeluaran/transaksi')->assertOk()->assertSee('Pengeluaran baru');
        $this->post('/pengeluaran/transaksi', [
            'opening_balance_id' => $this->accountId,
            'expense_type_id' => $this->typeId,
            'transaction_date' => '2026-12-21',
            'formatted_amount' => '1.250,50',
            'description' => 'Belanja bulanan',
        ])->assertRedirect(route('pengeluaran.transaksi.index', ['tab' => 'history']));

        $this->assertDatabaseHas('expenses', [
            'user_id' => (string) $this->user->id,
            'description' => 'Belanja bulanan',
            'amount' => 1250.50,
        ]);
    }

    public function test_editing_expense_account_updates_its_bank_reference(): void
    {
        $this->addExpense('Belanja awal', 100);
        $expenseId = DB::table('expenses')->value('id');
        $newAccountId = DB::table('opening_balances')->insertGetId([
            'name' => 'Bank Kedua', 'category' => 'bank', 'opening_amount' => 100000,
            'current_amount' => 100000, 'effective_date' => '2026-01-01', 'notes' => '-',
            'user_id' => (string) $this->user->id, 'bank_id' => '2',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->put('/pengeluaran/transaksi/'.$expenseId, [
            'opening_balance_id' => $newAccountId,
            'expense_type_id' => $this->typeId,
            'transaction_date' => '2026-12-21',
            'formatted_amount' => '250,00',
            'description' => 'Belanja pindah akun',
        ])->assertRedirect();

        $this->assertDatabaseHas('expenses', [
            'id' => $expenseId,
            'opening_balance_id' => (string) $newAccountId,
            'bank_id' => '2',
            'amount' => 250.00,
        ]);
    }

    public function test_invalid_expense_amount_is_rejected_without_changing_transaction_or_journal(): void
    {
        $fields = [
            'opening_balance_id' => $this->accountId,
            'expense_type_id' => $this->typeId,
            'transaction_date' => '2026-12-21',
            'description' => 'Belanja',
        ];
        $this->post('/pengeluaran/transaksi', $fields + ['formatted_amount' => '1.250,50'])
            ->assertRedirect();
        $expenseId = DB::table('expenses')->value('id');

        foreach (['1abc', '1,2,3', '1.000,123', '0', '99999999999999'] as $invalid) {
            $this->post('/pengeluaran/transaksi', $fields + ['formatted_amount' => $invalid])
                ->assertSessionHasErrors('formatted_amount');
            $this->put('/pengeluaran/transaksi/'.$expenseId, $fields + ['formatted_amount' => $invalid])
                ->assertSessionHasErrors('formatted_amount');
        }

        $this->assertDatabaseCount('expenses', 1);
        $this->assertDatabaseHas('expenses', ['id' => $expenseId, 'amount' => 1250.50]);
        $this->assertDatabaseHas('bank_tran', [
            'source_table' => 'expenses', 'source_id' => $expenseId,
            'transaction_type' => 'TK', 'nominal' => -1250.50,
        ]);
        $this->assertEqualsWithDelta(98749.50, (float) DB::table('opening_balances')->where('id', $this->accountId)->value('current_amount'), 0.01);
    }
}
