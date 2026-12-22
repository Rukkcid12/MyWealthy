<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('receivables', function (Blueprint $table) {
            $table->dateTime('deleted_at')->nullable()->change();
        });
        Schema::table('payables', function (Blueprint $table) {
            $table->dateTime('deleted_at')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Active records need NULL in deleted_at; restoring NOT NULL would discard that state.
    }
};
