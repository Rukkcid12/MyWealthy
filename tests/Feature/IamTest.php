<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\CashBank;
use App\Models\Expense;
use App\Models\ExpenseType;
use App\Models\OpeningBalance;
use App\Services\MenuAccess;
use Database\Seeders\IamSeeder;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

class IamTest extends TestCase
{
    private User $admin;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null, 'session.driver' => 'array', 'cache.default' => 'array', 'app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        DB::purge('sqlite');
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        $this->seed(IamSeeder::class);
        $this->admin = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'iam-test-123'])->refresh();
        $this->member = User::create(['name' => 'Member', 'email' => 'member@example.test', 'password' => 'iam-test-123'])->refresh();
        $this->artisan('iam:admin', ['email' => $this->admin->email])->assertSuccessful();
    }

    public function test_groups_combine_and_revocation_is_immediate(): void
    {
        $this->actingAs($this->admin);
        $ids = [];
        foreach (['dashboard', 'cashbank.index'] as $route) {
            $this->post('/iam/groups', ['name' => $route, 'active' => 1])->assertSessionHasNoErrors();
            $id = DB::table('iam_groups')->where('name', $route)->value('id');
            $ids[] = $id;
            $menu = DB::table('iam_menus')->where('route', $route)->value('id');
            $view = DB::table('iam_actions')->where(['menu_id' => $menu, 'code' => 'view'])->value('id');
            $this->put('/iam/access/'.$id, ['matrix' => 1, 'actions' => [$view]])->assertSessionHasNoErrors();
        }
        $this->put('/users/'.$this->member->id.'/access', ['active' => 1, 'groups' => $ids])->assertSessionHasNoErrors();
        $this->seed(IamSeeder::class);
        $this->actingAs($this->member);
        $access = new MenuAccess($this->member);
        $this->assertTrue($access->allows('dashboard'));
        $this->assertTrue($access->allows('cashbank.index'));
        $this->assertFalse($access->allows('cashbank.store'));
        $this->post('/cashbank', [])->assertForbidden();
        $this->get('/users')->assertForbidden();
        $this->get('/iam/groups')->assertForbidden();
        $this->put('/iam/access/'.$id, ['matrix' => 1])->assertForbidden();
        $this->actingAs($this->admin);
        $edit = DB::table('iam_actions')->where(['menu_id' => $menu, 'code' => 'edit'])->value('id');
        $this->put('/iam/access/'.$id, ['matrix' => 1, 'actions' => [$edit]])->assertSessionHasErrors('actions');
        $this->put('/iam/access/'.$id, ['matrix' => 1, 'actions' => [$view, $edit]])->assertRedirect();
        $this->assertTrue((new MenuAccess($this->member))->allows('cashbank.update'));
        $this->put('/iam/actions/'.$edit, ['label' => 'Ubah'])->assertRedirect();
        $this->assertFalse((new MenuAccess($this->member))->allows('cashbank.update'));
        $this->post('/iam/groups/'.$id, ['name' => 'Bank'])->assertRedirect();
        $this->assertFalse((new MenuAccess($this->member))->allows('cashbank.index'));
        $this->assertTrue((new MenuAccess($this->member))->allows('dashboard'));
    }

    public function test_admin_protection_and_disabled_account(): void
    {
        $this->actingAs($this->admin);
        $this->put('/users/'.$this->admin->id.'/access')->assertSessionHasErrors();
        $this->patch('/profile/deactivate', ['password' => 'iam-test-123'])->assertForbidden();
        $this->post('/iam/groups/1', ['name' => 'Other'])->assertForbidden();
        $this->put('/iam/access/1', ['matrix' => 1])->assertForbidden();
        $this->put('/users/'.$this->member->id.'/access')->assertRedirect();
        $this->actingAs($this->member->refresh())->get('/dashboard')->assertRedirect('/login');
        $this->post('/login', ['email' => $this->member->email, 'password' => 'iam-test-123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_registry_and_unassigned_user(): void
    {
        $seen = [];
        foreach (config('iam.menus') as $menu) {
            foreach ($menu['routes'] as $routes) {
                foreach ($routes as $route) {
                    $this->assertTrue(Route::has($route), $route);
                    $this->assertNotContains($route, $seen);
                    $seen[] = $route;
                }
            }
        }
        $this->actingAs($this->member)->get('/dashboard')->assertOk()->assertSee('Belum ada akses menu')->assertDontSee('Hak Akses');
        $this->get('/dashboard/recent-transactions')->assertForbidden();
    }

    public function test_deactivating_profile_preserves_financial_data_and_blocks_login(): void
    {
        $this->actingAs($this->member);
        $bank = CashBank::create([
            'bank_name' => 'Bank anggota', 'bank_id' => '12345',
            'user_id' => (string) $this->member->id, 'category' => 'Bank',
        ]);
        $account = OpeningBalance::create([
            'name' => 'Akun anggota', 'category' => 'Bank', 'bank_id' => $bank->id,
            'user_id' => (string) $this->member->id, 'opening_amount' => 100000,
            'current_amount' => 100000, 'effective_date' => '2026-01-01', 'notes' => '',
        ]);
        $type = ExpenseType::create(['name' => 'Kebutuhan', 'description' => 'Pengujian']);
        $expense = Expense::create([
            'user_id' => $this->member->id, 'opening_balance_id' => $account->id,
            'bank_id' => $bank->id, 'expense_type_id' => $type->id,
            'transaction_date' => '2026-01-02', 'amount' => 10000, 'description' => 'Belanja',
        ]);

        $this->assertDatabaseHas('bank_tran', ['source_table' => 'expenses', 'source_id' => $expense->id]);
        $this->get('/profile')->assertOk()->assertSee('Nonaktifkan akun')->assertDontSee('Hapus akun');
        $this->patch('/profile/deactivate', ['password' => 'salah'])
            ->assertSessionHasErrors(['password'], null, 'userDeactivation');
        $this->assertTrue((bool) $this->member->fresh()->is_active);

        $this->patch('/profile/deactivate', ['password' => 'iam-test-123'])
            ->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertFalse((bool) $this->member->fresh()->is_active);
        $this->assertDatabaseHas('cashbank', ['id' => $bank->id, 'user_id' => (string) $this->member->id]);
        $this->assertDatabaseHas('expenses', ['id' => $expense->id, 'user_id' => (string) $this->member->id]);
        $this->assertDatabaseHas('bank_tran', ['source_table' => 'expenses', 'source_id' => $expense->id]);
        $this->post('/login', ['email' => $this->member->email, 'password' => 'iam-test-123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertFalse(Route::has('profile.destroy'));
    }

    public function test_menu_switch_and_profile_protection(): void
    {
        $this->actingAs($this->admin);
        $this->post('/iam/groups', ['name' => 'Reader', 'active' => 1])->assertRedirect();
        $group = DB::table('iam_groups')->where('name', 'Reader')->value('id');
        $menu = DB::table('iam_menus')->where('route', 'dashboard')->value('id');
        $view = DB::table('iam_actions')->where('menu_id', $menu)->value('id');
        $this->put('/iam/access/'.$group, ['matrix' => 1, 'actions' => [$view]])->assertRedirect();
        $this->put('/users/'.$this->member->id.'/access', ['active' => 1, 'groups' => [$group]])->assertRedirect();
        $this->put('/iam/menus/'.$menu, ['label' => 'Ringkasan', 'position' => 1])->assertRedirect();
        $this->assertFalse((new MenuAccess($this->member))->allows('dashboard'));
        $this->assertTrue((new MenuAccess($this->admin))->allows('dashboard'));
        $this->actingAs($this->member)->get('/profile')->assertOk()
            ->assertSee('profile-console')
            ->assertSee('iam-tabs')
            ->assertSee('Informasi umum')
            ->assertSee('mwThemeSelect')
            ->assertSee('value="default"', false)
            ->assertSee('value="light"', false)
            ->assertSee('value="dark"', false)
            ->assertSee('mywealthy.theme');
        $this->patch('/profile', ['email' => $this->admin->email])->assertSessionHasErrors('email');
    }

    public function test_create_account_with_multiple_groups_and_no_profile_fields(): void
    {
        $this->actingAs($this->admin);
        $ids = [];
        foreach (['Reader', 'Operator'] as $name) {
            $this->post('/iam/groups', ['name' => $name, 'active' => 1])->assertSessionHasNoErrors();
            $ids[] = DB::table('iam_groups')->where('name', $name)->value('id');
        }
        $response = $this->post('/users', ['name' => 'New', 'email' => 'new@example.test', 'password' => 'testing123', 'password_confirmation' => 'testing123', 'active' => 0, 'groups' => $ids]);
        $account = User::where('email', 'new@example.test')->sole();
        $response->assertRedirect(route('cashbank.index', ['user_id' => $account->id]));
        $this->assertFalse((bool) $account->is_active);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('testing123', $account->password));
        $this->assertEqualsCanonicalizing($ids, DB::table('iam_members')->where('user_id', $account->id)->pluck('group_id')->all());
    }

    public function test_invalid_accounts_are_not_saved(): void
    {
        $fields = ['name' => 'New', 'email' => 'new@example.test', 'password' => 'testing123', 'password_confirmation' => 'testing123', 'active' => 1];
        $this->actingAs($this->member)->post('/users', $fields)->assertForbidden();
        $this->actingAs($this->admin);
        foreach ([
            'email' => 'ADMIN@example.test', 'password_confirmation' => 'mismatch', 'born_date' => '2999-01-01',
            'postal_code' => '123', 'village' => 123, 'groups' => [999999],
        ] as $key => $value) {
            $this->post('/users', [$key => $value] + $fields)->assertSessionHasErrors();
        }
        $this->post('/users', $fields + ['groups' => [1]])->assertSessionHasErrors('confirm_admin');
        $this->assertDatabaseCount('users', 2);
        $response = $this->post('/users', $fields);
        $created = User::where('email', $fields['email'])->sole();
        $response->assertRedirect(route('cashbank.index', ['user_id' => $created->id]));
        $this->assertFalse((new MenuAccess($created))->admin);
    }

    public function test_user_and_group_rules_follow_deny_precedence_and_view_gate(): void
    {
        $this->actingAs($this->admin)->get('/users/'.$this->member->id.'/rules')->assertOk()->assertSee('Izin khusus pengguna');
        $menu = DB::table('iam_menus')->where('route', 'cashbank.index')->value('id');
        $view = DB::table('iam_actions')->where(['menu_id' => $menu, 'code' => 'view'])->value('id');
        $create = DB::table('iam_actions')->where(['menu_id' => $menu, 'code' => 'create'])->value('id');
        $group = DB::table('iam_groups')->insertGetId(['name' => 'Operator']);
        DB::table('iam_members')->insert(['user_id' => $this->member->id, 'group_id' => $group]);
        DB::table('iam_grants')->insert([
            ['group_id' => $group, 'action_id' => $view, 'effect' => 'allow'],
            ['group_id' => $group, 'action_id' => $create, 'effect' => 'allow'],
        ]);

        $this->assertTrue((new MenuAccess($this->member))->allows('cashbank.store'));
        $this->actingAs($this->admin)->put('/users/'.$this->member->id.'/rules', [
            'rules' => [$view => 'inherit', $create => 'deny'],
        ])->assertSessionHasNoErrors();
        $this->assertFalse((new MenuAccess($this->member))->allows('cashbank.store'));

        DB::table('iam_user_rules')->where('user_id', $this->member->id)->delete();
        DB::table('iam_grants')->where(['group_id' => $group, 'action_id' => $create])->update(['effect' => 'deny']);
        $this->put('/users/'.$this->member->id.'/rules', [
            'rules' => [$view => 'inherit', $create => 'allow'],
        ])->assertSessionHasNoErrors();
        $this->assertFalse((new MenuAccess($this->member))->allows('cashbank.store'));

        DB::table('iam_grants')->where(['group_id' => $group, 'action_id' => $create])->delete();
        $this->assertTrue((new MenuAccess($this->member))->allows('cashbank.store'));
        $this->put('/iam/access/'.$group, ['matrix' => 1, 'rules' => [
            $view => 'deny', $create => 'inherit',
        ]])->assertSessionHasNoErrors();
        $this->assertFalse((new MenuAccess($this->member))->allows('cashbank.index'));
        $this->assertFalse((new MenuAccess($this->member))->allows('cashbank.store'));
        $this->actingAs($this->member)->get('/users/'.$this->member->id.'/rules')->assertForbidden();
    }

    public function test_iam_panels_render_and_scoped_rule_save_keeps_other_menus(): void
    {
        $this->actingAs($this->admin);
        foreach (['/users', '/iam/groups', '/iam/menus', '/iam/access', '/iam/actions'] as $path) {
            $this->get($path)->assertOk()->assertSee('User Access Management');
        }

        $group = DB::table('iam_groups')->insertGetId(['name' => 'Reader']);
        $dashboard = DB::table('iam_menus')->where('route', 'dashboard')->value('id');
        $cashbank = DB::table('iam_menus')->where('route', 'cashbank.index')->value('id');
        $dashboardView = DB::table('iam_actions')->where(['menu_id' => $dashboard, 'code' => 'view'])->value('id');
        $cashbankView = DB::table('iam_actions')->where(['menu_id' => $cashbank, 'code' => 'view'])->value('id');
        DB::table('iam_grants')->insert(['group_id' => $group, 'action_id' => $dashboardView, 'effect' => 'allow']);

        $this->put('/iam/access/'.$group, ['matrix' => 1, 'menu_id' => $cashbank, 'rules' => [
            $cashbankView => 'allow',
        ]])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('iam_grants', ['group_id' => $group, 'action_id' => $dashboardView, 'effect' => 'allow']);
        $this->assertDatabaseHas('iam_grants', ['group_id' => $group, 'action_id' => $cashbankView, 'effect' => 'allow']);

        DB::table('iam_user_rules')->insert(['user_id' => $this->member->id, 'action_id' => $dashboardView, 'effect' => 'allow']);
        $this->put('/users/'.$this->member->id.'/rules', ['menu_id' => $cashbank, 'rules' => [
            $cashbankView => 'deny',
        ]])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('iam_user_rules', ['user_id' => $this->member->id, 'action_id' => $dashboardView, 'effect' => 'allow']);
        $this->assertDatabaseHas('iam_user_rules', ['user_id' => $this->member->id, 'action_id' => $cashbankView, 'effect' => 'deny']);

        $this->put('/users/'.$this->member->id.'/rules', ['menu_id' => $cashbank, 'rules' => [
            $dashboardView => 'allow',
        ]])->assertSessionHasErrors('rules');
        $this->get('/iam/access?group='.$group.'&menu='.$cashbank)->assertOk()->assertSee('Menu Tree');
    }
}
