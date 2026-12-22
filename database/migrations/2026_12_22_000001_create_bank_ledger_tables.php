<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_tran', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('opening_balance_id');
            $table->unsignedBigInteger('bank_id');
            $table->string('bank_name');
            $table->string('account_number', 50)->default('');
            $table->unsignedBigInteger('user_id');
            $table->string('owner_name');
            $table->string('transaction_type', 2);
            $table->decimal('nominal', 18, 2); // Signed: debit/keluar negatif, kredit/masuk positif.
            $table->date('transaction_date');
            $table->dateTime('entry_at');
            $table->text('description');
            $table->string('source_table', 40);
            $table->unsignedBigInteger('source_id');
            $table->string('leg', 8)->default('main');
            $table->string('source_key', 80);
            $table->timestamps();

            $table->unique(['opening_balance_id', 'source_key'], 'bank_tran_source_unique');
            $table->index(['bank_id', 'transaction_date'], 'bank_tran_bank_date_idx');
            $table->index(['user_id', 'transaction_date'], 'bank_tran_owner_date_idx');
        });

        Schema::create('bank_balance', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('opening_balance_id');
            $table->unsignedBigInteger('bank_id');
            $table->string('bank_name');
            $table->string('account_number', 50)->default('');
            $table->unsignedBigInteger('user_id');
            $table->string('owner_name');
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->decimal('opening_amount', 18, 2);
            $table->decimal('incoming_amount', 18, 2);
            $table->decimal('outgoing_amount', 18, 2);
            $table->decimal('closing_amount', 18, 2);
            $table->timestamps();

            $table->unique(['opening_balance_id', 'year', 'month'], 'bank_balance_month_unique');
            $table->index(['bank_id', 'year', 'month'], 'bank_balance_bank_month_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_balance');
        Schema::dropIfExists('bank_tran');
    }
};
