# Jurnal bank dan saldo bulanan

Urutan pencatatan: **User Account → Master Bank → Saldo Awal → transaksi**. Setiap bank memiliki satu saldo awal yang wajib berisi nominal; `0` valid. Saat transaksi dibuat, diubah, atau dihapus, aplikasi membangun ulang jurnal untuk akun terkait dan menghitung ulang saldo bulanan serta `opening_balances.current_amount`.

## `bank_tran`

Satu baris mewakili satu dampak pada satu akun. Kolom `bank_id`, `bank_name`, `account_number`, `user_id`, dan `owner_name` mencatat identitas bank dan pemilik; `opening_balance_id` menghubungkan saldo awal. `nominal` bertanda positif untuk uang masuk dan negatif untuk uang keluar. `transaction_date` adalah tanggal kejadian, `entry_at` adalah waktu pencatatan sumber, dan `description` berasal dari catatan sumber. `source_table`, `source_id`, `leg`, dan `source_key` membuat proyeksi dapat dibangun ulang tanpa menggandakan transaksi.

| Kode | Sumber | Tanda |
| --- | --- | --- |
| SA | Saldo awal | Positif atau 0 |
| PT / PK | Penyesuaian tambah / kurang | + / − |
| TM / TK | Pemasukan / pengeluaran | + / − |
| PD | Pindah dana dengan pemilik sama | Dua baris: − sumber, + tujuan |
| TF | Pindah dana beda pemilik | Dua baris: − sumber, + tujuan |
| HM / PG | Hutang masuk / piutang keluar | + / − |
| HK / PM | Pembayaran hutang / piutang | − / + |

`PK` dipakai untuk Penyesuaian Kurang; Piutang menggunakan `PG`.

Pembayaran utang dibuat melalui menu Pembayaran Utang dan menghasilkan `HK` (kas keluar). Penerimaan piutang dibuat melalui menu Penerimaan Piutang dan menghasilkan `PM` (kas masuk). Setiap pembayaran terikat pada satu utang/piutang dan satu akun bank milik pengguna. Jumlah kumulatif pembayaran aktif tidak boleh melewati pokok. Mengubah tanggal, nominal, akun, atau tagihan akan membangun ulang jurnal akun lama dan baru serta status tagihan. Menghapus pembayaran membalik dampaknya pada saldo dan sisa tagihan. Utang/piutang yang masih memiliki pembayaran aktif tidak dapat dihapus.

## `bank_balance`

Satu baris per akun per bulan. `opening_amount` adalah saldo akhir bulan sebelumnya ditambah baris SA jika saldo awal terjadi pada bulan itu. `incoming_amount` dan `outgoing_amount` adalah jumlah transaksi positif dan negatif selain SA; keduanya disimpan sebagai angka positif. `closing_amount = opening_amount + incoming_amount - outgoing_amount`. Bulan tanpa transaksi tetap memiliki baris hingga bulan berjalan agar saldo dapat dibaca terus menerus. Perubahan pada transaksi lama membangun ulang bulan setelahnya.

## Pemeliharaan

Sinkronisasi otomatis dipicu dari observer model sumber transaksi (`OpeningBalance`, `Income`, `Expense`, `BalanceAdjustment`, `FundTransfer`, `Payable`, `Receivable`, `Payment`, dan `CashReceipt`). Observer mengirim akun yang terdampak ke `CurrentAmount::syncMany`, lalu `BankLedger` membangun ulang `bank_tran`, `bank_balance`, dan saldo terkini akun. Perubahan nama/nomor bank dan nama pemilik juga menyegarkan identitas di jurnal melalui observer `CashBank` dan `User`. Controller tidak menghitung atau menyinkronkan jurnal lagi.
Jika satu perubahan memengaruhi beberapa akun, `syncMany` membangun ulang semuanya dalam satu transaksi database; kegagalan pada satu akun membatalkan pembaruan proyeksi akun lain.

Tabel transaksi sumber tetap dipakai oleh form yang ada. `bank_tran` adalah proyeksi jurnal yang dapat direkonsiliasi, sedangkan `bank_balance` adalah ringkasan turunan; jangan mengedit kedua tabel tersebut secara manual. Migrasi membuat struktur tabel. Untuk impor atau perubahan data langsung di database, jalankan:

```sh
php artisan bank:rebuild --dry-run
php artisan bank:rebuild
```

Opsi `--account=ID` membatasi proses ke satu saldo awal. Simulasi `--dry-run` membatalkan semua perubahan dan melaporkan berapa saldo akhir yang akan berubah. Laporan mutasi akun dan saldo terkini membaca jurnal setelah migrasi tersedia.

Proses saat ini membangun ulang semua baris milik akun yang berubah. Cara ini mudah direkonsiliasi dan sesuai untuk ukuran data sekarang; jika volume transaksi meningkat jauh, proyeksi dapat dioptimalkan menjadi pembaruan per sumber tanpa mengubah skema atau aturan saldo.
