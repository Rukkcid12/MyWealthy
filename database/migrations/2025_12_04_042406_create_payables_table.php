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
        Schema::create('payables', function (Blueprint $table) {
            $table->id();
            $table->string('user_id');
            $table->string('opening_balance_id');
            $table->unsignedBigInteger('bank_id')->nullable();
            $table->string('creditor_party_id');
            $table->date('transaction_date');
            $table->decimal('loan_amount', 15, 2);
            $table->decimal('payment_amount', 15, 2);
            $table->date('due_date');
            $table->string('status');
            $table->string('comment');
            $table->dateTime('deleted_at');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payables');
    }
};
