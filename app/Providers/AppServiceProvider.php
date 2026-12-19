<?php

namespace App\Providers;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use App\Models\Income;
use App\Models\Expense;
use App\Models\BalanceAdjustment;
use App\Models\FundTransfer;
use App\Observers\IncomeObserver;
use App\Observers\ExpenseObserver;
use App\Observers\BalanceAdjustmentObserver;
use App\Observers\FundTransferObserver;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Income::observe(IncomeObserver::class);
        Expense::observe(ExpenseObserver::class);
        BalanceAdjustment::observe(BalanceAdjustmentObserver::class);
        FundTransfer::observe(FundTransferObserver::class);
        Schema::defaultStringLength(191);
    }
}
