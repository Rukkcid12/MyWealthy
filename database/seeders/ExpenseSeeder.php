<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Expense;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB; 

class ExpenseSeeder extends Seeder
{
    /**
     * Fungsi untuk mengkonversi Serial Excel Date (angka) ke format YYYY-MM-DD
     * (Ambil dari FundTransfer/Income Seeder)
     *
     * @param int|string $excelSerial
     * @return string
     */
    private function convertExcelDate($excelSerial): string
    {
        $serial = (int) $excelSerial;
        $unixTimestamp = ($serial - 25569) * 86400; 
        return Carbon::createFromTimestamp($unixTimestamp)->format('Y-m-d');
    }

    public function run(): void
    {
        // Nonaktifkan Foreign Key Checks untuk Truncate yang aman
        DB::statement('SET FOREIGN_KEY_CHECKS=0;'); 
        DB::table('expenses')->delete();
        DB::statement('ALTER TABLE expenses AUTO_INCREMENT = 1;');
        DB::statement('SET FOREIGN_KEY_CHECKS=1;'); 

        $csvFile = fopen(base_path("database/csv/Expense.csv"), "r");
        
        $firstLine = true; // Asumsi ada header, jika tidak, set ke false.

        while (($data = fgetcsv($csvFile, 2000, ",")) !== FALSE) {
            
            if ($firstLine) {
                $firstLine = false;
                continue;
            }

            // Asumsikan urutan kolom: [0]=id, [1]=user_id, [2]=opening_balance_id, [3]=expense_type_id, [4]=transaction_date, [5]=amount, [6]=description, [7]=deleted_at, [8]=...
            // Ganti 10 dengan jumlah kolom yang benar di Expense.csv Anda
            if (count($data) < 10) { 
                continue; 
            }
            
            // A. Konversi Tanggal Serial Excel (Asumsi kolom index 4)
            $excelDate = $data[4];
            try {
                $dateConverted = $this->convertExcelDate($excelDate);
            } catch (\Exception $e) {
                $dateConverted = now()->toDateString(); 
            }
            
            // B. Penanganan Nilai NULL/PristineNULL (Asumsi kolom deleted_at di index 7)
            $deletedAtRaw = trim($data[7] ?? '');
            
            // --- PERBAIKAN UTAMA: Bersihkan 'PristineNULL' dan NULL/kosong ---
            $deletedAt = null;
            $rawUpper = strtoupper($deletedAtRaw);
            if (!empty($deletedAtRaw) && $rawUpper !== 'NULL' && $rawUpper !== 'PRISTINNULL') {
                // Jika isinya benar-benar nilai (bukan kosong atau placeholder), gunakan nilai tersebut.
                $deletedAt = $deletedAtRaw; 
            }
            // --- AKHIR PERBAIKAN UTAMA ---

            // C. Penanganan kolom nullable lainnya (misal index 8)
            $bankId = trim($data[8] ?? '');


            // 4. Masukkan ke Database
            Expense::create([
                'id'                    => $data[0],
                'user_id'               => $data[1],
                'opening_balance_id'    => $data[2],
                'expense_type_id'       => $data[3],
                'transaction_date'      => $dateConverted, 
                'amount'                => $data[5],
                'description'           => $data[6],
                'deleted_at'            => $deletedAt,     // Menggunakan nilai yang sudah dibersihkan
                'bank_id'               => empty($bankId) ? null : $bankId,
                // Tambahkan kolom lain sesuai CSV Anda
            ]);
        }

        fclose($csvFile);
    }
}