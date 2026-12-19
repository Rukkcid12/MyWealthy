<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\OpeningBalance;
use Illuminate\Support\Facades\DB; // WAJIB: Import DB Facade
use Illuminate\Support\Carbon;

class OpeningBalanceSeeder extends Seeder
{
    // ... (Fungsi convertExcelDate di sini, tidak berubah)
    private function convertExcelDate($excelSerial): string
    {
        $serial = (int) $excelSerial;
        $unixTimestamp = ($serial - 25569) * 86400;
        return Carbon::createFromTimestamp($unixTimestamp)->format('Y-m-d');
    }
    // ...

    /**
     * Jalankan database seeder.
     */
    public function run(): void
    {
        // --- PERBAIKAN FOREIGN KEY ---
        DB::statement('SET FOREIGN_KEY_CHECKS=0;'); // Nonaktifkan pemeriksaan
        // 1. Kosongkan tabel dulu (TRUNCATE)
        OpeningBalance::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;'); // Aktifkan kembali pemeriksaan
        // --- AKHIR PERBAIKAN FOREIGN KEY ---

        // 2. Buka file CSV
        $csvFile = fopen(base_path("database/csv/OpeningBalance.csv"), "r");

        while (($data = fgetcsv($csvFile, 2000, ",")) !== FALSE) {

            if (count($data) < 11) {
                continue;
            }

            // A. Konversi Tanggal Serial Excel ($data[5] = effective_date)
            $excelDate = $data[5];
            try {
                $dateConverted = $this->convertExcelDate($excelDate);
            } catch (\Exception $e) {
                $dateConverted = now()->toDateString();
            }

            // B. Penanganan Nilai NULL/Kosong
            $notes = trim($data[6] ?? '');
            $bankId = trim($data[10] ?? '');

            // 4. Masukkan ke Database
            OpeningBalance::create([
                'id'             => $data[0],
                'name'           => $data[1],
                'category'       => $data[2],
                'opening_amount' => $data[3],
                'current_amount' => $data[4],
                'effective_date' => $dateConverted,
                'notes'          => empty($notes) ? null : $notes,
                'user_id'        => $data[9],
                'bank_id'        => empty($bankId) ? null : $bankId,
            ]);
        }

        fclose($csvFile);
    }
}
