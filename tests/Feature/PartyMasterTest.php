<?php

namespace Tests\Feature;

use App\Models\Gift;
use App\Models\Person;
use App\Models\User;
use Database\Seeders\IamSeeder;
use Database\Seeders\PeopleSeeder;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PartyMasterTest extends TestCase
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
        $this->admin = User::create(['name' => 'Admin', 'email' => 'party-admin@example.test', 'password' => 'password']);
        $this->artisan('iam:admin', ['email' => $this->admin->email])->assertSuccessful();
        $this->actingAs($this->admin->refresh());
    }

    public function test_one_contact_master_replaces_three_masters_and_uses_global_grid(): void
    {
        $dashboard = $this->get(route('dashboard'))->assertOk()
            ->assertSee('href="'.route('people.index').'"', false)
            ->assertDontSee('Kontak hadiah');
        $this->assertMatchesRegularExpression('/<details\s+open\s*>\s*<summary aria-label="Master Data"/', $dashboard->getContent());
        $this->get(route('people.index'))->assertOk()->assertSee('Daftar Kontak')
            ->assertSee('Filter kolom')->assertSee('Per halaman')->assertSee('Semua peran');
        $this->assertTrue(Schema::hasTable('people'));
        $this->assertFalse(Schema::hasTable('debiturs'));
        $this->assertFalse(Schema::hasTable('crediturs'));
        $this->assertFalse(Schema::hasTable('gift_people'));
    }

    public function test_contact_form_seeder_and_role_history_work_together(): void
    {
        $this->seed(PeopleSeeder::class);
        $this->post(route('people.store'), ['name' => 'Budi', 'phone' => '08123456789'])->assertSessionHasNoErrors();
        $person = Person::where('name', 'Budi')->sole();
        $this->assertSame('08123456789', $person->phone);

        $this->put(route('people.update', $person), ['name' => 'Budi Baru', 'phone' => '08123456789', 'relation' => 'Teman'])->assertSessionHasNoErrors();
        $this->get(route('people.index', ['q' => 'Budi Baru']))->assertOk()->assertSee('Budi Baru');

        $base = [
            'user_id' => (string) $this->admin->id, 'opening_balance_id' => '1', 'person_id' => $person->id,
            'transaction_date' => '2026-01-01', 'loan_amount' => 100, 'payment_amount' => 0,
            'due_date' => '2026-02-01', 'status' => 'pending', 'comment' => '', 'deleted_at' => now(),
            'created_at' => now(), 'updated_at' => now(),
        ];
        DB::table('receivables')->insert($base);
        DB::table('payables')->insert($base);
        Gift::create(['user_id' => $this->admin->id, 'person_id' => $person->id, 'direction' => 'received', 'gift_type' => 'item']);
        $this->get(route('people.index'))->assertOk()->assertSee('Debitur')->assertSee('Kreditur')->assertSee('Pemberi hadiah');
        $this->get(route('people.index', ['role' => 'creditor']))->assertOk()->assertSee('Budi Baru');
        $this->get(route('people.show', $person))->assertOk()->assertSee('Riwayat hadiah');
        $this->delete(route('people.destroy', $person))->assertSessionHasErrors();
        $this->assertDatabaseHas('people', ['id' => $person->id]);

        $unused = Person::create(['name' => 'Belum Dipakai']);
        $this->delete(route('people.destroy', $unused))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('people', ['id' => $unused->id]);
    }

    public function test_gift_form_uses_the_shared_contact_and_keeps_reply_link(): void
    {
        $person = Person::create(['name' => 'Tamu']);
        $this->get(route('gifts.create'))->assertOk()->assertSee('Tamu');
        $this->post(route('gifts.store'), [
            'person_id' => $person->id, 'direction' => 'received',
            'gift_type' => 'item', 'gift_date' => '2026-12-24',
        ])->assertSessionHasNoErrors();
        $gift = Gift::sole();
        $this->assertSame($person->id, $gift->person_id);

        $this->get(route('gifts.reply.form', $gift))->assertOk()->assertSee('Tamu');
        $this->post(route('gifts.reply.store', $gift), ['gift_type' => 'item'])
            ->assertRedirect(route('people.show', $person));
        $this->assertDatabaseHas('gifts', [
            'person_id' => $person->id, 'direction' => 'given', 'reply_to_gift_id' => $gift->id,
        ]);
        $this->get(route('people.show', $person))->assertOk()->assertSee('Hadiah diterima')->assertSee('Hadiah diberikan');
    }

    public function test_existing_contact_permissions_move_to_one_iam_menu(): void
    {
        $group = DB::table('iam_groups')->insertGetId(['name' => 'Kontak Uji', 'administrator' => false]);
        $oldMenu = DB::table('iam_menus')->insertGetId(['route' => 'debitur.index', 'label' => 'Debitur', 'position' => 400]);
        $oldAction = DB::table('iam_actions')->insertGetId(['menu_id' => $oldMenu, 'code' => 'view', 'label' => 'Lihat']);
        DB::table('iam_grants')->insert(['group_id' => $group, 'action_id' => $oldAction, 'effect' => 'allow']);

        $migration = require database_path('migrations/2026_12_24_000002_merge_people_permissions.php');
        $migration->up();

        $newMenu = DB::table('iam_menus')->where('route', 'people.index')->value('id');
        $newAction = DB::table('iam_actions')->where('menu_id', $newMenu)->where('code', 'view')->value('id');
        $this->assertDatabaseHas('iam_grants', ['group_id' => $group, 'action_id' => $newAction, 'effect' => 'allow']);
        $this->assertDatabaseMissing('iam_menus', ['id' => $oldMenu]);
    }
}
