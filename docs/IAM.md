# Hak akses MyWealthy

## Aktivasi pertama

Cadangkan basis data dan periksa koneksi di .env. Gunakan akun yang sudah ada dan pastikan alamat emailnya unik. Jalankan dari direktori aplikasi saat pemeliharaan. Ganti alamat contoh dengan alamat administrator lokal yang benar.

```sh
php artisan migrate
php artisan db:seed --class=IamSeeder
php artisan iam:admin admin@example.com
```

Perintah terakhir mengaktifkan akun tersebut dan menambahkan grup Administrator. Jalankan hanya dari konsol yang tepercaya. Jika email tidak ditemukan atau ganda, perintah gagal. Gunakan perintah ini juga untuk pemulihan. Seeder tidak mengangkat pengguna menjadi administrator atau mengganti izin lama. Jangan menjalankan seeder data demo di produksi.

## Pengaturan

1. Di **Hak Akses → User Security Group**, buat grup aktif.
2. Di **Menu Access Management**, pilih grup, centang aksi, lalu simpan. Aksi selain Lihat memerlukan Lihat di grup yang sama.
3. Di **User Account**, pilih grup untuk pengguna lain, periksa status akun dan simpan. Grup Administrator memberikan seluruh izin, termasuk pengelolaan akun. Anda tidak dapat mengubah keanggotaan atau status sendiri.
4. Uji lewat sesi browser terpisah. Akun tanpa izin hanya mendapat akses pribadi seperti profil. Hak menu digabung dari semua grup aktif. Menonaktifkan grup tidak menghapus izin dari grup lain.
5. **Menu Maintenance** mengatur nama, urutan dalam bagian navigasi dan status. **Action Menu Maintenance** mengatur label dan status aksi. Menonaktifkan menu atau aksi menutup akses grup biasa, termasuk lewat URL langsung. Mengaktifkannya kembali memulihkan izin tersimpan.

## Batas penerapan

Hak akses berlaku pada rute web, bukan kepemilikan baris. Dashboard dapat menampilkan ringkasan seluruh anggota. Jangan berikan akses bila data tersebut harus dipisahkan. Sejumlah formulir lama masih bisa menampilkan tombol yang ditolak server. Kelola database dan Adminer secara terpisah dari IAM.

Untuk fitur baru, daftarkan rute Laravel di config/iam.php, tambahkan entri sidebar bila perlu dan jalankan IamSeeder lagi. Rute bisnis yang tidak terdaftar ditolak untuk pengguna biasa. Periksa ulang hak akses setelah perubahan nama rute. Kelima halaman administrasi dikhususkan bagi Administrator.

## Tes

```sh
php vendor/bin/phpunit tests/Feature/IamTest.php
```
