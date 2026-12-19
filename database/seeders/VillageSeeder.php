<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Village;
use Illuminate\Support\Facades\File;

class VillageSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Kosongkan tabel dulu agar tidak duplikat (opsional)
        // Province::truncate(); 

        // 2. Buka file CSV
        $csvFile = fopen(base_path("database/csv/villages.csv"), "r");

        $firstLine = true;

        while (($data = fgetcsv($csvFile, 2000, ",")) !== FALSE) {
            // 3. Lewati baris pertama jika itu adalah Header (Judul Kolom)
            // Cek file CSV Anda, jika baris 1 adalah "id,name", biarkan kode ini.
            // 4. Masukkan ke Database
            // Pastikan urutan index $data sesuai kolom di Excel/CSV Anda
            // $data[0] = id
            // $data[1] = name
            Village::create([
                'id'   => $data[0],
                'district_id' => $data[1],
                'village_name' => $data[2],
            ]);
        }

        fclose($csvFile);
    }
}
