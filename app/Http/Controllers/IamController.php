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
        $actions = DB::table('iam_actions')->get()->groupBy('menu_id');
        $group = $groups->firstWhere('id', $request->integer('group')) ?? $groups->firstWhere('administrator', 0) ?? $groups->first();
        $grants = DB::table('iam_grants')->where('group_id', $group?->id)->pluck('action_id');
        $users = User::orderBy('name')->paginate(20);

        return view('iam.index', compact('page', 'groups', 'members', 'menus', 'actions', 'group', 'grants', 'users'));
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
        $data = $request->validate(['actions' => 'array', 'actions.*' => 'integer|distinct|exists:iam_actions,id', 'matrix' => 'required|accepted']);
        $ids = $data['actions'] ?? [];
        DB::transaction(function () use ($id, $ids) {
            $group = DB::table('iam_groups')->where('id', $id)->lockForUpdate()->first();
            abort_unless($group && ! $group->administrator, 403);
            $byMenu = DB::table('iam_actions')->whereIn('id', $ids)->get()->groupBy('menu_id');
            foreach ($byMenu as $list) {
                if (! $list->contains('code', 'view')) {
                    throw ValidationException::withMessages(['actions' => 'Centang Lihat untuk setiap menu yang memiliki izin lain.']);
                }
            }
            DB::table('iam_grants')->where('group_id', $id)->delete();
            foreach ($ids as $action) {
                DB::table('iam_grants')->insert(['group_id' => $id, 'action_id' => $action]);
            }
        });

        return redirect()->route('iam.access', ['group' => $id])->with('success', 'Izin grup disimpan.');
    }
}
