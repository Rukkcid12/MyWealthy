<?php

return [
    'actions' => [
        'view' => 'Lihat',
        'view_all' => 'Lihat semua anggota',
        'create' => 'Tambah',
        'edit' => 'Ubah',
        'delete' => 'Hapus',
        'export' => 'Ekspor',
        'pay' => 'Bayar',
        'reply' => 'Balas',
        'save' => 'Simpan',
    ], 'menus' => [
        'dashboard' => ['label' => 'Dashboard', 'routes' => [
            'view' => ['dashboard', 'dashboard.recent-transactions'],
            'view_all' => [],
        ]],
        'cashbank.index' => ['label' => 'Kas & Bank', 'routes' => [
            'view' => ['cashbank.index'],
            'create' => ['cashbank.store'],
            'edit' => ['cashbank.update'],
            'delete' => ['cashbank.destroy'],
        ]],
        'anggaran.index' => ['label' => 'Anggaran', 'routes' => [
            'view' => ['anggaran.index'],
            'save' => ['anggaran.store'],
        ]],
        'pemasukan.transaksi.index' => ['label' => 'Pemasukan', 'routes' => [
            'view' => ['pemasukan.transaksi.index'],
            'create' => ['pemasukan.transaksi.store'],
            'edit' => ['pemasukan.transaksi.update'],
            'delete' => ['pemasukan.transaksi.destroy'],
        ]],
        'pengeluaran.transaksi.index' => ['label' => 'Pengeluaran', 'routes' => [
            'view' => ['pengeluaran.transaksi.index'],
            'create' => ['pengeluaran.transaksi.store'],
            'edit' => ['pengeluaran.transaksi.update'],
            'delete' => ['pengeluaran.transaksi.destroy'],
        ]],
        'pindah-dana.create' => ['label' => 'Pindah Dana', 'routes' => [
            'view' => ['pindah-dana.create', 'pindah-dana.index', 'pindah-dana.history'],
            'create' => ['pindah-dana.store'],
            'edit' => ['pindah-dana.update'],
            'delete' => ['pindah-dana.destroy'],
        ]],
        'gifts.index' => ['label' => 'Hadiah', 'routes' => [
            'view' => ['gifts.index'],
            'create' => ['gifts.store', 'gifts.create'],
            'edit' => ['gifts.update', 'gifts.edit'],
            'delete' => ['gifts.destroy'],
            'reply' => ['gifts.reply.form', 'gifts.reply.store', 'gifts.close', 'gifts.reopen'],
        ]],
        'hp.payables.index' => ['label' => 'Utang', 'routes' => [
            'view' => ['hp.payables.index'],
            'create' => ['hp.payables.store'],
            'edit' => ['hp.payables.update', 'hp.payables.updateDue'],
            'delete' => ['hp.payables.destroy'],
            'pay' => ['hp.payables.pay'],
        ]],
        'hp.receivables.index' => ['label' => 'Piutang', 'routes' => [
            'view' => ['hp.receivables.index'],
            'create' => ['hp.receivables.store'],
            'edit' => ['hp.receivables.update', 'hp.receivables.updateDue'],
            'delete' => ['hp.receivables.destroy'],
            'pay' => ['hp.receivables.pay'],
        ]],
        'payment.index' => ['label' => 'Pembayaran', 'routes' => [
            'view' => ['payment.index'],
            'create' => ['payment.store', 'payment.create'],
            'edit' => ['payment.update', 'payment.edit'],
            'delete' => ['payment.destroy'],
        ]],
        'cash-receipts.index' => ['label' => 'Penerimaan', 'routes' => [
            'view' => ['cash-receipts.index'],
            'create' => ['cash-receipts.store', 'cash-receipts.create'],
            'edit' => ['cash-receipts.update', 'cash-receipts.edit'],
            'delete' => ['cash-receipts.destroy'],
        ]],
        'reports.incomes' => ['label' => 'Laporan pemasukan', 'routes' => [
            'view' => ['reports.incomes'],
            'view_all' => [],
        ]],
        'reports.expenses' => ['label' => 'Laporan pengeluaran', 'routes' => [
            'view' => ['reports.expenses'],
            'view_all' => [],
        ]],
        'reports.account-mutation' => ['label' => 'Mutasi akun', 'routes' => [
            'view' => ['reports.account-mutation'],
            'view_all' => [],
            'export' => ['reports.account-mutation.export'],
        ]],
        'saldo.awal.index' => ['label' => 'Saldo awal', 'routes' => [
            'view' => ['saldo.awal.index', 'saldo.awal.table'],
            'create' => ['saldo.awal.store'],
        ]],
        'saldo.penyesuaian.index' => ['label' => 'Penyesuaian saldo', 'routes' => [
            'view' => ['saldo.penyesuaian.index', 'saldo.penyesuaian.history-all'],
            'create' => ['saldo.penyesuaian.store'],
        ]],
        'pemasukan.jenis.index' => ['label' => 'Jenis pemasukan', 'routes' => [
            'view' => ['pemasukan.jenis.index'],
            'create' => ['pemasukan.jenis.store'],
            'edit' => ['pemasukan.jenis.update'],
            'delete' => ['pemasukan.jenis.destroy'],
        ]],
        'pengeluaran.jenis.index' => ['label' => 'Jenis pengeluaran', 'routes' => [
            'view' => ['pengeluaran.jenis.index'],
            'create' => ['pengeluaran.jenis.store'],
            'edit' => ['pengeluaran.jenis.update'],
            'delete' => ['pengeluaran.jenis.destroy'],
        ]],
        'people.index' => ['label' => 'Kontak', 'routes' => [
            'view' => ['people.index', 'people.show'],
            'create' => ['people.store'],
            'edit' => ['people.update'],
            'delete' => ['people.destroy'],
        ]],
    ]];
