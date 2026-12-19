<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Income;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB; 

class IncomeSeeder extends Seeder
{
    private function convertExcelDate($excelSerial): string
    {
        $serial = (int) $excelSerial;
        $unixTimestamp = ($serial - 25569) * 86400; 
        return Carbon::createFromTimestamp($unixTimestamp)->format('Y-m-d');
    }

    public function run(): void
    {
        // --- PERBAIKAN STABILITAS SEEDING ---
        DB::statement('SET FOREIGN_KEY_CHECKS=0;'); 
        DB::table('incomes')->delete();
        DB::statement('ALTER TABLE incomes AUTO_INCREMENT = 1;');
        DB::statement('SET FOREIGN_KEY_CHECKS=1;'); 
        // --- AKHIR PERBAIKAN STABILITAS SEEDING ---


        $csvFile = fopen(base_path("database/csv/Income.csv"), "r");
        $rowCount = 0; 
        $firstLine = false; 
        // JUMLAH KOLOM YANG DIHARAPKAN: 11 (Index 0 sampai 10)
        $expectedColumnCount = 11;

        while (($data = fgetcsv($csvFile, 2000, ",")) !== FALSE) {
            $rowCount++; 
            
            // DEBUG: Cek Data Mentah
            // dump("--- DEBUG: Baris {$rowCount} ---");
            // dump("Data Mentah CSV:", $data); 

            if ($firstLine) {
                $firstLine = false;
                continue;
            }

            // --- PERBAIKAN 1: Koreksi Jumlah Kolom ---
            if (count($data) < $expectedColumnCount) {
                // dump("ERROR: Baris dilompati karena kurang dari {$expectedColumnCount} kolom.");
                continue; 
            }
            
            // A. Konversi Tanggal Serial Excel ($data[4] = transaction_date)
            $excelDate = $data[4];
            try {
                $dateConverted = $this->convertExcelDate($excelDate);
            } catch (\Exception $e) {
                $dateConverted = now()->toDateString(); 
            }
            
            // B. Penanganan Nilai NULL
            $deletedAtRaw = trim($data[9] ?? '');
            $deletedAt = (empty($deletedAtRaw) || strtoupper($deletedAtRaw) === 'NULL') ? null : $deletedAtRaw;
            
            $bankId = trim($data[10] ?? '');
            
            // phone ($data[11]) Dihapus dari sini karena tidak ada di CSV
            
            // 4. Masukkan ke Database
            Income::create([
                'id'                    => $data[0],
                'user_id'               => $data[1],
                'opening_balance_id'    => $data[2],
                'income_type_id'        => $data[3],
                'transaction_date'      => $dateConverted, 
                'amount'                => $data[5],
                'description'           => $data[6],
                'deleted_at'            => $deletedAt,     
                'bank_id'               => empty($bankId) ? null : $bankId,
                // 'phone' - DIHAPUS KARENA TIDAK ADA DI CSV
            ]);
            
            // dump("SUKSES: Data Income ID {$data[0]} berhasil dimasukkan.");
        }

        fclose($csvFile);
    }
}