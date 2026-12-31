<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class MenuAccess
{
    public bool $admin = false;

    public array $menus = [];

    private array $allowed = [];

    private array $allowedActions = [];

    public function __construct(User $user)
    {
        if (! $user->is_active) {
            return;
        }
        $groups = DB::table('iam_members as m')->join('iam_groups as g', 'g.id', 'm.group_id')
            ->where('m.user_id', $user->id)->where('g.active', true)->get();
        $this->admin = $groups->contains('administrator', 1);
        $groupRules = DB::table('iam_grants')
            ->whereIn('group_id', $groups->pluck('group_id'))
            ->get()->groupBy('action_id');
        $userRules = DB::table('iam_user_rules')
            ->where('user_id', $user->id)
            ->get()->keyBy('action_id');
        $actions = DB::table('iam_actions')->get()->groupBy('menu_id');
        foreach (DB::table('iam_menus')->orderBy('position')->orderBy('id')->get() as $menu) {
            $definition = config('iam.menus')[$menu->route] ?? null;
            if (! $definition) {
                continue;
            }
            $menuActions = $actions->get($menu->id, collect())->keyBy('code');
            $view = $menuActions->get('view');
            if (! $this->admin && (! $menu->active || ! $view || ! $this->permitted($view, $groupRules, $userRules))) {
                continue;
            }
            $this->menus[$menu->route] = $menu;
            foreach ($definition['routes'] as $action => $routes) {
                $rule = $menuActions->get($action);
                if ($this->admin || ($rule && $this->permitted($rule, $groupRules, $userRules))) {
                    $this->allowedActions[$menu->route][$action] = true;
                    foreach ($routes as $route) {
                        $this->allowed[$route] = true;
                    }
                }
            }
        }
    }

    private function permitted(object $action, $groupRules, $userRules): bool
    {
        if (! $action->active) {
            return false;
        }

        $userEffect = $userRules->get($action->id)?->effect;
        $groupEffects = $groupRules->get($action->id, collect())->pluck('effect');

        if ($userEffect === 'deny' || $groupEffects->contains('deny')) {
            return false;
        }

        return $userEffect === 'allow' || $groupEffects->contains('allow');
    }

    public function allows(?string $route): bool
    {
        return $this->admin || isset($this->allowed[$route]);
    }

    public function allowsAction(string $menuRoute, string $action): bool
    {
        return $this->admin || isset($this->allowedActions[$menuRoute][$action]);
    }

    public function navigation(array $sections): array
    {
        $result = [];
        foreach ($sections as $title => $items) {
            $rows = [];
            foreach ($items as [$icon,$label,$target]) {
                if (is_array($target)) {
                    $links = [];
                    foreach ($target as $linkLabel => $route) {
                        if (isset($this->menus[$route])) {
                            $links[$route] = $this->menus[$route];
                        } elseif ($this->admin && $route === 'users.index') {
                            $links[$route] = (object) ['route' => $route, 'label' => $linkLabel, 'position' => 0];
                        }
                    }
                    if (! $links) {
                        continue;
                    }
                    $target = [];
                    foreach ($links as $item) {
                        $target[$item->route] = $item->route === 'cashbank.index' ? 'Master Bank' : $item->label;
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
