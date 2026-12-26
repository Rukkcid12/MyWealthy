<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Panggil seeder lain di sini
        $this->call([
            UsersSeeder::class,
            PeopleSeeder::class,
            DistrictSeeder::class,
            ExpenseTypeSeeder::class,
            IncomeTypeSeeder::class,
            ProvinceSeeder::class,
            RegencySeeder::class,
            CashBankSeeder::class,
            OpeningBalanceSeeder::class,
            BalanceAdjustmentSeeder::class,
            FundTransferSeeder::class,
            IncomeSeeder::class,
            ExpenseSeeder::class,
            // Tambahkan seeder lain jika ada
        ]);
    }
}
