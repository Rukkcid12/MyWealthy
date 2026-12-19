<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->unsignedBigInteger('opening_balance_id')->nullable()->after('payable_id');

            // jika kamu ingin relasi
            $table->foreign('opening_balance_id')
                ->references('id')->on('opening_balances')
                ->cascadeOnDelete();
        });
    }

    public function down()
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn('opening_balance_id');
        });
    }
};
