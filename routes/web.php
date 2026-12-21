<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

// Controllers
use App\Http\Controllers\UserController;
use App\Http\Controllers\IamController;
use App\Http\Middleware\CheckMenu;

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;

use App\Http\Controllers\OpeningBalanceController;
use App\Http\Controllers\BalanceAdjustmentController;

use App\Http\Controllers\CrediturController;
use App\Http\Controllers\DebiturController;
use App\Http\Controllers\CashBankController;

use App\Http\Controllers\IncomeTypeController;
use App\Http\Controllers\IncomeController;

use App\Http\Controllers\ExpenseTypeController;
use App\Http\Controllers\ExpenseController;

use App\Http\Controllers\FundTransferController;

use App\Http\Controllers\ReceivableController;
use App\Http\Controllers\PayableController;

use App\Http\Controllers\CashReceiptController;

use App\Http\Controllers\BudgetController;

use App\Http\Controllers\GiftController;
use App\Http\Controllers\GiftPersonController;

use App\Http\Controllers\ReportController;
use App\Http\Controllers\AccountMutationController;
use App\Http\Controllers\PaymentController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Root: jika sudah login -> dashboard, jika belum -> welcome
Route::get('/', function () {
    return Auth::check() ? to_route('dashboard') : view('auth.login');
})->name('home');

