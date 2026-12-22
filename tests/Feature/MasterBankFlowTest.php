<?php

namespace Tests\Feature;

use App\Models\CashBank;
use App\Models\User;
use App\Support\CurrentAmount;
use App\Services\MenuAccess;
use Database\Seeders\IamSeeder;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;

class MasterBankFlowTest extends TestCase
{
    private User $admin;
    private User $owner;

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

        $this->admin = User::create(['name' => 'Admin', 'email' => 'master-admin@example.test', 'password' => 'password']);
        $this->artisan('iam:admin', ['email' => $this->admin->email])->assertSuccessful();
        $this->admin->refresh();
        $this->owner = User::create(['name' => 'Sari', 'email' => 'sari@example.test', 'password' => 'password']);
        $this->actingAs($this->admin);
    }

    public function test_new_user_flows_to_bank_master_with_owner_selected(): void
    {
        $navigation = (new MenuAccess($this->admin))->navigation([
            'Pengelolaan' => [['database', 'Data Master', ['User Account' => 'users.index', 'Master Bank' => 'cashbank.index']]],
        ]);
        $this->assertSame(['users.index', 'cashbank.index'], array_keys($navigation['Pengelolaan']->first()[2]));

        $response = $this->post('/users', [
            'name' => 'Budi', 'email' => 'budi@example.test',
            'password' => 'testing123', 'password_confirmation' => 'testing123', 'active' => 1,
        ]);
        $user = User::where('email', 'budi@example.test')->sole();
        $response->assertRedirect(route('cashbank.index', ['user_id' => $user->id]));
        $this->get('/cashbank?user_id='.$user->id)->assertOk()
            ->assertSee('Master Bank')->assertSee('value="'.$user->id.'" selected', false);
    }

    public function test_bank_requires_existing_owner_and_displays_owner_in_grid(): void
    {
        $this->post('/cashbank', ['bank_name' => 'Bank Uji', 'bank_id' => '123', 'user_id' => 999999, 'category' => 'Bank'])
            ->assertSessionHasErrors('user_id');
        $this->assertDatabaseMissing('cashbank', ['bank_name' => 'Bank Uji']);

        $response = $this->post('/cashbank', ['bank_name' => 'Bank Uji', 'user_id' => $this->owner->id, 'category' => 'Bank']);
        $bank = CashBank::where('bank_name', 'Bank Uji')->sole();
        $response->assertRedirect(route('saldo.awal.index', ['bank_id' => $bank->id]));
        $this->assertDatabaseHas('cashbank', ['bank_name' => 'Bank Uji', 'bank_id' => '', 'user_id' => (string) $this->owner->id]);
        $this->get('/cashbank?owner='.$this->owner->id)->assertOk()->assertSee('Sari')->assertSee('Filter kolom');
    }

    public function test_owner_can_change_before_opening_balance_but_is_locked_afterwards(): void
    {
        $bank = CashBank::create(['bank_name' => 'Bank Uji', 'bank_id' => '', 'user_id' => (string) $this->owner->id, 'category' => 'Bank']);
        $this->put('/cashbank/'.$bank->id, [
            'bank_name' => 'Bank Uji', 'bank_id' => '', 'user_id' => $this->admin->id, 'category' => 'Bank',
        ])->assertSessionHasNoErrors();
        $this->assertSame((string) $this->admin->id, (string) $bank->fresh()->user_id);

        DB::table('opening_balances')->insert([
            'name' => 'Bank Uji', 'category' => 'Bank', 'opening_amount' => 1000,
            'current_amount' => 1000, 'effective_date' => '2026-01-01', 'notes' => '-',
            'user_id' => (string) $this->admin->id, 'bank_id' => (string) $bank->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->put('/cashbank/'.$bank->id, [
            'bank_name' => 'Bank Uji', 'bank_id' => '', 'user_id' => $this->owner->id, 'category' => 'Bank',
        ])->assertSessionHasErrors('user_id');
        $this->assertSame((string) $this->admin->id, (string) $bank->fresh()->user_id);

        $this->put('/cashbank/'.$bank->id, [
            'bank_name' => 'Bank Baru', 'bank_id' => '789', 'user_id' => $this->admin->id, 'category' => 'Bank',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('opening_balances', ['bank_id' => (string) $bank->id, 'name' => 'Bank Baru']);
        $this->assertDatabaseHas('bank_tran', ['bank_id' => $bank->id, 'bank_name' => 'Bank Baru', 'account_number' => '789']);
        $this->assertDatabaseHas('bank_balance', ['bank_id' => $bank->id, 'bank_name' => 'Bank Baru', 'account_number' => '789']);
        $this->delete('/cashbank/'.$bank->id)->assertSessionHasErrors();
        $this->assertDatabaseHas('cashbank', ['id' => $bank->id]);
    }

    public function test_opening_balance_requires_an_amount_and_accepts_zero(): void
    {
        $bank = CashBank::create(['bank_name' => 'Bank Nol', 'bank_id' => '', 'user_id' => (string) $this->owner->id, 'category' => 'Bank']);
        $this->get(route('saldo.awal.index', ['bank_id' => $bank->id]))->assertOk()->assertSee('0 jika akun belum memiliki saldo');

        $input = ['bank_id' => $bank->id, 'effective_date' => '2026-01-01', 'notes' => 'Mulai dari nol'];
        $this->post(route('saldo.awal.store'), $input)->assertSessionHasErrors('opening_amount');
        $this->post(route('saldo.awal.store'), $input + ['opening_amount' => -1])->assertSessionHasErrors('opening_amount');
        $this->post(route('saldo.awal.store'), $input + ['opening_amount' => 0])->assertSessionHasNoErrors();

        $accountId = DB::table('opening_balances')->where('bank_id', (string) $bank->id)->value('id');
        $this->assertNotNull($accountId);
        $this->assertDatabaseHas('opening_balances', ['id' => $accountId, 'user_id' => (string) $this->owner->id, 'opening_amount' => 0, 'current_amount' => 0]);
        $this->assertDatabaseHas('bank_tran', ['opening_balance_id' => $accountId, 'transaction_type' => 'SA', 'nominal' => 0]);
        $this->assertDatabaseHas('bank_balance', ['opening_balance_id' => $accountId, 'year' => 2026, 'month' => 1, 'opening_amount' => 0, 'closing_amount' => 0]);
    }

    public function test_account_mutation_report_reads_the_bank_journal(): void
    {
        $bank = CashBank::create(['bank_name' => 'Bank Admin', 'bank_id' => '123', 'user_id' => (string) $this->admin->id, 'category' => 'Bank']);
        $this->post(route('saldo.awal.store'), [
            'bank_id' => $bank->id, 'opening_amount' => 0, 'effective_date' => '2026-01-01',
        ])->assertSessionHasNoErrors();
        $accountId = DB::table('opening_balances')->where('bank_id', (string) $bank->id)->value('id');
        DB::table('incomes')->insert([
            'user_id' => (string) $this->admin->id, 'opening_balance_id' => (string) $accountId,
            'bank_id' => (string) $bank->id, 'income_type_id' => '1', 'transaction_date' => '2026-02-02',
            'amount' => 125, 'description' => 'Setoran', 'created_at' => now(), 'updated_at' => now(),
        ]);
        CurrentAmount::sync((int) $accountId);

        $response = $this->get(route('reports.account-mutation', [
            'account_id' => $accountId, 'start_date' => '2026-02-01', 'end_date' => '2026-02-28',
        ]));
        $response->assertOk()->assertSee('Transaksi Masuk');
        $this->assertEquals(0, $response->viewData('summary')['opening']);
        $this->assertEquals(125, $response->viewData('summary')['closing']);
    }
}
