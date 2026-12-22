<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class IamController extends Controller
{
    public function index(Request $request)
    {
        $page = $request->route()->getName();
        $groups = DB::table('iam_groups')->orderByDesc('administrator')->orderBy('name')->get();
        $members = DB::table('iam_members')->get();
        $menus = DB::table('iam_menus')->orderBy('position')->orderBy('id')->get();
        $selectedMenu = $menus->firstWhere('id', $request->integer('menu')) ?? $menus->first();
        $actions = DB::table('iam_actions')->get()->groupBy('menu_id');
        $group = $groups->firstWhere('id', $request->integer('group')) ?? $groups->firstWhere('administrator', 0) ?? $groups->first();
        $grants = DB::table('iam_grants')->where('group_id', $group?->id)->pluck('effect', 'action_id');
        $search = trim((string) $request->query('q', ''));
        $userCount = User::count();
        $users = User::query()->withCount('cashBanks')
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            }))
            ->orderBy('name')->paginate(20);

        return view('iam.index', compact('page', 'groups', 'members', 'menus', 'selectedMenu', 'actions', 'group', 'grants', 'users', 'userCount'));
    }

    public function userRules(Request $request, User $user)
    {
        $menus = DB::table('iam_menus')->orderBy('position')->orderBy('id')->get();
        $selectedMenu = $menus->firstWhere('id', $request->integer('menu')) ?? $menus->first();
        $actions = DB::table('iam_actions')->get()->groupBy('menu_id');
        $rules = DB::table('iam_user_rules')->where('user_id', $user->id)->pluck('effect', 'action_id');
        $groups = DB::table('iam_groups as g')->join('iam_members as m', 'm.group_id', '=', 'g.id')
            ->where('m.user_id', $user->id)->pluck('g.name');

        return view('iam.user-rules', compact('user', 'menus', 'selectedMenu', 'actions', 'rules', 'groups'));
    }

    public function saveUserRules(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->withErrors('Anda tidak dapat mengubah akses sendiri.');
        }

        $data = $request->validate([
            'rules' => ['required', 'array'],
            'rules.*' => [Rule::in(['inherit', 'allow', 'deny'])],
            'menu_id' => ['nullable', 'integer', 'exists:iam_menus,id'],
        ]);
        $menuId = $data['menu_id'] ?? null;
        $validIds = DB::table('iam_actions')->when($menuId, fn ($query) => $query->where('menu_id', $menuId))
            ->pluck('id')->map(fn ($id) => (string) $id)->all();
        if (array_diff(array_keys($data['rules']), $validIds)) {
            throw ValidationException::withMessages(['rules' => 'Aksi tidak dikenal.']);
        }

        DB::transaction(function () use ($user, $data, $validIds, $menuId) {
            DB::table('iam_user_rules')->where('user_id', $user->id)
                ->when($menuId, fn ($query) => $query->whereIn('action_id', $validIds))->delete();
            foreach ($data['rules'] as $actionId => $effect) {
                if ($effect !== 'inherit') {
                    DB::table('iam_user_rules')->insert([
                        'user_id' => $user->id,
                        'action_id' => $actionId,
                        'effect' => $effect,
                    ]);
                }
            }
        });

        return redirect()->route('iam.user-rules', ['user' => $user, 'menu' => $menuId])
            ->with('success', 'Aturan khusus pengguna disimpan.');
    }

    public function membership(Request $request, User $user)
    {
        $data = $request->validate(['groups' => 'array', 'groups.*' => 'integer|distinct|exists:iam_groups,id']);
        if ($user->is($request->user())) {
            return back()->withErrors('Anda tidak dapat mengubah akses sendiri.');
        }
        DB::transaction(function () use ($request, $user, $data) {
            // Serialize membership changes and recheck the actor after acquiring the lock.
            $admin = DB::table('iam_groups')->where('administrator', true)->lockForUpdate()->sole();
            abort_unless(DB::table('iam_members')->where('group_id', $admin->id)
                ->where('user_id', $request->user()->id)->exists(), 403);
            $target = User::lockForUpdate()->findOrFail($user->id);
            $target->is_active = $request->boolean('active');
            if (! $target->is_active) {
                $target->setRememberToken(null);
            }
            $target->save();
            DB::table('iam_members')->where('user_id', $user->id)->delete();
            foreach ($data['groups'] ?? [] as $id) {
                DB::table('iam_members')->insert(['user_id' => $user->id, 'group_id' => $id]);
            }
        });

        return back()->with('success', 'Akses akun diperbarui.');
    }

    public function group(Request $request, ?int $id = null)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80', Rule::unique('iam_groups')->ignore($id)]]);
        $data['active'] = $request->boolean('active');
        if ($id !== null) {
            $row = DB::table('iam_groups')->where('id', $id)->where('administrator', false);
            abort_unless($row->exists(), 403);
            $row->update($data);
        } else {
            $id = DB::table('iam_groups')->insertGetId($data);
        }

        return back()->with('success', 'Grup disimpan.');
    }

    public function catalog(Request $request, int $id)
    {
        $menu = $request->routeIs('iam.menus.update');
        $table = $menu ? 'iam_menus' : 'iam_actions';
        $row = DB::table($table)->find($id);
        abort_unless($row, 404);
        $rules = ['label' => 'required|string|max:60'];
        if ($menu) {
            $rules['position'] = 'required|integer|min:0|max:9999';
        }
        $data = $request->validate($rules);
        $data['active'] = ! $menu && $row->code === 'view' ? true : $request->boolean('active');
        DB::table($table)->where('id', $id)->update($data);

        return back()->with('success', 'Pengaturan disimpan.');
    }

    public function grants(Request $request, int $id)
    {
        $data = $request->validate([
            'actions' => 'array', 'actions.*' => 'integer|distinct|exists:iam_actions,id',
            'rules' => 'array', 'rules.*' => [Rule::in(['inherit', 'allow', 'deny'])],
            'matrix' => 'required|accepted',
            'menu_id' => 'nullable|integer|exists:iam_menus,id',
        ]);
        $menuId = $data['menu_id'] ?? null;
        $rules = isset($data['rules'])
            ? array_filter($data['rules'], fn ($effect) => $effect !== 'inherit')
            : array_fill_keys($data['actions'] ?? [], 'allow');
        $validIds = DB::table('iam_actions')->when($menuId, fn ($query) => $query->where('menu_id', $menuId))
            ->pluck('id')->map(fn ($actionId) => (string) $actionId)->all();
        if (array_diff(array_keys($rules), $validIds)) {
            throw ValidationException::withMessages(['rules' => 'Aksi tidak dikenal.']);
        }
        DB::transaction(function () use ($id, $rules, $menuId, $validIds) {
            $group = DB::table('iam_groups')->where('id', $id)->lockForUpdate()->first();
            abort_unless($group && ! $group->administrator, 403);
            $byMenu = DB::table('iam_actions')->whereIn('id', array_keys($rules))->get()->groupBy('menu_id');
            foreach ($byMenu as $list) {
                $hasAllow = $list->contains(fn ($action) => $action->code !== 'view' && $rules[$action->id] === 'allow');
                $view = $list->firstWhere('code', 'view')
                    ?? DB::table('iam_actions')->where('menu_id', $list->first()->menu_id)->where('code', 'view')->first();
                if ($hasAllow && (! $view || ($rules[$view->id] ?? null) !== 'allow')) {
                    throw ValidationException::withMessages(['actions' => 'Centang Lihat untuk setiap menu yang memiliki izin lain.']);
                }
            }
            DB::table('iam_grants')->where('group_id', $id)
                ->when($menuId, fn ($query) => $query->whereIn('action_id', $validIds))->delete();
            foreach ($rules as $action => $effect) {
                DB::table('iam_grants')->insert(['group_id' => $id, 'action_id' => $action, 'effect' => $effect]);
            }
        });

        return redirect()->route('iam.access', ['group' => $id, 'menu' => $menuId])->with('success', 'Izin grup disimpan.');
    }
}
