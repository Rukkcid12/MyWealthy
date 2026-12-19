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
        Schema::create('balances_adjustments', function (Blueprint $table) {
            $table->id();
            $table->string('user_id');
            $table->string('bank_id');
            $table->string('opening_balance_id');
            $table->string('reason');
            $table->date('adjustment_date');
            $table->decimal('amount', 15, 2);
            $table->datetime('deleted_at')->nullable()->default(NULL);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('balances_adjustments');
    }
};
