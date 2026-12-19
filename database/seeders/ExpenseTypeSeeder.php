<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ExpenseType;
use Illuminate\Support\Facades\File;

class ExpenseTypeSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Kosongkan tabel dulu agar tidak duplikat (opsional)
        // ExpenseType::truncate(); 

        // 2. Buka file CSV
        $csvFile = fopen(base_path("database/csv/ExpenseType.csv"), "r");

        $firstLine = true;

        while (($data = fgetcsv($csvFile, 2000, ",")) !== FALSE) {
            // 3. Lewati baris pertama jika itu adalah Header (Judul Kolom)
            // Cek file CSV Anda, jika baris 1 adalah "id,name", biarkan kode ini.
            // 4. Masukkan ke Database
            // Pastikan urutan index $data sesuai kolom di Excel/CSV Anda
            // $data[0] = id
            // $data[1] = name
            ExpenseType::create([
                'id'   => $data[0],
                'name' => $data[1],
                'description' => $data[2],
            ]);
        }

        fclose($csvFile);
    }
}

