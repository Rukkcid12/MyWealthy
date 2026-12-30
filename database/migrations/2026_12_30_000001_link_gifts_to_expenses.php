<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gifts', function (Blueprint $table) {
            $table->foreignId('expense_id')->nullable()->after('person_id')
                ->constrained('expenses')->nullOnDelete();
            $table->dateTime('closed_at')->nullable()->after('expense_id');
            $table->index(['direction', 'expense_id']);
        });
    }

    public function down(): void
    {
        Schema::table('gifts', function (Blueprint $table) {
            $table->dropIndex(['direction', 'expense_id']);
            $table->dropConstrainedForeignId('expense_id');
            $table->dropColumn('closed_at');
        });
    }
};
