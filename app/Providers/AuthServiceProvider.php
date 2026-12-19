<?php

namespace App\Providers;

use App\Models\Income;
use App\Models\ExpenseType;
// --- TAMBAHKAN INI ---
use App\Models\Expense; 
use App\Policies\IncomePolicy;
use App\Policies\ExpenseTypePolicy;
// --- TAMBAHKAN INI ---
use App\Policies\ExpensePolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Income::class => IncomePolicy::class,
        ExpenseType::class => ExpenseTypePolicy::class,
        // --- TAMBAHKAN BARIS INI UNTUK MENDAFTARKAN POLICY PENGELUARAN ---
        Expense::class => ExpensePolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();
    }
}