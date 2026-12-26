<?php

namespace Database\Seeders;

use App\Models\Person;
use Illuminate\Database\Seeder;

class PeopleSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('csv/people.csv');
        if (! is_file($path)) {
            return;
        }

        $file = fopen($path, 'r');
        if ($file === false) {
            throw new \RuntimeException("Tidak dapat membaca {$path}");
        }

        try {
            $header = fgetcsv($file);
            if ($header === false || ! in_array('name', $header, true)) {
                throw new \RuntimeException('people.csv harus memiliki kolom name.');
            }
            while (($values = fgetcsv($file)) !== false) {
                if (count($values) !== count($header)) {
                    throw new \RuntimeException('Jumlah kolom pada people.csv tidak sesuai header.');
                }
                $row = array_map(fn ($value) => trim((string) $value), array_combine($header, $values));
                if ($row['name'] === '') {
                    continue;
                }
                $email = $row['email'] ?? '';
                $phone = $row['phone'] ?? '';
                if ($email === '' && $phone === '') {
                    throw new \RuntimeException('Setiap baris people.csv harus memiliki email atau telepon agar impor dapat dijalankan ulang tanpa duplikasi.');
                }
                $person = ($email !== '' ? Person::where('email', $email)->first() : null)
                    ?? ($phone !== '' ? Person::where('phone', $phone)->first() : null);
                if ($person === null) {
                    $person = new Person();
                }
                $person->fill([
                    'name' => $row['name'],
                    'phone' => $phone ?: null,
                    'email' => $email ?: null,
                    'relation' => ($row['relation'] ?? '') ?: null,
                    'notes' => ($row['notes'] ?? '') ?: null,
                ])->save();
            }
        } finally {
            fclose($file);
        }
    }
}
