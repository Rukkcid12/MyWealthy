<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\IamSeeder;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;

class FundTransferGridTest extends TestCase
{
    private User $user;
    private int $sourceId;
    private int $destinationId;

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
        $this->user = User::create(['name' => 'Owner', 'email' => 'transfer-grid@example.test', 'password' => 'password']);
        $this->artisan('iam:admin', ['email' => $this->user->email])->assertSuccessful();
        $this->user->refresh();
        $this->actingAs($this->user);

        $this->sourceId = $this->account('Bank Utama', '1');
        $this->destinationId = $this->account('Tabungan', '2');
    }

    private function account(string $name, string $bankId, ?User $owner = null): int
    {
        return DB::table('opening_balances')->insertGetId([
            'name' => $name, 'category' => 'bank', 'opening_amount' => 100000,
            'current_amount' => 100000, 'effective_date' => '2026-01-01', 'notes' => '-',
            'user_id' => (string) ($owner?->id ?? $this->user->id), 'bank_id' => $bankId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function transfer(string $description, int $amount): void
    {
        DB::table('fund_transfers')->insert([
            'user_id' => (string) $this->user->id,
            'from_opening_balance_id' => (string) $this->sourceId,
            'to_opening_balance_id' => (string) $this->destinationId,
            'amount' => $amount, 'transaction_date' => '2026-12-01',
            'description' => $description, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_history_uses_fifty_rows_and_preserves_filters_on_next_page(): void
    {
        $this->get('/pindah-dana')->assertRedirect(route('pindah-dana.create', ['tab' => 'history']));
        $this->get('/pindah-dana/history')->assertRedirect(route('pindah-dana.create', ['tab' => 'history']));
        for ($index = 1; $index <= 51; $index++) $this->transfer("Tabungan {$index}", $index * 100);

        $response = $this->get('/pindah-dana/create?tab=history&from_account='.$this->sourceId);
        $response->assertOk()->assertSee('Riwayat pindah dana')->assertSee('Filter kolom');
        $rows = $response->viewData('history');
        $this->assertSame(51, $rows->total());
        $this->assertSame(50, $rows->count());
        $this->assertSame(50, $rows->perPage());
        $this->assertStringContainsString('tab=history', $rows->url(2));
        $this->assertStringContainsString('from_account='.$this->sourceId, $rows->url(2));
        $this->assertSame(1, $this->get('/pindah-dana/create?tab=history&page=2')->viewData('history')->count());
    }

    public function test_search_and_column_filter_apply_to_transfer_history(): void
    {
        $this->transfer('Pindah tabungan', 100);
        $this->transfer('Dana darurat', 500);

        $this->assertSame(1, $this->get('/pindah-dana/create?tab=history&q=darurat')->viewData('history')->total());
        $rules = json_encode(['mode' => 'all', 'filters' => [
            ['field' => 'amount', 'operator' => 'gt', 'value' => '200'],
            ['field' => 'to_account', 'operator' => 'contains', 'value' => 'Tabungan'],
        ]]);
        $response = $this->get('/pindah-dana/create?'.http_build_query(['tab' => 'history', 'grid_filters' => $rules]));
        $response->assertOk();
        $this->assertSame(1, $response->viewData('history')->total());
        $this->assertSame('Dana darurat', $response->viewData('history')->first()->description);
    }

    public function test_create_then_edit_transfer_recalculates_old_and_new_accounts(): void
    {
        $thirdId = $this->account('Bank Kedua', '3');
        $this->get('/pindah-dana/create')->assertOk()->assertSee('Pindah dana baru');
        $this->post('/pindah-dana', [
            'from_opening_balance_id' => $this->sourceId,
            'to_opening_balance_id' => $this->destinationId,
            'amount_raw' => '1250.50',
            'transaction_date' => '2026-12-21',
            'description' => 'Tabungan bulanan',
        ])->assertRedirect(route('pindah-dana.create', ['tab' => 'history']));

        $id = DB::table('fund_transfers')->value('id');
        $this->assertEqualsWithDelta(98749.50, (float) DB::table('opening_balances')->where('id', $this->sourceId)->value('current_amount'), 0.01);
        $this->assertEqualsWithDelta(101250.50, (float) DB::table('opening_balances')->where('id', $this->destinationId)->value('current_amount'), 0.01);

        $this->put('/pindah-dana/'.$id, [
            'from_opening_balance_id' => $thirdId,
            'to_opening_balance_id' => $this->destinationId,
            'amount_raw' => '500',
            'transaction_date' => '2026-12-22',
            'description' => 'Pindah sumber',
        ])->assertRedirect(route('pindah-dana.create', ['tab' => 'history']));

        $this->assertEqualsWithDelta(100000, (float) DB::table('opening_balances')->where('id', $this->sourceId)->value('current_amount'), 0.01);
        $this->assertEqualsWithDelta(99500, (float) DB::table('opening_balances')->where('id', $thirdId)->value('current_amount'), 0.01);
        $this->assertEqualsWithDelta(100500, (float) DB::table('opening_balances')->where('id', $this->destinationId)->value('current_amount'), 0.01);
    }

    public function test_cross_owner_transfer_posts_two_tf_legs_and_rejects_foreign_source(): void
    {
        $wife = User::create(['name' => 'Istri', 'email' => 'transfer-wife@example.test', 'password' => 'password']);
        $wifeAccountId = $this->account('Rekening Istri', '3', $wife);

        $form = $this->get('/pindah-dana/create')->assertOk();
        $this->assertNotContains($wifeAccountId, $form->viewData('sourceAccounts')->pluck('id')->all());
        $this->assertContains($wifeAccountId, $form->viewData('destinationAccounts')->pluck('id')->all());
        $form->assertSee('[Istri] Rekening Istri');

        $this->post('/pindah-dana', [
            'from_opening_balance_id' => $this->sourceId,
            'to_opening_balance_id' => $wifeAccountId,
            'amount_raw' => '1250.50',
            'transaction_date' => '2026-12-21',
            'description' => 'Untuk istri',
        ])->assertRedirect(route('pindah-dana.create', ['tab' => 'history']));

        $transferId = DB::table('fund_transfers')->value('id');
        $this->assertDatabaseHas('bank_tran', [
            'opening_balance_id' => $this->sourceId, 'source_table' => 'fund_transfers',
            'source_id' => $transferId, 'leg' => 'out', 'transaction_type' => 'TF', 'nominal' => -1250.50,
        ]);
        $this->assertDatabaseHas('bank_tran', [
            'opening_balance_id' => $wifeAccountId, 'source_table' => 'fund_transfers',
            'source_id' => $transferId, 'leg' => 'in', 'transaction_type' => 'TF', 'nominal' => 1250.50,
        ]);
        $this->assertEqualsWithDelta(98749.50, (float) DB::table('opening_balances')->where('id', $this->sourceId)->value('current_amount'), 0.01);
        $this->assertEqualsWithDelta(101250.50, (float) DB::table('opening_balances')->where('id', $wifeAccountId)->value('current_amount'), 0.01);

        $this->post('/pindah-dana', [
            'from_opening_balance_id' => $wifeAccountId,
            'to_opening_balance_id' => $this->sourceId,
            'amount_raw' => '100', 'transaction_date' => '2026-12-22',
        ])->assertSessionHasErrors('from_opening_balance_id');
        $this->put('/pindah-dana/'.$transferId, [
            'from_opening_balance_id' => $wifeAccountId,
            'to_opening_balance_id' => $this->sourceId,
            'amount_raw' => '100', 'transaction_date' => '2026-12-22',
        ])->assertSessionHasErrors('from_opening_balance_id');
        $this->assertDatabaseCount('fund_transfers', 1);
    }

    public function test_recipient_can_send_from_own_account_but_cannot_edit_another_users_transfer(): void
    {
        $wife = User::create(['name' => 'Istri', 'email' => 'transfer-recipient@example.test', 'password' => 'password']);
        $wifeAccountId = $this->account('Rekening Istri', '3', $wife);
        $menuId = DB::table('iam_menus')->where('route', 'pindah-dana.create')->value('id');
        $groupId = DB::table('iam_groups')->insertGetId(['name' => 'Pindah Dana Keluarga', 'active' => true]);
        DB::table('iam_members')->insert(['user_id' => $wife->id, 'group_id' => $groupId]);
        foreach (DB::table('iam_actions')->where('menu_id', $menuId)->pluck('id') as $actionId) {
            DB::table('iam_grants')->insert(['group_id' => $groupId, 'action_id' => $actionId, 'effect' => 'allow']);
        }

        $this->post('/pindah-dana', [
            'from_opening_balance_id' => $this->sourceId,
            'to_opening_balance_id' => $wifeAccountId,
            'amount_raw' => '200', 'transaction_date' => '2026-12-21',
        ])->assertRedirect();
        $husbandTransferId = DB::table('fund_transfers')->value('id');

        $this->actingAs($wife->refresh());
        $this->get('/pindah-dana/create?tab=history')->assertOk()
            ->assertDontSee('data-update-url="'.route('pindah-dana.update', $husbandTransferId).'"', false)
            ->assertDontSee('data-delete-url="'.route('pindah-dana.destroy', $husbandTransferId).'"', false);
        $this->put('/pindah-dana/'.$husbandTransferId, [
            'from_opening_balance_id' => $wifeAccountId,
            'to_opening_balance_id' => $this->sourceId,
            'amount_raw' => '200', 'transaction_date' => '2026-12-22',
        ])->assertNotFound();
        $this->delete('/pindah-dana/'.$husbandTransferId)->assertNotFound();

        $this->post('/pindah-dana', [
            'from_opening_balance_id' => $wifeAccountId,
            'to_opening_balance_id' => $this->sourceId,
            'amount_raw' => '50', 'transaction_date' => '2026-12-23',
        ])->assertRedirect();
        $wifeTransferId = DB::table('fund_transfers')->max('id');
        $this->assertDatabaseHas('bank_tran', [
            'opening_balance_id' => $wifeAccountId, 'source_id' => $wifeTransferId,
            'transaction_type' => 'TF', 'nominal' => -50,
        ]);
        $this->put('/pindah-dana/'.$wifeTransferId, [
            'from_opening_balance_id' => $wifeAccountId,
            'to_opening_balance_id' => $this->sourceId,
            'amount_raw' => '75', 'transaction_date' => '2026-12-24',
        ])->assertRedirect();
        $this->assertDatabaseHas('fund_transfers', ['id' => $wifeTransferId, 'amount' => 75]);

        $this->delete('/pindah-dana/'.$wifeTransferId)->assertRedirect();
        $this->assertDatabaseMissing('fund_transfers', ['id' => $wifeTransferId]);
        $this->assertDatabaseMissing('bank_tran', ['source_table' => 'fund_transfers', 'source_id' => $wifeTransferId]);
        $this->assertDatabaseHas('fund_transfers', ['id' => $husbandTransferId, 'amount' => 200]);
        $this->assertEqualsWithDelta(99800, (float) DB::table('opening_balances')->where('id', $this->sourceId)->value('current_amount'), 0.01);
        $this->assertEqualsWithDelta(100200, (float) DB::table('opening_balances')->where('id', $wifeAccountId)->value('current_amount'), 0.01);
    }
}
