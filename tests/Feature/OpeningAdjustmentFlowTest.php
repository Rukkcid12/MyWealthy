<?php

namespace Tests\Feature;

use App\Models\CashBank;
use App\Models\OpeningBalance;
use App\Models\User;
use Database\Seeders\IamSeeder;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;

class OpeningAdjustmentFlowTest extends TestCase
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

        $this->admin = User::create(['name' => 'Admin', 'email' => 'saldo-admin@example.test', 'password' => 'password']);
        $this->artisan('iam:admin', ['email' => $this->admin->email])->assertSuccessful();
        $this->admin->refresh();
        $this->actingAs($this->admin);
    }

    private function bank(User $owner, string $name): CashBank
    {
        return CashBank::create(['bank_name' => $name, 'bank_id' => '001234', 'user_id' => (string) $owner->id, 'category' => 'Bank']);
    }

    public function test_saldo_links_appear_in_transactions_and_not_in_master_data(): void
    {
        $html = $this->get(route('dashboard'))->assertOk()->getContent();
        preg_match('/<p>Transaksi<\/p>(.*?)<p>Pengelolaan<\/p>/s', $html, $transactionSection);
        $this->assertNotEmpty($transactionSection);
        $this->assertStringContainsString('href="'.route('saldo.awal.index').'"', $transactionSection[1]);
        $this->assertStringContainsString('href="'.route('saldo.penyesuaian.index').'"', $transactionSection[1]);

        preg_match('/<summary aria-label="Master Data".*?<\/summary>(.*?)<\/details>/s', $html, $masterFolder);
        $this->assertNotEmpty($masterFolder);
        $this->assertStringContainsString('href="'.route('cashbank.index').'"', $masterFolder[1]);
        $this->assertStringNotContainsString('href="'.route('saldo.awal.index').'"', $masterFolder[1]);
        $this->assertStringNotContainsString('href="'.route('saldo.penyesuaian.index').'"', $masterFolder[1]);
    }

    public function test_sa_pt_pk_update_journal_monthly_balance_and_history_grid(): void
    {
        $bank = $this->bank($this->admin, 'Bank Utama');
        $this->post(route('saldo.awal.store'), [
            'bank_id' => $bank->id, 'opening_amount' => 0,
            'effective_date' => '2026-01-01', 'notes' => 'Mulai dari nol',
        ])->assertRedirect(route('saldo.awal.index', ['tab' => 'history']));
        $account = OpeningBalance::where('bank_id', $bank->id)->sole();
        $this->assertDatabaseHas('bank_tran', ['opening_balance_id' => $account->id, 'transaction_type' => 'SA', 'nominal' => 0]);

        $input = ['opening_balance_id' => $account->id, 'amount' => '120.50', 'reason' => 'Koreksi awal'];
        $this->post(route('saldo.penyesuaian.store'), $input + ['adjustment_date' => '2026-01-10', 'direction' => 'plus'])
            ->assertRedirect(route('saldo.penyesuaian.index', ['tab' => 'history']));
        $this->post(route('saldo.penyesuaian.store'), [
            'opening_balance_id' => $account->id, 'amount' => '20.25', 'reason' => 'Koreksi akhir',
            'adjustment_date' => '2026-02-01', 'direction' => 'minus',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('bank_tran', ['opening_balance_id' => $account->id, 'transaction_type' => 'PT', 'nominal' => 120.5]);
        $this->assertDatabaseHas('bank_tran', ['opening_balance_id' => $account->id, 'transaction_type' => 'PK', 'nominal' => -20.25]);
        $this->assertDatabaseHas('bank_balance', ['opening_balance_id' => $account->id, 'year' => 2026, 'month' => 1, 'incoming_amount' => 120.5, 'closing_amount' => 120.5]);
        $this->assertDatabaseHas('bank_balance', ['opening_balance_id' => $account->id, 'year' => 2026, 'month' => 2, 'opening_amount' => 120.5, 'outgoing_amount' => 20.25, 'closing_amount' => 100.25]);
        $this->assertEquals(100.25, $account->fresh()->current_amount);

        $this->get(route('saldo.awal.index', ['tab' => 'history']))->assertOk()->assertSee('SA')->assertSee('Filter kolom')->assertSee('50');
        $this->get(route('saldo.penyesuaian.index', ['tab' => 'history', 'type' => 'PK']))->assertOk()
            ->assertSee('Koreksi akhir')->assertDontSee('Koreksi awal')->assertSee('Filter kolom');

        $this->post(route('saldo.penyesuaian.store'), array_replace($input, ['adjustment_date' => '2026-03-01', 'direction' => 'plus', 'amount' => '0']))
            ->assertSessionHasErrors('amount');
        $this->post(route('saldo.penyesuaian.store'), array_replace($input, ['adjustment_date' => '2026-03-01', 'direction' => 'plus', 'reason' => '']))
            ->assertSessionHasErrors('reason');
    }

    public function test_member_cannot_adjust_another_owners_account(): void
    {
        $member = User::create(['name' => 'Member', 'email' => 'saldo-member@example.test', 'password' => 'password']);
        $ownBank = $this->bank($member, 'Bank Member');
        $otherBank = $this->bank($this->admin, 'Bank Admin');
        foreach ([$ownBank, $otherBank] as $bank) {
            OpeningBalance::create([
                'bank_id' => $bank->id, 'user_id' => $bank->user_id, 'name' => $bank->bank_name,
                'category' => 'Bank', 'opening_amount' => 0, 'current_amount' => 0,
                'effective_date' => '2026-01-01', 'notes' => '',
            ]);
        }
        $ownAccount = OpeningBalance::where('bank_id', $ownBank->id)->sole();
        $otherAccount = OpeningBalance::where('bank_id', $otherBank->id)->sole();

        $groupId = DB::table('iam_groups')->insertGetId(['name' => 'Penyesuaian', 'active' => true, 'administrator' => false]);
        DB::table('iam_members')->insert(['user_id' => $member->id, 'group_id' => $groupId]);
        $menuId = DB::table('iam_menus')->where('route', 'saldo.penyesuaian.index')->value('id');
        foreach (DB::table('iam_actions')->where('menu_id', $menuId)->whereIn('code', ['view', 'create'])->pluck('id') as $actionId) {
            DB::table('iam_grants')->insert(['group_id' => $groupId, 'action_id' => $actionId, 'effect' => 'allow']);
        }

        $this->actingAs($member->refresh());
        $this->get(route('saldo.penyesuaian.index'))->assertOk()->assertSee('Bank Member')->assertDontSee('Bank Admin');
        $input = ['adjustment_date' => '2026-01-10', 'amount' => '10', 'reason' => 'Koreksi', 'direction' => 'plus'];
        $this->post(route('saldo.penyesuaian.store'), $input + ['opening_balance_id' => $otherAccount->id])
            ->assertSessionHasErrors('opening_balance_id');
        $this->post(route('saldo.penyesuaian.store'), $input + ['opening_balance_id' => $ownAccount->id])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('bank_tran', ['opening_balance_id' => $otherAccount->id, 'transaction_type' => 'PT']);
        $this->assertDatabaseHas('bank_tran', ['opening_balance_id' => $ownAccount->id, 'transaction_type' => 'PT', 'nominal' => 10]);
    }
}
