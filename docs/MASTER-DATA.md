# Urutan data master

1. Buat akun di **User Account**. Akun pengguna boleh belum aktif, tetapi harus sudah tersimpan sebelum dapat dipilih sebagai pemilik bank.
2. Admin yang memiliki akses tambah Master Bank diarahkan ke halaman bank setelah akun dibuat. Pemilik baru terpilih otomatis; pemilik juga bisa dipilih dari daftar pengguna terdaftar.
3. Buat **Master Bank** dengan nama, kategori, dan nomor rekening atau ID jika ada. Setiap baris `cashbank` menyimpan `user_id` yang mengacu ke akun pengguna.
4. Setelah bank tersimpan, admin diarahkan ke saldo awal dengan bank terpilih. Nominal saldo awal wajib diisi dan boleh `0`; pemilik serta kategori mengikuti master bank.
5. Saldo awal menghasilkan baris `SA` di `bank_tran`. Semua transaksi berikutnya masuk ke jurnal yang sama dan diringkas per bulan di `bank_balance` (lihat [BANK-LEDGER.md](BANK-LEDGER.md)).

Pemilik bank dapat diubah sebelum bank digunakan. Setelah ada saldo awal atau transaksi, pemilik dikunci agar kepemilikan bank dan saldo tetap sama. Bank yang sudah dipakai tidak dapat dihapus. Daftar Master Bank menggunakan grid bersama dengan pencarian, filter pemilik, kategori, dan pagination 50 baris per halaman.

Folder **Master Data** di sidebar juga memuat Debitur dan Kreditur. Debitur digunakan sebagai pihak pada transaksi Piutang; Kreditur digunakan sebagai pihak pada transaksi Utang. Nama wajib diisi, sedangkan telepon, email, relasi, dan catatan boleh dikosongkan. Nomor telepon disimpan sebagai teks agar awalan `0` tetap utuh. Data pihak yang sudah tercatat pada transaksi tidak dapat dihapus, termasuk jika transaksinya dihapus secara lunak. Kedua daftar memakai pencarian, filter kolom, dan pagination 50 baris per halaman.

**Saldo Awal** dan **Penyesuaian Saldo** berada di kelompok **Transaksi**. Master Bank tetap dibuat terlebih dahulu; saldo awal menghasilkan `SA`, sedangkan penyesuaian tambah dan kurang menghasilkan `PT` dan `PK` dalam jurnal bank.
