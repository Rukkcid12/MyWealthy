# Urutan data master

1. Buat akun di **User Account**. Akun pengguna boleh belum aktif, tetapi harus sudah tersimpan sebelum dapat dipilih sebagai pemilik bank.
2. Admin yang memiliki akses tambah Master Bank diarahkan ke halaman bank setelah akun dibuat. Pemilik baru terpilih otomatis; pemilik juga bisa dipilih dari daftar pengguna terdaftar.
3. Buat **Master Bank** dengan nama, kategori, dan nomor rekening atau ID jika ada. Setiap baris `cashbank` menyimpan `user_id` yang mengacu ke akun pengguna.
4. Setelah bank tersimpan, admin diarahkan ke saldo awal dengan bank terpilih. Nominal saldo awal wajib diisi dan boleh `0`; pemilik serta kategori mengikuti master bank.
5. Saldo awal menghasilkan baris `SA` di `bank_tran`. Semua transaksi berikutnya masuk ke jurnal yang sama dan diringkas per bulan di `bank_balance` (lihat [BANK-LEDGER.md](BANK-LEDGER.md)).

Pemilik bank dapat diubah sebelum bank digunakan. Setelah ada saldo awal atau transaksi, pemilik dikunci agar kepemilikan bank dan saldo tetap sama. Bank yang sudah dipakai tidak dapat dihapus. Daftar Master Bank menggunakan grid bersama dengan pencarian, filter pemilik, kategori, dan pagination 50 baris per halaman.

Folder **Master Data** memuat satu menu **Kontak** untuk pihak pada transaksi utang, piutang, dan hadiah. Tabel `people` dipakai bersama semua pengguna. `payables`, `receivables`, dan `gifts` masing-masing menunjuk `people.id` melalui `person_id`. Label Debitur, Kreditur, Pemberi hadiah, dan Penerima hadiah dihitung dari riwayat transaksi; satu kontak dapat memiliki beberapa peran. Nama wajib diisi, sedangkan telepon, email, relasi, dan catatan boleh dikosongkan. Nomor telepon disimpan sebagai teks agar awalan `0` tetap utuh. Kontak yang telah dipakai pada transaksi tidak dapat dihapus, termasuk bila utang atau piutangnya dihapus secara lunak. Daftar menggunakan pencarian, filter peran dan kolom, serta pagination 50 baris per halaman.

**Anggaran** berada di folder Master Data. Setiap pengguna hanya memiliki satu nominal anggaran per tahun, bulan, dan jenis pengeluaran. Menyimpan ulang periode yang sama memperbarui nominal baris tersebut. Migrasi anggaran mempertahankan baris terbaru bila sebelumnya sudah ada duplikat, lalu menambahkan unique index untuk mencegah duplikasi berikutnya.

Migrasi `2026_12_24_000001_unify_people_master` memindahkan isi `debiturs`, `crediturs`, dan `gift_people` serta menghubungkan ulang transaksi sebelum menghapus tiga tabel lama. Baris dengan email atau telepon yang sama digabung; nama yang sama saja tidak digabung otomatis. Data tanpa identitas lama yang valid dibuatkan kontak penanda agar transaksi tidak hilang. Migrasi ini tidak dapat di-rollback secara otomatis karena identitas lama telah digabung; buat backup database sebelum menjalankannya pada data nyata.

`PeopleSeeder` membaca `database/csv/people.csv` bila ingin menambah kontak dari CSV. Setiap baris impor harus memiliki email atau telepon agar seeder dapat dijalankan ulang tanpa membuat duplikat. Jalankan `php artisan db:seed --class=PeopleSeeder` setelah migrasi. Seeder hadiah lama membutuhkan CSV dengan `person_id` baru; `gift_person_id` lama tidak boleh dipakai untuk impor ulang.

**Saldo Awal** dan **Penyesuaian Saldo** berada di kelompok **Transaksi**. Master Bank tetap dibuat terlebih dahulu; saldo awal menghasilkan `SA`, sedangkan penyesuaian tambah dan kurang menghasilkan `PT` dan `PK` dalam jurnal bank.
