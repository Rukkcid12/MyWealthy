<?php

namespace Tests\Feature;

use App\Models\Creditur;
use App\Models\Debitur;
use App\Models\User;
use Database\Seeders\IamSeeder;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;

class PartyMasterTest extends TestCase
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
        $this->seed(IamSeeder::class);

        $admin = User::create(['name' => 'Admin', 'email' => 'party-admin@example.test', 'password' => 'password']);
        $this->artisan('iam:admin', ['email' => $admin->email])->assertSuccessful();
        $this->actingAs($admin->refresh());
    }

    public function test_master_folder_and_both_party_pages_follow_global_grid(): void
    {
        $dashboard = $this->get(route('dashboard'))->assertOk()
            ->assertSee('aria-label="Master Data"', false)
            ->assertSee('href="'.route('debitur.index').'"', false)
            ->assertSee('href="'.route('creditur.index').'"', false);
        $this->assertMatchesRegularExpression('/<details\s+open\s*>\s*<summary aria-label="Master Data"/', $dashboard->getContent());

        $this->get(route('debitur.index'))->assertOk()
            ->assertSee('Master Data')->assertSee('Master Bank')->assertSee('Debitur')
            ->assertSee('Kreditur')->assertSee('Filter kolom')->assertSee('Per halaman');
        $this->get(route('creditur.index'))->assertOk()
            ->assertSee('Master Data')->assertSee('Daftar Kreditur')->assertSee('Filter kolom');
    }

    public function test_party_forms_save_optional_fields_and_preserve_phone_number(): void
    {
        $this->post(route('debitur.store'), ['name' => 'Budi', 'phone' => '08123456789'])
            ->assertSessionHasNoErrors();
        $debitur = Debitur::where('name', 'Budi')->sole();
        $this->assertSame('08123456789', $debitur->phone);
        $this->assertNull($debitur->email);

        $this->put(route('debitur.update', $debitur), ['name' => 'Budi Baru', 'phone' => '08120000000', 'relation' => 'Teman'])
            ->assertSessionHasNoErrors();
        $this->get(route('debitur.index', ['q' => 'Budi Baru']))->assertOk()->assertSee('Budi Baru');
        $this->assertSame('08120000000', $debitur->fresh()->phone);

        $this->post(route('creditur.store'), ['name' => 'Sari', 'email' => 'sari@example.test'])
            ->assertSessionHasNoErrors();
        $creditur = Creditur::where('name', 'Sari')->sole();
        $this->get(route('creditur.index', ['q' => 'sari@example.test']))->assertOk()->assertSee('Sari');
        $this->post(route('creditur.store'), ['name' => '', 'email' => 'salah'])
            ->assertSessionHasErrors(['name', 'email']);

        $this->delete(route('debitur.destroy', $debitur))->assertSessionHasNoErrors();
        $this->delete(route('creditur.destroy', $creditur))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('debiturs', ['id' => $debitur->id]);
        $this->assertDatabaseMissing('crediturs', ['id' => $creditur->id]);
    }

    public function test_party_used_by_debt_cannot_be_deleted_even_if_transaction_was_soft_deleted(): void
    {
        $debitur = Debitur::create(['name' => 'Peminjam']);
        $creditur = Creditur::create(['name' => 'Pemberi Pinjaman']);
        $base = [
            'user_id' => '1', 'opening_balance_id' => '1', 'transaction_date' => '2026-01-01',
            'loan_amount' => 100, 'payment_amount' => 0, 'due_date' => '2026-02-01',
            'status' => 'pending', 'comment' => '', 'deleted_at' => now(),
            'created_at' => now(), 'updated_at' => now(),
        ];
        DB::table('receivables')->insert($base + ['debtor_party_id' => (string) $debitur->id]);
        DB::table('payables')->insert($base + ['creditor_party_id' => (string) $creditur->id]);

        $this->delete(route('debitur.destroy', $debitur))->assertSessionHasErrors();
        $this->delete(route('creditur.destroy', $creditur))->assertSessionHasErrors();
        $this->assertDatabaseHas('debiturs', ['id' => $debitur->id]);
        $this->assertDatabaseHas('crediturs', ['id' => $creditur->id]);
    }
}
