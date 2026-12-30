<?php

namespace Tests\Feature;

use App\Models\CashBank;
use App\Models\ExpenseType;
use App\Models\Expense;
use App\Models\Gift;
use App\Models\OpeningBalance;
use App\Models\Person;
use App\Models\User;
use Database\Seeders\IamSeeder;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;

class GiftExpenseFlowTest extends TestCase
{
    private User $admin;
    private Person $person;
    private OpeningBalance $account;
    private ExpenseType $type;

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
        $this->admin = User::create(['name' => 'Admin', 'email' => 'gift-admin@example.test', 'password' => 'password']);
        $this->artisan('iam:admin', ['email' => $this->admin->email])->assertSuccessful();
        $this->actingAs($this->admin->refresh());
        $this->person = Person::create(['name' => 'Tamu']);
        $bank = CashBank::create(['bank_name' => 'Bank Hadiah', 'bank_id' => '987', 'user_id' => (string) $this->admin->id, 'category' => 'Bank']);
        $this->account = OpeningBalance::create([
            'name' => 'Akun Hadiah', 'bank_id' => (string) $bank->id, 'user_id' => (string) $this->admin->id,
            'category' => 'Bank', 'opening_amount' => 100000, 'current_amount' => 100000,
            'effective_date' => '2026-01-01', 'notes' => 'Awal',
        ]);
        $this->type = ExpenseType::create(['name' => 'Hadiah', 'description' => 'Pemberian']);
    }

    public function test_expense_checkbox_creates_one_gift_reply_and_parent_closes_only_after_confirmation(): void
    {
        $received = Gift::create([
            'user_id' => $this->admin->id, 'person_id' => $this->person->id,
            'direction' => 'received', 'gift_type' => 'item', 'gift_date' => '2026-01-05',
        ]);
        $this->get(route('pengeluaran.transaksi.index'))->assertOk()->assertSee($received->code);

        $this->post(route('pengeluaran.transaksi.store'), [
            'opening_balance_id' => $this->account->id,
            'expense_type_id' => $this->type->id,
            'transaction_date' => '2026-02-05',
            'formatted_amount' => '25.000',
            'description' => 'Hadiah balasan',
            'is_gift_reply' => 1,
            'gift_parent_id' => $received->id,
            'gift_type' => 'item',
        ])->assertSessionHasNoErrors()->assertSessionHas('ask_close_gift_id', $received->id);

        $reply = Gift::where('reply_to_gift_id', $received->id)->sole();
        $this->assertSame('given', $reply->direction);
        $this->assertNotNull($reply->expense_id);
        $this->assertDatabaseHas('bank_tran', [
            'opening_balance_id' => $this->account->id, 'source_table' => 'expenses',
            'source_id' => $reply->expense_id, 'transaction_type' => 'TK', 'nominal' => -25000,
        ]);
        $this->get(route('pengeluaran.transaksi.index', ['tab' => 'history']))
            ->assertOk()->assertSee('Hadiah '.$reply->code);
        $this->assertSame(1, Gift::outstanding()->count());
        $this->get(route('gifts.index', ['tab' => 'received', 'status' => 'open']))
            ->assertOk()->assertSee($received->code)->assertSee('Masih outstanding');
        $this->get(route('people.show', $this->person))->assertOk()->assertSee($received->code);

        $this->post(route('gifts.close', $received))->assertRedirect();
        $this->assertNotNull($received->fresh()->closed_at);
        $this->assertSame(0, Gift::outstanding()->count());
        $this->post(route('gifts.reopen', $received))->assertRedirect();
        $this->assertSame(1, Gift::outstanding()->count());
    }

    public function test_given_first_is_standalone_and_can_create_expense_then_receive_a_child(): void
    {
        $this->post(route('gifts.store'), [
            'person_id' => $this->person->id, 'direction' => 'given', 'gift_type' => 'item',
            'gift_date' => '2026-03-01', 'expense_action' => 'create',
            'new_expense_opening_balance_id' => $this->account->id,
            'new_expense_type_id' => $this->type->id,
            'new_expense_amount' => '15000', 'new_expense_date' => '2026-03-01',
        ])->assertSessionHasNoErrors();
        $given = Gift::where('direction', 'given')->sole();
        $this->assertNull($given->reply_to_gift_id);
        $this->assertNotNull($given->expense_id);
        $this->assertDatabaseHas('bank_tran', ['source_table' => 'expenses', 'source_id' => $given->expense_id, 'nominal' => -15000]);

        $this->post(route('gifts.store'), [
            'person_id' => $this->person->id, 'direction' => 'received', 'gift_type' => 'cash',
            'gift_date' => '2026-04-01', 'reply_to_gift_id' => $given->id,
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('gifts', [
            'direction' => 'received', 'reply_to_gift_id' => $given->id, 'expense_id' => null,
        ]);
        $this->assertSame(0, Gift::outstanding()->count());
        $this->assertSame(1, DB::table('expenses')->count());
        $this->get(route('gifts.index', ['tab' => 'given']))->assertOk()->assertSee($given->code);
    }

    public function test_multiple_replies_stay_outstanding_and_invalid_link_does_not_create_expense(): void
    {
        $received = Gift::create([
            'user_id' => $this->admin->id, 'person_id' => $this->person->id,
            'direction' => 'received', 'gift_type' => 'item',
        ]);
        for ($number = 1; $number <= 2; $number++) {
            $this->post(route('gifts.reply.store', $received), [
                'gift_type' => 'item', 'event' => 'Balasan '.$number,
            ])->assertSessionHasNoErrors();
        }
        $this->assertSame(2, $received->replies()->count());
        $this->assertSame(1, Gift::outstanding()->count());

        $other = Person::create(['name' => 'Orang lain']);
        $this->post(route('gifts.store'), [
            'person_id' => $other->id, 'direction' => 'given', 'gift_type' => 'item',
            'reply_to_gift_id' => $received->id, 'expense_action' => 'create',
            'new_expense_opening_balance_id' => $this->account->id,
            'new_expense_type_id' => $this->type->id,
            'new_expense_amount' => 5000, 'new_expense_date' => '2026-05-01',
        ])->assertSessionHasErrors('reply_to_gift_id');
        $this->assertSame(0, DB::table('expenses')->count());
    }

    public function test_giving_form_can_link_an_existing_expense_without_counting_it_twice(): void
    {
        $expense = Expense::create([
            'user_id' => $this->admin->id, 'opening_balance_id' => $this->account->id,
            'bank_id' => $this->account->bank_id, 'expense_type_id' => $this->type->id,
            'transaction_date' => '2026-06-01', 'amount' => 7000, 'description' => 'Hadiah lama',
        ]);
        $this->post(route('gifts.store'), [
            'person_id' => $this->person->id, 'direction' => 'given', 'gift_type' => 'item',
            'expense_action' => 'link', 'expense_id' => $expense->id,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('gifts', ['direction' => 'given', 'expense_id' => $expense->id]);
        $this->assertSame(1, DB::table('expenses')->count());
        $this->assertSame(1, DB::table('bank_tran')->where('source_table', 'expenses')->count());

        $this->post(route('gifts.store'), [
            'person_id' => $this->person->id, 'direction' => 'received', 'gift_type' => 'item',
            'expense_action' => 'link', 'expense_id' => $expense->id,
        ])->assertSessionHasErrors('expense_id');
    }
}
