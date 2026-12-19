<?php

namespace Tests\Feature;

use App\Models\User;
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
        $this->delete('/profile')->assertForbidden();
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
        $this->actingAs($this->member)->patch('/profile', ['email' => $this->admin->email])->assertSessionHasErrors('email');
    }
}