Route::middleware(['auth', 'verified', CheckMenu::class])->group(function () {

    /*
    |-------------------------
    | Dashboard
    |-------------------------
    */
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/recent-transactions', [DashboardController::class, 'recentTransactions'])
        ->name('dashboard.recent-transactions');

    /*
    |-------------------------
    | Pindah Dana
    |-------------------------
    | Gunakan resource saja (hindari duplikasi create/store).
    */
    Route::resource('pindah-dana', FundTransferController::class)
        ->only(['index', 'create', 'store', 'update', 'destroy']);
    Route::get('/pindah-dana/history', [FundTransferController::class, 'history'])
        ->name('pindah-dana.history');

    /*
    |-------------------------
    | Anggaran
    |-------------------------
    */
    Route::get('/anggaran', [BudgetController::class, 'index'])->name('anggaran.index');
    Route::post('/anggaran', [BudgetController::class, 'store'])->name('anggaran.store');
    
    /*
    |-------------------------
    | Gift
    |-------------------------
    */
    Route::middleware(['auth'])->group(function () {
    Route::resource('gift-people', GiftPersonController::class);

    Route::get('/gifts', [GiftController::class, 'index'])->name('gifts.index');
    Route::get('/gifts/create', [GiftController::class, 'create'])->name('gifts.create');
    Route::post('/gifts', [GiftController::class, 'store'])->name('gifts.store');
    Route::get('/gifts/{gift}/edit', [GiftController::class, 'edit'])->name('gifts.edit');
    Route::put('/gifts/{gift}', [GiftController::class, 'update'])->name('gifts.update');
    Route::delete('/gifts/{gift}', [GiftController::class, 'destroy'])->name('gifts.destroy');

    // Balas
    Route::get('/gifts/{gift}/reply', [\App\Http\Controllers\GiftController::class, 'replyForm'])
    ->name('gifts.reply.form');

    Route::post('/gifts/{gift}/reply', [\App\Http\Controllers\GiftController::class, 'replyStore'])
    ->name('gifts.reply.store');
    });

    /*
    |-------------------------
    | Saldo
    |-------------------------
    */
    Route::prefix('saldo')->name('saldo.')->group(function () {
        // Saldo Awal
        Route::resource('awal', OpeningBalanceController::class)->only(['index', 'store']);
        Route::get('awal/table', [OpeningBalanceController::class, 'table'])->name('awal.table');

        // Penyesuaian Saldo
        Route::get('/penyesuaian', [BalanceAdjustmentController::class, 'index'])->name('penyesuaian.index');
        Route::post('/penyesuaian', [BalanceAdjustmentController::class, 'store'])->name('penyesuaian.store');
        Route::get('/penyesuaian/history-all', [BalanceAdjustmentController::class, 'historyAll'])->name('penyesuaian.history-all');
    });

    /*
    |-------------------------
    | Cash Bank
    |-------------------------
    */
    Route::resource('cashbank', CashBankController::class)
        ->except(['create', 'edit', 'show']);

    /*
    |-------------------------
    | Creditur
    |-------------------------
    */
    Route::resource('creditur', CrediturController::class)
        ->except(['create', 'edit', 'show']);

    /*
    |-------------------------
    | Debitur
    |-------------------------
    */
    Route::resource('debitur', DebiturController::class)
        ->except(['create', 'edit', 'show']);

    /*
    |-------------------------
    | Pemasukan
    |-------------------------
    */
    Route::prefix('pemasukan')->name('pemasukan.')->group(function () {
        // Jenis Pemasukan
        Route::resource('jenis', IncomeTypeController::class)
            ->parameters(['jenis' => 'income_type'])
            ->except(['create', 'edit', 'show']);

        // Transaksi Pemasukan
        Route::resource('transaksi', IncomeController::class)
            ->parameters(['transaksi' => 'income'])
            ->except(['create', 'edit', 'show']);
    });

    /*
    |-------------------------
    | Pengeluaran
    |-------------------------
    */
    Route::prefix('pengeluaran')->name('pengeluaran.')->group(function () {
        // Jenis Pengeluaran
        Route::resource('jenis', ExpenseTypeController::class)
            ->parameters(['jenis' => 'expenseType'])
            ->except(['create', 'edit', 'show']);

        // Transaksi Pengeluaran (custom controller group)
        Route::controller(ExpenseController::class)
            ->prefix('transaksi')->name('transaksi.')
            ->group(function () {
                Route::get('/',  'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::put('/{expense}', 'update')->name('update');
                Route::delete('/{expense}', 'destroy')->name('destroy');
            });
    });

    /*
    |-------------------------
    | Hutang / Piutang (hp)
    |-------------------------
    */
    Route::prefix('hp')->name('hp.')->group(function () {
        // Hutang
        Route::get('/hutang', [PayableController::class, 'index'])->name('payables.index');
        Route::post('/hutang', [PayableController::class, 'store'])->name('payables.store');
        Route::post('/hutang/{payable}/pembayaran', [PayableController::class, 'pay'])->name('payables.pay');
        Route::put('/hutang/{payable}/duedate', [PayableController::class, 'updateDueDate'])->name('payables.updateDue');
        Route::put('/hutang/{payable}', [PayableController::class, 'update'])->name('payables.update');
        Route::delete('/hutang/{payable}', [PayableController::class, 'destroy'])->name('payables.destroy');

        // Piutang
        Route::get('/piutang', [ReceivableController::class, 'index'])->name('receivables.index');
        Route::post('/piutang', [ReceivableController::class, 'store'])->name('receivables.store');
        Route::post('/piutang/{receivable}/pembayaran', [ReceivableController::class, 'pay'])->name('receivables.pay');
        Route::put('/piutang/{receivable}/duedate', [ReceivableController::class, 'updateDueDate'])->name('receivables.updateDue');
        Route::put('/piutang/{receivable}', [ReceivableController::class, 'update'])->name('receivables.update');
        Route::delete('/piutang/{receivable}', [ReceivableController::class, 'destroy'])->name('receivables.destroy');
    });

    /*
    |-------------------------
    | Pembayaran Hutang / Piutang (hp)
    |-------------------------
    */

    Route::resource('cash-receipts', CashReceiptController::class)
        ->except(['show']);

    Route::resource('payment', PaymentController::class)
        ->except(['show']);

    /*
    |-------------------------
    | Profil
    |-------------------------
    */
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    /*
    |-------------------------
    | User
    |-------------------------
    */
    Route::get('/users', [IamController::class, 'index'])->name('users.index');
    Route::resource('users', UserController::class)->only(['create','store','edit','update']);
    Route::put('/users/{user}/access', [IamController::class,'membership'])->name('iam.membership');
    Route::get('/users/{user}/rules', [IamController::class, 'userRules'])->name('iam.user-rules');
    Route::put('/users/{user}/rules', [IamController::class, 'saveUserRules'])->name('iam.user-rules.update');
    Route::prefix('iam')->name('iam.')->controller(IamController::class)->group(function(){
        foreach(['groups','menus','access','actions'] as $page){
            Route::get($page,'index')->name($page);
        }
        Route::post('groups/{id?}','group')->whereNumber('id')->name('groups.save');
        Route::put('menus/{id}','catalog')->whereNumber('id')->name('menus.update');
        Route::put('actions/{id}','catalog')->whereNumber('id')->name('actions.update');
        Route::put('access/{id}','grants')->whereNumber('id')->name('access.update');
    });

    // Route API Wilayah (Untuk Dropdown)
    Route::get('/get-regencies/{province_id}', [UserController::class, 'getRegencies']);
    Route::get('/get-districts/{regency_id}', [UserController::class, 'getDistricts']);
    Route::get('/get-villages/{district_id}', [UserController::class, 'getVillages']);

    /*
    |-------------------------
    | Report → Mutasi per Akun
    |-------------------------
    */
    Route::get('/reports/account-mutation', [AccountMutationController::class, 'index'])
        ->name('reports.account-mutation');

    Route::get('/reports/account-mutation/export', [AccountMutationController::class, 'export'])
        ->name('reports.account-mutation.export');

    /*
    |-------------------------
    | Report → Pengeluaran dan Pemasukan
    |-------------------------
    */
    Route::get('/reports/expenses', [ReportController::class, 'expenses'])
        ->name('reports.expenses');

    Route::get('/reports/incomes', [ReportController::class, 'incomes'])
        ->name('reports.incomes');
    /*
    |-------------------------
    | Utilitas (opsional)
    |-------------------------
    */
    Route::get('/clear-cache', function () {
        Cache::flush();
        return 'Cache berhasil dihapus!';
    });

    // Sinkronisasi saldo (sementara)
    Route::get('/fix-balances', function () {
        $balances = \App\Models\OpeningBalance::all();
        foreach ($balances as $balance) {
            $balance->recalcAndPersist();
        }
        return 'Semua saldo berhasil disinkronkan!';
    });
});

// Auth routes (Breeze/Fortify/Jetstream)
require __DIR__ . '/auth.php';

// Fallback
Route::fallback(function () {
    return redirect()->route('dashboard');
});
