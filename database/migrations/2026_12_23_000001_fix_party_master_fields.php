<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['debiturs', 'crediturs'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('email')->nullable()->change();
                $table->string('phone', 50)->nullable()->change();
                $table->string('relation')->nullable()->change();
                $table->string('notes')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        // Existing optional values cannot safely be made required again.
    }
};
