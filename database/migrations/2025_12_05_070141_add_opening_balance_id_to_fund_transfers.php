<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('fund_transfers', function (Blueprint $table) {
            $table->renameColumn('from_bank_id', 'from_opening_balance_id');
            $table->renameColumn('to_bank_id', 'to_opening_balance_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('fund_transfers', function (Blueprint $table) {
            $table->renameColumn('from_opening_balance_id', 'from_bank_id');
            $table->renameColumn('to_opening_balance_id', 'to_bank_id');
        });
    }
};
