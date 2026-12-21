<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class IamSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $groups = DB::table('iam_groups');
            if (! (clone $groups)->where('administrator', true)->exists()) {
                $groups->insert(['name' => 'Administrator', 'administrator' => true]);
            }
            $pos = 0;
            foreach (config('iam.menus') as $route => $definition) {
                $menu = DB::table('iam_menus')->where('route', $route);
                $pos += 10;
                $id = $menu->value('id') ?? DB::table('iam_menus')->insertGetId(['label' => $definition['label'], 'route' => $route, 'position' => $pos]);
                foreach ($definition['routes'] as $code => $routes) {
                    $key = ['menu_id' => $id, 'code' => $code];
                    if (! DB::table('iam_actions')->where($key)->exists()) {
                        DB::table('iam_actions')->insert($key + ['label' => config("iam.actions.$code")]);
                    }
                }
            }
        });
    }
}
