<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\IamSeeder;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;

class IncomeGridTest extends TestCase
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
        $this->user = User::create(['name' => 'Owner', 'email' => 'income-grid@example.test', 'password' => 'password']);
        $this->artisan('iam:admin', ['email' => $this->user->email])->assertSuccessful();
        $this->user->refresh();
        $this->actingAs($this->user);

        $this->accountId = DB::table('opening_balances')->insertGetId([
            'name' => 'Bank Utama', 'category' => 'bank', 'opening_amount' => 0,
            'current_amount' => 0, 'effective_date' => '2026-01-01', 'notes' => '-',
            'user_id' => (string) $this->user->id, 'bank_id' => '1',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->typeId = DB::table('income_types')->insertGetId([
            'name' => 'Gaji', 'description' => 'Penghasilan kerja',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function addIncome(string $description, int $amount, string $date = '2026-12-01', ?int $userId = null): void
    {
        DB::table('incomes')->insert([
            'user_id' => (string) ($userId ?? $this->user->id),
            'opening_balance_id' => (string) $this->accountId,
            'income_type_id' => (string) $this->typeId,
            'bank_id' => '1', 'transaction_date' => $date,
            'amount' => $amount, 'description' => $description,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_history_tab_is_paginated_and_filters_are_preserved(): void
    {
        for ($index = 1; $index <= 23; $index++) $this->addIncome("Pemasukan {$index}", $index * 100);

        $response = $this->get('/pemasukan/transaksi?tab=history&per_page=10&page=2');
        $response->assertOk()->assertSee('Riwayat pemasukan')->assertSee('Filter kolom');
        $rows = $response->viewData('incomes');
        $this->assertSame(23, $rows->total());
        $this->assertSame(10, $rows->count());
        $this->assertSame(2, $rows->currentPage());
        $this->assertStringContainsString('tab=history', $rows->url(3));
        $this->assertStringContainsString('per_page=10', $rows->url(3));
    }

    public function test_search_and_agile_style_column_rules_filter_on_the_server(): void
    {
        $this->addIncome('Gaji tetap', 100);
        $this->addIncome('Bonus tahunan', 500);
        $this->addIncome('Hadiah keluarga', 50);
        $other = User::create(['name' => 'Other', 'email' => 'other-income@example.test', 'password' => 'password']);
        $this->addIncome('Bonus milik orang lain', 800, userId: $other->id);

        $all = json_encode(['mode' => 'all', 'filters' => [
            ['field' => 'amount', 'operator' => 'gt', 'value' => '100'],
            ['field' => 'description', 'operator' => 'contains', 'value' => 'Bonus'],
        ]]);
        $response = $this->get('/pemasukan/transaksi?'.http_build_query(['tab' => 'history', 'grid_filters' => $all]));
        $response->assertOk();
        $this->assertSame(1, $response->viewData('incomes')->total());
        $this->assertSame('Bonus tahunan', $response->viewData('incomes')->first()->description);

        $any = json_encode(['mode' => 'any', 'filters' => [
            ['field' => 'description', 'operator' => 'contains', 'value' => 'Bonus'],
            ['field' => 'description', 'operator' => 'contains', 'value' => 'Hadiah'],
        ]]);
        $response = $this->get('/pemasukan/transaksi?'.http_build_query(['tab' => 'history', 'grid_filters' => $any]));
        $this->assertSame(2, $response->viewData('incomes')->total());

        $response = $this->get('/pemasukan/transaksi?'.http_build_query(['tab' => 'history', 'q' => 'Bank Utama']));
        $this->assertSame(3, $response->viewData('incomes')->total());

        $this->get('/pemasukan/jenis?q=Gaji')->assertOk()->assertSee('Daftar jenis')->assertSee('Grid filter');
    }

    public function test_entry_form_saves_income_and_opens_the_history_tab(): void
    {
        $this->get('/pemasukan/transaksi')->assertOk()->assertSee('Pemasukan baru');

        $this->post('/pemasukan/transaksi', [
            'opening_balance_id' => $this->accountId,
            'income_type_id' => $this->typeId,
            'transaction_date' => '2026-12-21',
            'formatted_amount' => '1.250,50',
            'description' => 'Bonus tahunan',
        ])->assertRedirect(route('pemasukan.transaksi.index', ['tab' => 'history']));

        $this->assertDatabaseHas('incomes', [
            'user_id' => (string) $this->user->id,
            'description' => 'Bonus tahunan',
            'amount' => 1250.50,
        ]);
    }

    public function test_invalid_income_amount_is_rejected_without_changing_transaction_or_journal(): void
    {
        $fields = [
            'opening_balance_id' => $this->accountId,
            'income_type_id' => $this->typeId,
            'transaction_date' => '2026-12-21',
            'description' => 'Bonus',
        ];
        $this->post('/pemasukan/transaksi', $fields + ['formatted_amount' => '1.250,50'])
            ->assertRedirect();
        $incomeId = DB::table('incomes')->value('id');

        foreach (['1abc', '1,2,3', '1.000,123', '0', '99999999999999'] as $invalid) {
            $this->post('/pemasukan/transaksi', $fields + ['formatted_amount' => $invalid])
                ->assertSessionHasErrors('formatted_amount');
            $this->put('/pemasukan/transaksi/'.$incomeId, $fields + ['formatted_amount' => $invalid])
                ->assertSessionHasErrors('formatted_amount');
        }

        $this->assertDatabaseCount('incomes', 1);
        $this->assertDatabaseHas('incomes', ['id' => $incomeId, 'amount' => 1250.50]);
        $this->assertDatabaseHas('bank_tran', [
            'source_table' => 'incomes', 'source_id' => $incomeId,
            'transaction_type' => 'TM', 'nominal' => 1250.50,
        ]);
        $this->assertEqualsWithDelta(1250.50, (float) DB::table('opening_balances')->where('id', $this->accountId)->value('current_amount'), 0.01);
    }

    public function test_default_pagination_shows_fifty_incomes(): void
    {
        for ($index = 1; $index <= 51; $index++) $this->addIncome("Pemasukan {$index}", $index * 100);

        $response = $this->get('/pemasukan/transaksi?tab=history');
        $response->assertOk();
        $this->assertSame(50, $response->viewData('incomes')->count());
        $this->assertSame(50, $response->viewData('incomes')->perPage());
        $this->assertSame(1, $this->get('/pemasukan/transaksi?tab=history&page=2')->viewData('incomes')->count());
    }
}
