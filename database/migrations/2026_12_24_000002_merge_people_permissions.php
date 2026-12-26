<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $oldRoutes = ['debitur.index', 'creditur.index', 'gift-people.index'];
            $oldMenus = DB::table('iam_menus')->whereIn('route', $oldRoutes)->get();
            if ($oldMenus->isEmpty()) {
                return;
            }

            $newId = DB::table('iam_menus')->where('route', 'people.index')->value('id');
            if (! $newId) {
                $newId = DB::table('iam_menus')->insertGetId([
                    'route' => 'people.index', 'label' => 'Kontak',
                    'position' => $oldMenus->min('position'), 'active' => true,
                ]);
            }
            foreach (['view', 'create', 'edit', 'delete'] as $code) {
                $newActionId = DB::table('iam_actions')->where('menu_id', $newId)->where('code', $code)->value('id');
                if (! $newActionId) {
                    $newActionId = DB::table('iam_actions')->insertGetId([
                        'menu_id' => $newId, 'code' => $code,
                        'label' => config("iam.actions.{$code}"), 'active' => true,
                    ]);
                }
                $oldActionIds = DB::table('iam_actions')->whereIn('menu_id', $oldMenus->pluck('id'))
                    ->where('code', $code)->pluck('id');
                foreach (['iam_grants' => 'group_id', 'iam_user_rules' => 'user_id'] as $table => $ownerColumn) {
                    $rules = DB::table($table)->whereIn('action_id', $oldActionIds)->get()->groupBy($ownerColumn);
                    foreach ($rules as $ownerId => $rows) {
                        $effect = $rows->contains('effect', 'deny') ? 'deny' : 'allow';
                        $key = [$ownerColumn => $ownerId, 'action_id' => $newActionId];
                        $existing = DB::table($table)->where($key)->value('effect');
                        DB::table($table)->updateOrInsert($key, ['effect' => $existing === 'deny' ? 'deny' : $effect]);
                    }
                }
            }
            DB::table('iam_menus')->whereIn('route', $oldRoutes)->delete();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Izin kontak yang sudah digabung tidak dapat dipisah ulang secara aman.');
    }
};
