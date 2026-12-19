<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

\Illuminate\Support\Facades\Artisan::command('iam:admin {email}', function () {
    $user = \App\Models\User::where('email', $this->argument('email'))->sole();
    $group = \Illuminate\Support\Facades\DB::table('iam_groups')->where('administrator', true)->sole();
    \Illuminate\Support\Facades\DB::transaction(function () use ($user, $group) {
        $user->forceFill(['is_active' => true])->save();
        \Illuminate\Support\Facades\DB::table('iam_members')->updateOrInsert(['group_id' => $group->id, 'user_id' => $user->id]);
    });
    $this->info('Administrator aktif.');
});
