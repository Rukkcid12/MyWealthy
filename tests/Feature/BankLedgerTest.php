<?php

namespace Tests\Feature;

use App\Models\CashBank;
use App\Models\Expense;
use App\Models\FundTransfer;
use App\Models\Income;
use App\Models\OpeningBalance;
use App\Models\Person;
use App\Models\User;
use App\Support\CurrentAmount;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;

class BankLedgerTest extends TestCase
{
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
    }

    private function account(User $owner, string $name, int $opening): OpeningBalance
    {
        $bank = CashBank::create([
            'bank_name' => $name, 'bank_id' => '12345', 'user_id' => (string) $owner->id, 'category' => 'Bank',
        ]);
        return OpeningBalance::create([
            'name' => $name, 'bank_id' => (string) $bank->id, 'user_id' => (string) $owner->id,
            'category' => 'Bank', 'opening_amount' => $opening, 'current_amount' => $opening,
            'effective_date' => '2026-01-01', 'notes' => 'Saldo awal',
        ]);
    }

    private function insert(string $table, array $data): int
    {
        return DB::table($table)->insertGetId($data + ['created_at' => '2026-01-05 12:00:00', 'updated_at' => '2026-01-05 12:00:00']);
    }

    public function test_zero_opening_and_monthly_carry_follow_source_changes(): void
    {
        $owner = User::create(['name' => 'Sari', 'email' => 'ledger-sari@example.test', 'password' => 'password']);
        $account = $this->account($owner, 'Bank Sari', 0);
        $this->assertDatabaseHas('bank_tran', ['opening_balance_id' => $account->id, 'transaction_type' => 'SA', 'nominal' => 0]);
        $this->assertDatabaseHas('bank_balance', ['opening_balance_id' => $account->id, 'year' => 2026, 'month' => 1, 'opening_amount' => 0]);

        $income = $this->insert('incomes', [
            'user_id' => (string) $owner->id, 'opening_balance_id' => (string) $account->id,
            'bank_id' => (string) $account->bank_id, 'income_type_id' => '1',
            'transaction_date' => '2026-01-10', 'amount' => 200, 'description' => 'Gaji',
        ]);
        $expense = $this->insert('expenses', [
            'user_id' => (string) $owner->id, 'opening_balance_id' => (string) $account->id,
            'bank_id' => (string) $account->bank_id, 'expense_type_id' => '1',
            'transaction_date' => '2026-02-10', 'amount' => 25, 'description' => 'Belanja',
        ]);
        CurrentAmount::sync($account->id);

        $this->assertDatabaseHas('bank_tran', ['opening_balance_id' => $account->id, 'source_table' => 'incomes', 'source_id' => $income, 'transaction_type' => 'TM', 'nominal' => 200]);
        $this->assertDatabaseHas('bank_tran', ['opening_balance_id' => $account->id, 'source_table' => 'expenses', 'source_id' => $expense, 'transaction_type' => 'TK', 'nominal' => -25]);
        $this->assertDatabaseHas('bank_balance', ['opening_balance_id' => $account->id, 'year' => 2026, 'month' => 1, 'opening_amount' => 0, 'incoming_amount' => 200, 'outgoing_amount' => 0, 'closing_amount' => 200]);
        $this->assertDatabaseHas('bank_balance', ['opening_balance_id' => $account->id, 'year' => 2026, 'month' => 2, 'opening_amount' => 200, 'incoming_amount' => 0, 'outgoing_amount' => 25, 'closing_amount' => 175]);
        $this->assertEquals(175, $account->fresh()->current_amount);

        DB::table('incomes')->where('id', $income)->update(['amount' => 300]);
        DB::table('expenses')->where('id', $expense)->update(['deleted_at' => now()]);
        CurrentAmount::sync($account->id);
        $this->assertSame(2, DB::table('bank_tran')->where('opening_balance_id', $account->id)->count());
        $this->assertDatabaseMissing('bank_tran', ['source_table' => 'expenses', 'source_id' => $expense]);
        $this->assertDatabaseHas('bank_balance', ['opening_balance_id' => $account->id, 'year' => 2026, 'month' => 2, 'opening_amount' => 300, 'closing_amount' => 300]);
        $this->assertEquals(300, $account->fresh()->current_amount);

        DB::table('incomes')->where('id', $income)->update(['amount' => 400]);
        $this->artisan('bank:rebuild', ['--dry-run' => true])->assertSuccessful();
        $this->assertEquals(300, $account->fresh()->current_amount);
        $this->artisan('bank:rebuild')->assertSuccessful();
        $this->assertEquals(400, $account->fresh()->current_amount);
    }

    public function test_all_transaction_types_and_transfer_ownership_are_projected(): void
    {
        $owner = User::create(['name' => 'Sari', 'email' => 'ledger-owner@example.test', 'password' => 'password']);
        $person = Person::create(['name' => 'Kontak Uji']);
        $other = User::create(['name' => 'Budi', 'email' => 'ledger-other@example.test', 'password' => 'password']);
        $account = $this->account($owner, 'Bank Utama', 0);
        $sameOwner = $this->account($owner, 'Tabungan', 100);
        $otherOwner = $this->account($other, 'Bank Budi', 50);
        $base = ['user_id' => (string) $owner->id, 'opening_balance_id' => (string) $account->id, 'bank_id' => (string) $account->bank_id];

        foreach ([['plus', 10], ['minus', 5]] as [$direction, $amount]) {
            $this->insert('balances_adjustments', $base + ['reason' => 'Koreksi', 'adjustment_date' => '2026-01-06', 'amount' => $amount, 'direction' => $direction]);
        }
        $receivable = $this->insert('receivables', $base + [
            'person_id' => $person->id, 'transaction_date' => '2026-01-07', 'loan_amount' => 40,
            'payment_amount' => 0, 'due_date' => '2026-03-01',
            'status' => 'pending', 'comment' => 'Pinjaman', 'deleted_at' => null,
        ]);
        $payable = $this->insert('payables', $base + [
            'person_id' => $person->id, 'transaction_date' => '2026-01-08', 'loan_amount' => 100,
            'payment_amount' => 0, 'due_date' => '2026-03-01', 'status' => 'pending',
            'comment' => 'Hutang', 'deleted_at' => null,
        ]);
        $this->insert('payments', [
            'user_id' => $owner->id, 'payable_id' => $payable, 'opening_balance_id' => $account->id,
            'paid_at' => '2026-02-02', 'amount' => 30, 'note' => 'Cicilan',
        ]);
        $this->insert('cash_receipts', [
            'user_id' => $owner->id, 'receivable_id' => $receivable, 'opening_balance_id' => (string) $account->id,
            'paid_at' => '2026-02-03', 'amount' => 15, 'note' => 'Angsuran',
        ]);
        foreach ([[$sameOwner, 20], [$otherOwner, 7]] as [$target, $amount]) {
            $this->insert('fund_transfers', [
                'user_id' => (string) $owner->id, 'from_opening_balance_id' => (string) $account->id,
                'to_opening_balance_id' => (string) $target->id, 'transaction_date' => '2026-02-04',
                'amount' => $amount, 'description' => 'Pindah dana',
            ]);
        }
        CurrentAmount::syncMany([$account->id, $sameOwner->id, $otherOwner->id]);

        $this->assertEqualsCanonicalizing(['SA', 'PT', 'PK', 'PG', 'HM', 'HK', 'PM', 'PD', 'TF'],
            DB::table('bank_tran')->where('opening_balance_id', $account->id)->pluck('transaction_type')->all());
        $this->assertDatabaseHas('bank_tran', ['opening_balance_id' => $account->id, 'transaction_type' => 'PD', 'nominal' => -20]);
        $this->assertDatabaseHas('bank_tran', ['opening_balance_id' => $sameOwner->id, 'transaction_type' => 'PD', 'nominal' => 20]);
        $this->assertDatabaseHas('bank_tran', ['opening_balance_id' => $account->id, 'transaction_type' => 'TF', 'nominal' => -7]);
        $this->assertDatabaseHas('bank_tran', ['opening_balance_id' => $otherOwner->id, 'transaction_type' => 'TF', 'nominal' => 7]);
        $this->assertEquals(23, $account->fresh()->current_amount);
        $this->assertEquals(120, $sameOwner->fresh()->current_amount);
        $this->assertEquals(57, $otherOwner->fresh()->current_amount);
    }

    public function test_observers_rebuild_each_affected_account_once_and_restore_soft_deleted_sources(): void
    {
        $owner = User::create(['name' => 'Sari', 'email' => 'observer-sari@example.test', 'password' => 'password']);
        $first = $this->account($owner, 'Bank Pertama', 0);
        $second = $this->account($owner, 'Bank Kedua', 5);
        $rebuilds = [];
        DB::listen(function ($query) use (&$rebuilds) {
            if (str_starts_with(strtolower(trim($query->sql)), 'delete from "bank_balance"')) {
                $rebuilds[] = (int) ($query->bindings[0] ?? 0);
            }
        });

        $income = Income::create([
            'user_id' => (string) $owner->id, 'opening_balance_id' => (string) $first->id,
            'bank_id' => (string) $first->bank_id, 'income_type_id' => '1',
            'transaction_date' => '2026-01-10', 'amount' => 10, 'description' => 'Masuk',
        ]);
        $this->assertSame([$first->id], $rebuilds);
        $rebuilds = [];
        $income->update(['opening_balance_id' => (string) $second->id, 'bank_id' => (string) $second->bank_id]);
        $this->assertSame([$first->id, $second->id], $rebuilds);
        $this->assertEquals(0, $first->fresh()->current_amount);
        $this->assertEquals(15, $second->fresh()->current_amount);

        $rebuilds = [];
        $income->delete();
        $this->assertSame([$second->id], $rebuilds);
        $this->assertEquals(5, $second->fresh()->current_amount);
        $rebuilds = [];
        $income->restore();
        $this->assertSame([$second->id], $rebuilds);
        $this->assertEquals(15, $second->fresh()->current_amount);

        $rebuilds = [];
        Expense::create([
            'user_id' => (string) $owner->id, 'opening_balance_id' => (string) $second->id,
            'bank_id' => (string) $second->bank_id, 'expense_type_id' => '1',
            'transaction_date' => '2026-01-11', 'amount' => 3, 'description' => 'Keluar',
        ]);
        $this->assertSame([$second->id], $rebuilds);
        $this->assertEquals(12, $second->fresh()->current_amount);

        $rebuilds = [];
        FundTransfer::create([
            'user_id' => (string) $owner->id, 'from_opening_balance_id' => (string) $second->id,
            'to_opening_balance_id' => (string) $first->id, 'transaction_date' => '2026-01-12',
            'amount' => 2, 'description' => 'Pindah',
        ]);
        $this->assertSame([$first->id, $second->id], $rebuilds);
        $this->assertEquals(2, $first->fresh()->current_amount);
        $this->assertEquals(10, $second->fresh()->current_amount);
    }

    public function test_bank_and_owner_changes_refresh_ledger_identity(): void
    {
        $owner = User::create(['name' => 'Sari', 'email' => 'ledger-identity@example.test', 'password' => 'password']);
        $account = $this->account($owner, 'Bank Lama', 20);
        CashBank::findOrFail($account->bank_id)->update(['bank_name' => 'Bank Baru', 'bank_id' => '98765']);
        $this->assertSame('Bank Baru', $account->fresh()->name);
        $this->assertDatabaseHas('bank_tran', [
            'opening_balance_id' => $account->id, 'bank_name' => 'Bank Baru', 'account_number' => '98765',
        ]);

        $owner->update(['name' => 'Sari Baru']);
        $this->assertDatabaseHas('bank_tran', [
            'opening_balance_id' => $account->id, 'owner_name' => 'Sari Baru',
        ]);
    }

    public function test_sync_many_rolls_back_all_accounts_when_one_rebuild_fails(): void
    {
        $owner = User::create(['name' => 'Sari', 'email' => 'ledger-atomic@example.test', 'password' => 'password']);
        $first = $this->account($owner, 'Bank Pertama', 100);
        $second = $this->account($owner, 'Bank Kedua', 50);
        $income = $this->insert('incomes', [
            'user_id' => (string) $owner->id, 'opening_balance_id' => (string) $first->id,
            'bank_id' => (string) $first->bank_id, 'income_type_id' => '1',
            'transaction_date' => '2026-01-10', 'amount' => 10, 'description' => 'Masuk',
        ]);
        $this->insert('incomes', [
            'user_id' => (string) $owner->id, 'opening_balance_id' => (string) $second->id,
            'bank_id' => (string) $second->bank_id, 'income_type_id' => '1',
            'transaction_date' => 'tanggal-rusak', 'amount' => 5, 'description' => 'Tanggal tidak valid',
        ]);

        $failed = false;
        try {
            CurrentAmount::syncMany([$first->id, $second->id]);
        } catch (\Throwable) {
            $failed = true;
        }

        $this->assertTrue($failed);
        $this->assertDatabaseMissing('bank_tran', ['opening_balance_id' => $first->id, 'source_table' => 'incomes', 'source_id' => $income]);
        $this->assertEquals(100, $first->fresh()->current_amount);
        $this->assertEquals(50, $second->fresh()->current_amount);
    }
}
