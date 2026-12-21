<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->boolean('is_active')->default(true);
            $t->rememberToken();
            $t->timestamp('email_verified_at')->nullable();
        });
        Schema::create('iam_groups', function (Blueprint $t) {
            $t->id();
            $t->string('name', 80)->unique();
            $t->boolean('active')->default(true);
            $t->boolean('administrator')->default(false);
        });
        Schema::create('iam_members', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('group_id')->constrained('iam_groups')->cascadeOnDelete();
            $t->primary(['user_id', 'group_id']);
        });
        Schema::create('iam_menus', function (Blueprint $t) {
            $t->id();
            $t->string('route')->unique();
            $t->string('label', 80);
            $t->unsignedInteger('position');
            $t->boolean('active')->default(true);
        });
        Schema::create('iam_actions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('menu_id')->constrained('iam_menus')->cascadeOnDelete();
            $t->string('code', 32);
            $t->string('label', 60);
            $t->boolean('active')->default(true);
            $t->unique(['menu_id', 'code']);
        });
        Schema::create('iam_grants', function (Blueprint $t) {
            $t->foreignId('group_id')->constrained('iam_groups')->cascadeOnDelete();
            $t->foreignId('action_id')->constrained('iam_actions')->cascadeOnDelete();
            $t->primary(['group_id', 'action_id']);
        });
    }

    public function down(): void
    {
        foreach (['grants', 'actions', 'menus', 'members', 'groups'] as $table) {
            Schema::dropIfExists('iam_'.$table);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['is_active', 'remember_token', 'email_verified_at']));
    }
};
