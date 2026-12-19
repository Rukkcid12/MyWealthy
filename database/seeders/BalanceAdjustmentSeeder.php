<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\BalanceAdjustment;
use Illuminate\Support\Facades\DB; // WAJIB: Import DB Facade
use Illuminate\Support\Carbon;

class BalanceAdjustmentSeeder extends Seeder
{
    // ... (Fungsi convertExcelDate di sini, tidak berubah)
    private function convertExcelDate($excelSerial): string
    {
        $serial = (int) $excelSerial;
        $unixTimestamp = ($serial - 25569) * 86400;
        return Carbon::createFromTimestamp($unixTimestamp)->format('Y-m-d');
    }

    /**
     * Jalankan database seeder.
     */
    public function run(): void
    {
        // --- PERBAIKAN FOREIGN KEY ---
        // Nonaktifkan pemeriksaan
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        // 1. Kosongkan tabel dulu agar tidak duplikat (opsional)
        BalanceAdjustment::truncate();
        // Aktifkan kembali pemeriksaan
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        // --- AKHIR PERBAIKAN FOREIGN KEY ---

        // 2. Buka file CSV
        $csvFile = fopen(base_path("database/csv/BalanceAdjustment.csv"), "r");

        while (($data = fgetcsv($csvFile, 2000, ",")) !== FALSE) {
            // 3. Lewati baris pertama jika itu adalah Header (Judul Kolom)
            // Cek file CSV Anda, jika baris 1 adalah "id,name", biarkan kode ini.

            if (count($data) < 11) {
                continue;
            }

            // A. Konversi Tanggal Serial Excel ($data[5] = adjustment_date)
            $excelDate = $data[5];
            try {
                $dateConverted = $this->convertExcelDate($excelDate);
            } catch (\Exception $e) {
                $dateConverted = now()->toDateString();
            }
            // 4. Masukkan ke Database
            // Pastikan urutan index $data sesuai kolom di Excel/CSV Anda
            // $data[0] = id
            // $data[1] = name
            BalanceAdjustment::create([
                'id'                    => $data[0],
                'user_id'               => $data[1],
                'bank_id'               => $data[2],
                'opening_balance_id'    => $data[3],
                'reason'                => $data[4],
                'adjustment_date'       => $dateConverted,
                'amount'                => $data[6],
                'direction'             => $data[10],
            ]);
        }

        fclose($csvFile);
    }
}
