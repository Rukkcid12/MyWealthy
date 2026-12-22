# Data grid MyWealthy

Komponen grid dipakai oleh halaman transaksi dan jenis pemasukan serta pengeluaran, juga riwayat pindah dana. Ia memakai Tailwind untuk tampilan, Alpine untuk pembuat kondisi, dan `App\Support\DataGrid` untuk pencarian, filter kolom, sort, serta pagination di server. Tidak perlu jQuery, Bootstrap, atau DataTables.

## Memanggil di controller

```php
$rows = DataGrid::paginate(
    Model::query(),
    $request,
    ['name', 'description'], // pencarian umum; relasi boleh ditulis relation.column
    filters: [
        'status' => fn ($query, $value) => $query->where('status', $value),
    ],
    sorts: [
        'newest' => fn ($query) => $query->orderByDesc('id'),
    ],
    defaultSort: 'newest',
    gridColumns: [
        'name' => ['field' => 'name', 'type' => 'text'],
        'amount' => ['field' => 'amount', 'type' => 'number'],
        'date' => ['field' => 'created_at', 'type' => 'date'],
    ],
);
```

`gridColumns` adalah daftar izin di server. Hanya kolom dan operator yang terdaftar dapat dipakai oleh kondisi dari URL. Jenis kolom: `text`, `number`, dan `date`. Paginasi menampilkan 50 baris per halaman secara bawaan, menyediakan pilihan 10, 25, atau 50, dan mempertahankan query string.

## Memanggil di Blade

```blade
<x-data-grid :rows="$rows" :action="route('items.index')" :grid-columns="[
    ['key' => 'name', 'label' => 'Nama', 'type' => 'text'],
    ['key' => 'amount', 'label' => 'Jumlah', 'type' => 'number'],
]" title="Daftar item">
    <x-slot:filters>
        <label>Status <select name="status"><option value="">Semua</option></select></label>
    </x-slot:filters>
    <x-slot:head>
        <tr><x-data-grid.heading label="Nama" field="name" /><x-data-grid.heading label="Jumlah" field="amount" /></tr>
    </x-slot:head>
    <x-slot:body>
        @foreach ($rows as $row)
            <tr><td>{{ $row->name }}</td><td>{{ $row->amount }}</td></tr>
        @endforeach
    </x-slot:body>
</x-data-grid>
```

`field` pada heading harus sama dengan `key` di `gridColumns` Blade dan kunci pada konfigurasi server. Slot `hidden` dapat dipakai untuk mempertahankan parameter tab. Slot `filters` opsional untuk filter cepat khusus halaman.
