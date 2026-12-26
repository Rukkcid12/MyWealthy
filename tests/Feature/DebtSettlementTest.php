<?php

namespace Tests\Feature;

use App\Models\CashBank;
use App\Models\CashReceipt;
use App\Models\Person;
use App\Models\OpeningBalance;
use App\Models\Payable;
use App\Models\Payment;
use App\Models\Receivable;
use App\Models\User;
use Database\Seeders\IamSeeder;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;

class DebtSettlementTest extends TestCase
{
    private User $owner;
    private OpeningBalance $account;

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
        $this->owner = User::create(['name' => 'Admin', 'email' => 'settlement-admin@example.test', 'password' => 'password']);
        $this->artisan('iam:admin', ['email' => $this->owner->email])->assertSuccessful();
        $this->owner->refresh();
        $this->actingAs($this->owner);
        $this->account = $this->accountFor($this->owner, 'Bank Utama');
    }

    private function accountFor(User $owner, string $name): OpeningBalance
    {
        $bank = CashBank::create(['bank_name' => $name, 'bank_id' => '001234', 'user_id' => (string) $owner->id, 'category' => 'Bank']);
        return OpeningBalance::create([
            'name' => $name, 'bank_id' => (string) $bank->id, 'user_id' => (string) $owner->id,
            'category' => 'Bank', 'opening_amount' => 1000, 'current_amount' => 1000,
            'effective_date' => '2026-01-01', 'notes' => '',
        ]);
    }

    private function payable(int $amount = 100): Payable
    {
        $person = Person::firstOrCreate(['name' => 'Kontak awal']);
        return Payable::create([
            'user_id' => $this->owner->id, 'opening_balance_id' => $this->account->id,
            'bank_id' => $this->account->bank_id, 'person_id' => $person->id,
            'transaction_date' => '2026-01-02', 'loan_amount' => $amount,
            'payment_amount' => 0, 'due_date' => '2026-12-31', 'status' => 'pending', 'comment' => '',
        ]);
    }

    private function receivable(int $amount = 80): Receivable
    {
        $person = Person::firstOrCreate(['name' => 'Kontak awal']);
        return Receivable::create([
            'user_id' => $this->owner->id, 'opening_balance_id' => $this->account->id,
            'bank_id' => $this->account->bank_id, 'person_id' => $person->id,
            'transaction_date' => '2026-01-03', 'loan_amount' => $amount,
            'payment_amount' => 0, 'due_date' => '2026-12-31', 'status' => 'pending', 'comment' => '',
        ]);
    }

    public function test_dashboard_counts_only_outstanding_payable_amount(): void
    {
        $payable = $this->payable();

        $this->get(route('dashboard'))->assertOk()->assertViewHas('totalDebt', 100.0);

        $this->post(route('payment.store'), [
            'payable_id' => $payable->id,
            'opening_balance_id' => $this->account->id,
            'amount' => 40,
            'paid_at' => '2026-02-01',
        ])->assertSessionHasNoErrors();

        $this->get(route('dashboard'))->assertOk()->assertViewHas('totalDebt', 60.0);

        $this->post(route('payment.store'), [
            'payable_id' => $payable->id,
            'opening_balance_id' => $this->account->id,
            'amount' => 60,
            'paid_at' => '2026-02-02',
        ])->assertSessionHasNoErrors();

        $this->get(route('dashboard'))->assertOk()->assertViewHas('totalDebt', 0.0);
    }

    public function test_partial_full_and_deleted_settlements_reconcile_debt_and_bank(): void
    {
        $payable = $this->payable();
        $receivable = $this->receivable();
        $pay = ['payable_id' => $payable->id, 'opening_balance_id' => $this->account->id, 'paid_at' => '2026-02-01'];
        $receive = ['receivable_id' => $receivable->id, 'opening_balance_id' => $this->account->id, 'paid_at' => '2026-02-02'];

        $this->post(route('payment.store'), $pay + ['amount' => '40.50'])->assertSessionHasNoErrors();
        $this->post(route('cash-receipts.store'), $receive + ['amount' => '25.25'])->assertSessionHasNoErrors();
        $this->assertEquals(59.5, $payable->fresh()->outstanding_principal);
        $this->assertEquals(54.75, $receivable->fresh()->remaining_amount);
        $this->assertEquals(25.25, $receivable->fresh()->paid_amount);
        $this->assertEquals(25.25, $receivable->fresh()->payment_amount);
        $this->assertEquals(40.5, $payable->fresh()->payment_amount);
        $this->assertSame('partial', $payable->fresh()->status);
        $this->assertSame('partial', $receivable->fresh()->status);
        $this->assertDatabaseHas('bank_tran', ['opening_balance_id' => $this->account->id, 'transaction_type' => 'HK', 'nominal' => -40.5]);
        $this->assertDatabaseHas('bank_tran', ['opening_balance_id' => $this->account->id, 'transaction_type' => 'PM', 'nominal' => 25.25]);
        $this->assertDatabaseHas('bank_balance', ['opening_balance_id' => $this->account->id, 'year' => 2026, 'month' => 2, 'incoming_amount' => 25.25, 'outgoing_amount' => 40.5]);

        $this->post(route('payment.store'), $pay + ['amount' => '59.51'])->assertSessionHasErrors('amount');
        $this->post(route('cash-receipts.store'), $receive + ['amount' => '54.76'])->assertSessionHasErrors('amount');
        $this->post(route('payment.store'), $pay + ['amount' => '59.50'])->assertSessionHasNoErrors();
        $this->post(route('cash-receipts.store'), $receive + ['amount' => '54.75'])->assertSessionHasNoErrors();
        $this->assertSame('paid', $payable->fresh()->status);
        $this->assertSame('paid', $receivable->fresh()->status);
        $this->assertEquals(1000, $this->account->fresh()->current_amount);

        $this->delete(route('payment.destroy', Payment::where('amount', 59.5)->sole()))->assertSessionHasNoErrors();
        $this->delete(route('cash-receipts.destroy', CashReceipt::where('amount', 54.75)->sole()))->assertSessionHasNoErrors();
        $this->assertSame('partial', $payable->fresh()->status);
        $this->assertSame('partial', $receivable->fresh()->status);
        $this->assertDatabaseMissing('bank_tran', ['transaction_type' => 'HK', 'nominal' => -59.5]);
        $this->assertDatabaseMissing('bank_tran', ['transaction_type' => 'PM', 'nominal' => 54.75]);
        $this->assertEquals(1004.75, $this->account->fresh()->current_amount);
    }

    public function test_edit_moving_debt_and_bank_updates_both_parents_and_accounts(): void
    {
        $secondAccount = $this->accountFor($this->owner, 'Bank Cadangan');
        $firstPayable = $this->payable(100);
        $secondPayable = $this->payable(30);
        $firstReceivable = $this->receivable(80);
        $secondReceivable = $this->receivable(20);
        $this->post(route('payment.store'), ['payable_id' => $firstPayable->id, 'opening_balance_id' => $this->account->id, 'amount' => 40, 'paid_at' => '2026-02-01'])->assertSessionHasNoErrors();
        $this->post(route('cash-receipts.store'), ['receivable_id' => $firstReceivable->id, 'opening_balance_id' => $this->account->id, 'amount' => 10, 'paid_at' => '2026-02-01'])->assertSessionHasNoErrors();
        $payment = Payment::sole();
        $receipt = CashReceipt::sole();

        $this->put(route('payment.update', $payment), ['payable_id' => $secondPayable->id, 'opening_balance_id' => $secondAccount->id, 'amount' => 40, 'paid_at' => '2026-03-01'])->assertSessionHasErrors('amount');
        $this->put(route('cash-receipts.update', $receipt), ['receivable_id' => $secondReceivable->id, 'opening_balance_id' => $secondAccount->id, 'amount' => 21, 'paid_at' => '2026-03-01'])->assertSessionHasErrors('amount');
        $this->put(route('payment.update', $payment), ['payable_id' => $secondPayable->id, 'opening_balance_id' => $secondAccount->id, 'amount' => 20, 'paid_at' => '2026-03-01'])->assertSessionHasNoErrors();
        $this->put(route('cash-receipts.update', $receipt), ['receivable_id' => $secondReceivable->id, 'opening_balance_id' => $secondAccount->id, 'amount' => 15, 'paid_at' => '2026-03-01'])->assertSessionHasNoErrors();

        $this->assertSame('pending', $firstPayable->fresh()->status);
        $this->assertSame('partial', $secondPayable->fresh()->status);
        $this->assertSame('pending', $firstReceivable->fresh()->status);
        $this->assertSame('partial', $secondReceivable->fresh()->status);
        $this->assertDatabaseMissing('bank_tran', ['opening_balance_id' => $this->account->id, 'transaction_type' => 'HK']);
        $this->assertDatabaseMissing('bank_tran', ['opening_balance_id' => $this->account->id, 'transaction_type' => 'PM']);
        $this->assertDatabaseHas('bank_tran', ['opening_balance_id' => $secondAccount->id, 'transaction_type' => 'HK', 'nominal' => -20]);
        $this->assertDatabaseHas('bank_tran', ['opening_balance_id' => $secondAccount->id, 'transaction_type' => 'PM', 'nominal' => 15]);
    }

    public function test_foreign_accounts_and_deleting_paid_parent_are_rejected(): void
    {
        $other = User::create(['name' => 'Other', 'email' => 'settlement-other@example.test', 'password' => 'password'])->refresh();
        $foreignAccount = $this->accountFor($other, 'Bank Other');
        $payable = $this->payable();
        $receivable = $this->receivable();
        $this->post(route('payment.store'), ['payable_id' => $payable->id, 'opening_balance_id' => $foreignAccount->id, 'amount' => 10, 'paid_at' => '2026-02-01'])
            ->assertSessionHasErrors('opening_balance_id');
        $this->post(route('cash-receipts.store'), ['receivable_id' => $receivable->id, 'opening_balance_id' => $foreignAccount->id, 'amount' => 10, 'paid_at' => '2026-02-01'])
            ->assertSessionHasErrors('opening_balance_id');
        $this->post(route('payment.store'), ['payable_id' => $payable->id, 'opening_balance_id' => $this->account->id, 'amount' => 10, 'paid_at' => '2026-02-01'])->assertSessionHasNoErrors();
        $this->post(route('cash-receipts.store'), ['receivable_id' => $receivable->id, 'opening_balance_id' => $this->account->id, 'amount' => 10, 'paid_at' => '2026-02-01'])->assertSessionHasNoErrors();
        $this->delete(route('hp.payables.destroy', $payable))->assertSessionHasErrors();
        $this->delete(route('hp.receivables.destroy', $receivable))->assertSessionHasErrors();
        $this->assertDatabaseHas('payables', ['id' => $payable->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('receivables', ['id' => $receivable->id, 'deleted_at' => null]);
    }

    public function test_settlement_forms_and_history_render_with_current_accounts(): void
    {
        $payable = $this->payable();
        $receivable = $this->receivable();
        $this->post(route('payment.store'), ['payable_id' => $payable->id, 'opening_balance_id' => $this->account->id, 'amount' => 10, 'paid_at' => '2026-02-01'])->assertSessionHasNoErrors();
        $this->post(route('cash-receipts.store'), ['receivable_id' => $receivable->id, 'opening_balance_id' => $this->account->id, 'amount' => 10, 'paid_at' => '2026-02-01'])->assertSessionHasNoErrors();

        $this->get(route('payment.index'))->assertOk()->assertSee('Riwayat Pembayaran Utang');
        $this->get(route('cash-receipts.index'))->assertOk()->assertSee('Riwayat Penerimaan Piutang');
        $this->get(route('payment.create', ['payable_id' => $payable->id]))->assertOk()->assertSee('Bank Utama');
        $this->get(route('cash-receipts.create', ['receivable_id' => $receivable->id]))->assertOk()->assertSee('Bank Utama');
        $this->get(route('payment.edit', Payment::sole()))->assertOk()->assertSee('Simpan perubahan');
        $this->get(route('cash-receipts.edit', CashReceipt::sole()))->assertOk()->assertSee('Simpan perubahan');
    }

    public function test_debt_pages_use_transaction_sidebar_grid_and_decimal_journal(): void
    {
        $this->get(route('hp.payables.index'))->assertOk()->assertSee('Lengkapi');
        $this->get(route('hp.receivables.index'))->assertOk()->assertSee('Lengkapi');
        $creditor = Person::create(['name' => 'Kreditur Amanah']);
        $debtor = Person::create(['name' => 'Debitur Sejahtera']);
        $html = $this->get(route('dashboard'))->assertOk()->getContent();
        preg_match('/<p>Transaksi<\/p>(.*?)<p>Pengelolaan<\/p>/s', $html, $transactionSection);
        $this->assertNotEmpty($transactionSection);
        $this->assertStringContainsString('href="'.route('hp.payables.index').'"', $transactionSection[1]);
        $this->assertStringContainsString('href="'.route('hp.receivables.index').'"', $transactionSection[1]);
        $this->assertStringContainsString('href="'.route('payment.index').'"', $transactionSection[1]);
        $this->assertStringContainsString('href="'.route('cash-receipts.index').'"', $transactionSection[1]);

        $this->get(route('hp.payables.index'))->assertOk()->assertSee('Catat transaksi Utang')->assertSee('Bank Utama');
        $this->get(route('hp.receivables.index'))->assertOk()->assertSee('Catat transaksi Piutang')->assertSee('Bank Utama');
        $this->post(route('hp.payables.store'), [
            'opening_balance_id' => $this->account->id, 'person_id' => $creditor->id,
            'transaction_date' => '2026-02-01', 'formatted_amount' => '100.50', 'due_date' => '2026-12-01',
        ])->assertRedirect(route('hp.payables.index', ['tab' => 'history']))->assertSessionHasNoErrors();
        $this->post(route('hp.receivables.store'), [
            'opening_balance_id' => $this->account->id, 'person_id' => $debtor->id,
            'transaction_date' => '2026-02-02', 'formatted_amount' => '20.25', 'due_date' => '2026-12-02',
        ])->assertRedirect(route('hp.receivables.index', ['tab' => 'history']))->assertSessionHasNoErrors();
        $payable = Payable::sole();
        $receivable = Receivable::sole();
        $this->assertEquals(100.5, $payable->loan_amount);
        $this->assertEquals(20.25, $receivable->loan_amount);
        $this->assertDatabaseHas('bank_tran', ['opening_balance_id' => $this->account->id, 'transaction_type' => 'HM', 'nominal' => 100.5]);
        $this->assertDatabaseHas('bank_tran', ['opening_balance_id' => $this->account->id, 'transaction_type' => 'PG', 'nominal' => -20.25]);
        $this->assertEquals(1080.25, $this->account->fresh()->current_amount);

        $this->get(route('hp.payables.index', ['tab' => 'history']))->assertOk()->assertSee('Kreditur Amanah')->assertSee('Filter kolom')
            ->assertViewHas('payables', fn ($rows) => $rows->perPage() === 50);
        $this->get(route('hp.receivables.index', ['tab' => 'history']))->assertOk()->assertSee('Debitur Sejahtera')->assertSee('Filter kolom')
            ->assertViewHas('receivables', fn ($rows) => $rows->perPage() === 50);
        $this->get(route('hp.payables.index', ['tab' => 'entry', 'edit' => $payable->id]))->assertOk()->assertSee('Simpan perubahan');
        $this->get(route('hp.receivables.index', ['tab' => 'entry', 'edit' => $receivable->id]))->assertOk()->assertSee('Simpan perubahan');

        $this->put(route('hp.payables.update', $payable), [
            'opening_balance_id' => $this->account->id, 'person_id' => $creditor->id,
            'transaction_date' => '2026-02-01', 'formatted_amount' => '110.75', 'due_date' => '2026-12-01',
        ])->assertSessionHasNoErrors();
        $this->put(route('hp.receivables.update', $receivable), [
            'opening_balance_id' => $this->account->id, 'person_id' => $debtor->id,
            'transaction_date' => '2026-02-02', 'formatted_amount' => '25.50', 'due_date' => '2026-12-02',
        ])->assertSessionHasNoErrors();
        $this->assertEquals(1085.25, $this->account->fresh()->current_amount);
    }

    public function test_moving_debt_origins_reconciles_old_and_new_bank_accounts(): void
    {
        $otherAccount = $this->accountFor($this->owner, 'Bank Tujuan');
        $payable = $this->payable(100);
        $receivable = $this->receivable(80);

        $payable->update(['opening_balance_id' => $otherAccount->id, 'bank_id' => $otherAccount->bank_id]);
        $this->assertDatabaseMissing('bank_tran', ['opening_balance_id' => $this->account->id, 'transaction_type' => 'HM']);
        $this->assertDatabaseHas('bank_tran', ['opening_balance_id' => $otherAccount->id, 'transaction_type' => 'HM', 'nominal' => 100]);
        $this->assertEquals(920, $this->account->fresh()->current_amount);
        $this->assertEquals(1100, $otherAccount->fresh()->current_amount);

        $receivable->update(['opening_balance_id' => $otherAccount->id, 'bank_id' => $otherAccount->bank_id]);
        $this->assertDatabaseMissing('bank_tran', ['opening_balance_id' => $this->account->id, 'transaction_type' => 'PG']);
        $this->assertDatabaseHas('bank_tran', ['opening_balance_id' => $otherAccount->id, 'transaction_type' => 'PG', 'nominal' => -80]);
        $this->assertEquals(1000, $this->account->fresh()->current_amount);
        $this->assertEquals(1020, $otherAccount->fresh()->current_amount);
    }

    public function test_restoring_settlements_rebuilds_journal_and_debt_status(): void
    {
        $payable = $this->payable(100);
        $receivable = $this->receivable(80);
        $payment = Payment::create([
            'user_id' => $this->owner->id, 'payable_id' => $payable->id,
            'opening_balance_id' => $this->account->id, 'paid_at' => '2026-02-01', 'amount' => 100,
        ]);
        $receipt = CashReceipt::create([
            'user_id' => $this->owner->id, 'receivable_id' => $receivable->id,
            'opening_balance_id' => $this->account->id, 'paid_at' => '2026-02-02', 'amount' => 80,
        ]);
        $this->assertSame('paid', $payable->fresh()->status);
        $this->assertSame('paid', $receivable->fresh()->status);
        $this->assertEquals(1000, $this->account->fresh()->current_amount);

        $payment->delete();
        $receipt->delete();
        $this->assertSame('pending', $payable->fresh()->status);
        $this->assertSame('pending', $receivable->fresh()->status);
        $this->assertEquals(1020, $this->account->fresh()->current_amount);

        $payment->restore();
        $receipt->restore();
        $this->assertSame('paid', $payable->fresh()->status);
        $this->assertSame('paid', $receivable->fresh()->status);
        $this->assertDatabaseHas('bank_tran', ['opening_balance_id' => $this->account->id, 'transaction_type' => 'HK', 'nominal' => -100]);
        $this->assertDatabaseHas('bank_tran', ['opening_balance_id' => $this->account->id, 'transaction_type' => 'PM', 'nominal' => 80]);
        $this->assertEquals(1000, $this->account->fresh()->current_amount);
    }
}
