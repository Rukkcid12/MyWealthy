<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\FundTransfer;
use Illuminate\Support\Carbon; // Digunakan untuk penanganan tanggal

class FundTransferSeeder extends Seeder
{
    /**
     * Fungsi untuk mengkonversi Serial Excel Date (angka) ke format YYYY-MM-DD
     *
     * @param int|string $excelSerial
     * @return string
     */
    private function convertExcelDate($excelSerial): string
    {
        // Pastikan input adalah angka integer
        $serial = (int) $excelSerial;

        // 25569 = jumlah hari dari 1 Jan 1900 hingga 1 Jan 1970 (UNIX Epoch)
        // 86400 = detik dalam sehari
        $unixTimestamp = ($serial - 25569) * 86400; 

        // Gunakan Carbon untuk membuat objek tanggal dari timestamp, lalu format.
        return Carbon::createFromTimestamp($unixTimestamp)->format('Y-m-d');
    }

    /**
     * Jalankan database seeder.
     */
    public function run(): void
    {
        // 1. Kosongkan tabel dulu agar tidak duplikat
        FundTransfer::truncate(); 

        // 2. Buka file CSV
        // PASTIKAN FILE BERADA DI database/csv/FundTransfer.csv
        $csvFile = fopen(base_path("database/csv/FundTransfer.csv"), "r");

        // Loop melalui setiap baris data
        while (($data = fgetcsv($csvFile, 2000, ",")) !== FALSE) {
            
            // Verifikasi: Pastikan baris data lengkap (7 kolom)
            if (count($data) < 7) {
                continue; 
            }
            
            // --- Pemrosesan Data ---

            // A. Konversi Tanggal Serial Excel ($data[5])
            $excelDate = $data[5];
            try {
                // Konversi tanggal serial Excel (misalnya 45905) menjadi '2025-01-16'
                $dateConverted = $this->convertExcelDate($excelDate);
            } catch (\Exception $e) {
                // Fallback jika konversi gagal
                $dateConverted = now()->toDateString(); 
            }
            
            // B. Penanganan Deskripsi Kosong ($data[6])
            $description = trim($data[6] ?? '');
            if (empty($description) || strtoupper($description) === 'NULL') {
                $description = 'Tidak ada keterangan';
            }

            // 3. Masukkan ke Database
            // [0]=id, [1]=user_id, [2]=from_ob_id, [3]=to_ob_id, [4]=amount, [5]=transaction_date, [6]=description
            FundTransfer::create([
                'id'                        => $data[0],
                'user_id'                   => $data[1],
                'from_opening_balance_id'   => $data[2],
                'to_opening_balance_id'     => $data[3],
                'amount'                    => $data[4],
                'transaction_date'          => $dateConverted, 
                'description'               => $description,
            ]);
        }

        fclose($csvFile);
    }
}