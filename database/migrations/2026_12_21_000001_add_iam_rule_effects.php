<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('iam_grants', function (Blueprint $table) {
            $table->string('effect', 8)->default('allow');
        });

        Schema::create('iam_user_rules', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('action_id')->constrained('iam_actions')->cascadeOnDelete();
            $table->string('effect', 8);
            $table->primary(['user_id', 'action_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iam_user_rules');
        Schema::table('iam_grants', fn (Blueprint $table) => $table->dropColumn('effect'));
    }
};
