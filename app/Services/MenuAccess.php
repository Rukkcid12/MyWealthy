<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class MenuAccess
{
    public bool $admin = false;

    public array $menus = [];

    private array $allowed = [];

    public function __construct(User $user)
    {
        if (! $user->is_active) {
            return;
        }
        $groups = DB::table('iam_members as m')->join('iam_groups as g', 'g.id', 'm.group_id')
            ->where('m.user_id', $user->id)->where('g.active', true)->get();
        $this->admin = $groups->contains('administrator', 1);
        $permissions = DB::table('iam_actions as a')->join('iam_grants as p', 'a.id', 'p.action_id')
            ->whereIn('p.group_id', $groups->pluck('group_id'))->where('a.active', true)
            ->get()->groupBy('menu_id');
        foreach (DB::table('iam_menus')->orderBy('position')->orderBy('id')->get() as $menu) {
            $definition = config('iam.menus')[$menu->route] ?? null;
            if (! $definition) {
                continue;
            }
            $codes = $permissions->get($menu->id, collect())->pluck('code');
            if (! $this->admin && (! $menu->active || ! $codes->contains('view'))) {
                continue;
            }
            $this->menus[$menu->route] = $menu;
            foreach ($definition['routes'] as $action => $routes) {
                if ($this->admin || $codes->contains($action)) {
                    foreach ($routes as $route) {
                        $this->allowed[$route] = true;
                    }
                }
            }
        }
    }

    public function allows(?string $route): bool
    {
        return $this->admin || isset($this->allowed[$route]);
    }

    public function navigation(array $sections): array
    {
        $result = [];
        foreach ($sections as $title => $items) {
            $rows = [];
            foreach ($items as [$icon,$label,$target]) {
                if (is_array($target)) {
                    $links = array_intersect_key($this->menus, array_flip($target));
                    if (! $links) {
                        continue;
                    }
                    $target = [];
                    foreach ($links as $item) {
                        $target[$item->route] = $item->label;
                    }
                    $position = reset($links)->position;
                } else {
                    if (! isset($this->menus[$target])) {
                        continue;
                    }
                    $label = $this->menus[$target]->label;
                    $position = $this->menus[$target]->position;
                }
                $rows[] = [$icon, $label, $target, $position];
            }
            if ($rows) {
                $result[$title] = collect($rows)->sortBy(3);
            }
        }
        if ($this->admin) {
            $result['Administrasi'] = [['shield-lock', 'Hak Akses', [
                'users.index' => 'User Account', 'iam.groups' => 'User Security Group', 'iam.menus' => 'Menu Maintenance', 'iam.access' => 'Menu Access Management', 'iam.actions' => 'Action Menu Maintenance',
            ]]];
        }

        return $result;
    }
}
