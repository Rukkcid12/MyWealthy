<?php

namespace App\Providers;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use App\Models\Income;
use App\Models\Expense;
use App\Models\BalanceAdjustment;
use App\Models\FundTransfer;
use App\Models\OpeningBalance;
use App\Models\Payable;
use App\Models\Receivable;
use App\Models\Payment;
use App\Models\CashReceipt;
use App\Models\CashBank;
use App\Models\User;
use App\Observers\IncomeObserver;
use App\Observers\ExpenseObserver;
use App\Observers\BalanceAdjustmentObserver;
use App\Observers\FundTransferObserver;
use App\Observers\OpeningBalanceObserver;
use App\Observers\PayableObserver;
use App\Observers\ReceivableObserver;
use App\Observers\PaymentObserver;
use App\Observers\CashReceiptObserver;
use App\Observers\CashBankObserver;
use App\Observers\UserObserver;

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
        OpeningBalance::observe(OpeningBalanceObserver::class);
        Payable::observe(PayableObserver::class);
        Receivable::observe(ReceivableObserver::class);
        Payment::observe(PaymentObserver::class);
        CashReceipt::observe(CashReceiptObserver::class);
        CashBank::observe(CashBankObserver::class);
        User::observe(UserObserver::class);
        Schema::defaultStringLength(191);
    }
}
