<?php

namespace Database\Seeders;

use App\Models\Gift;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class GiftSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('csv/gifts.csv');

        if (!File::exists($path)) {
            $this->command->error("File gifts.csv tidak ditemukan di: {$path}");
            return;
        }

        $handle = fopen($path, 'r');
        if ($handle === false) {
            $this->command->error("Gagal membuka file: {$path}");
            return;
        }

        // =========================
        // Helpers
        // =========================
        $toNull = function ($v) {
            if ($v === null) return null;
            $v = trim((string) $v);
            if ($v === '' || strtoupper($v) === 'NULL') return null;
            return $v;
        };

        $parseDate = function ($v) use ($toNull) {
            $v = $toNull($v);
            if (!$v) return null;

            // CSV kamu: 01/10/2023 (d/m/Y)
            try {
                return Carbon::createFromFormat('d/m/Y', $v)->format('Y-m-d');
            } catch (\Throwable $e) {
                return null;
            }
        };

        // =========================
        // Read header
        // =========================
        $header = fgetcsv($handle, 0, ';');

        if ($header === false) {
            fclose($handle);
            $this->command->error("Header CSV tidak terbaca / file kosong.");
            return;
        }

        // fallback: kalau header kebaca 1 kolom tapi isinya nyatu pakai ;
        if (count($header) === 1 && isset($header[0]) && str_contains($header[0], ';')) {
            $header = explode(';', $header[0]);
        }

        // trim header
        $header = array_map(fn ($h) => trim((string) $h), $header);

        // validasi header minimal ada id
        if (!in_array('id', $header, true)) {
            fclose($handle);
            $this->command->error("Header CSV tidak memiliki kolom 'id'. Header terbaca: " . json_encode($header));
            return;
        }
        if (!in_array('person_id', $header, true)) {
            fclose($handle);
            throw new \RuntimeException('gifts.csv masih memakai gift_person_id. Gunakan person_id dari master kontak baru sebelum mengimpor hadiah.');
        }

        // =========================
        // Read rows
        // =========================
        $lineNumber = 1; // header = baris 1

        while (($row = fgetcsv($handle, 0, ';')) !== false) {
            $lineNumber++;

            // fallback: kalau row kebaca 1 kolom tapi isinya nyatu pakai ;
            if (count($row) === 1 && isset($row[0]) && str_contains($row[0], ';')) {
                $row = explode(';', $row[0]);
            }

            // skip baris kosong
            $nonEmpty = array_filter($row, fn ($v) => trim((string) $v) !== '');
            if (count($nonEmpty) === 0) {
                $this->command->warn("Baris {$lineNumber} kosong → SKIP");
                continue;
            }

            // Kalau row lebih panjang dari header (misal ada ;;;), potong
            if (count($row) > count($header)) {
                $this->command->warn("Baris {$lineNumber} kolom lebih panjang dari header → DIPOTONG. Row: " . json_encode($row));
                $row = array_slice($row, 0, count($header));
            }

            // Kalau row lebih pendek dari header, pad null
            if (count($row) < count($header)) {
                $this->command->warn("Baris {$lineNumber} kolom lebih pendek dari header → DIPAD. Row: " . json_encode($row));
                $row = array_pad($row, count($header), null);
            }

            $data = array_combine($header, $row);

            if (!$data || !isset($data['id']) || trim((string) $data['id']) === '') {
                $this->command->error("Baris {$lineNumber} ID kosong / gagal mapping → " . json_encode($row));
                continue;
            }

            try {
                Gift::updateOrCreate(
                    ['id' => (int) $data['id']],
                    [
                        'user_id'          => $toNull($data['user_id'] ?? null),
                        'person_id'        => (int) ($toNull($data['person_id'] ?? null) ?? 0),
                        'direction'        => $toNull($data['direction'] ?? null),
                        'gift_type'        => $toNull($data['gift_type'] ?? null),
                        'gift_date'        => $parseDate($data['gift_date'] ?? null),
                        'event'            => $toNull($data['event'] ?? null),
                        'note'             => $toNull($data['note'] ?? null),
                        'estimated_value'  => (int) ($toNull($data['estimated_value'] ?? 0) ?? 0),
                        'reply_to_gift_id' => $toNull($data['reply_to_gift_id'] ?? null),
                        'created_at'       => now(),
                        'updated_at'       => now(),
                    ]
                );
            } catch (\Throwable $e) {
                $this->command->error(
                    "Baris {$lineNumber} ERROR DB → {$e->getMessage()} | Data: " . json_encode($data)
                );
            }
        }

        fclose($handle);

        $this->command->info('GiftSeeder: import gifts.csv sukses.');
    }
}
