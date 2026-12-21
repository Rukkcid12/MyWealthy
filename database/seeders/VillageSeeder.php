<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VillageSeeder extends Seeder
{
    public function run(): void
    {
        $csvFile = fopen(database_path('csv/villages.csv'), 'r');

        if ($csvFile === false) {
            throw new \RuntimeException('Could not open villages.csv');
        }

        $batch = [];
        $timestamp = now();

        try {
            while (($data = fgetcsv($csvFile, 2000, ',')) !== false) {
                if (count($data) < 3) {
                    continue;
                }

                $batch[] = [
                    'id' => $data[0],
                    'district_id' => $data[1],
                    'village_name' => $data[2],
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ];

                if (count($batch) === 500) {
                    DB::table('villages')->insertOrIgnore($batch);
                    $batch = [];
                }
            }

            if ($batch !== []) {
                DB::table('villages')->insertOrIgnore($batch);
            }
        } finally {
            fclose($csvFile);
        }
    }
}
