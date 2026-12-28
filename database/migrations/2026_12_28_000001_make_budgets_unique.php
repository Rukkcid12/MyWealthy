<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $duplicates = DB::table('budgets')
                ->select('user_id', 'year', 'month', 'expense_type_id')
                ->groupBy('user_id', 'year', 'month', 'expense_type_id')
                ->havingRaw('COUNT(*) > 1')
                ->get();

            foreach ($duplicates as $group) {
                $ids = DB::table('budgets')
                    ->where('user_id', $group->user_id)
                    ->where('year', $group->year)
                    ->where('month', $group->month)
                    ->where('expense_type_id', $group->expense_type_id)
                    ->orderByDesc('updated_at')
                    ->orderByDesc('id')
                    ->pluck('id')
                    ->all();

                array_shift($ids); // Pertahankan perubahan terbaru.
                if ($ids) {
                    DB::table('budgets')->whereIn('id', $ids)->delete();
                }
            }
        });

        Schema::table('budgets', function (Blueprint $table) {
            $table->dateTime('deleted_at')->nullable()->change();
            $table->unique(['user_id', 'year', 'month', 'expense_type_id'], 'budgets_owner_period_type_unique');
        });
    }

    public function down(): void
    {
        Schema::table('budgets', fn (Blueprint $table) => $table->dropUnique('budgets_owner_period_type_unique'));
    }
};
