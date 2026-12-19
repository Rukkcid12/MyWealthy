<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
            Akun Pengguna
        </h1>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white text-gray-900 dark:bg-gray-800 dark:text-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <h2 class="text-2xl font-bold mb-4">Tambah User Baru</h2>

                <form action="{{ route('users.store') }}" method="POST">
                    @csrf
                    @if($errors->any())
                        <div role="alert" class="mb-4 text-red-600">{{ $errors->first() }}</div>
                    @endif

                    <h3 class="text-lg font-medium mb-4">Informasi Umum</h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Nama
                                Lengkap<span class="text-red-500">*</span></label>
                            <input type="text" id="name" name="name" value="{{ old('name') }}"
                                class="w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:placeholder-gray-400 sm:text-sm py-2.5"
                                placeholder="Contoh: Halland" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Jenis
                                Kelamin<span class="text-red-500">*</span></label>
                            <select id="gender" name="gender"
                                class="w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm py-2.5">
                                <option value="Pria" {{ old('gender') == 'Pria' ? 'selected' : '' }}>Pria
                                </option>
                                <option value="Wanita" {{ old('gender') == 'Wanita' ? 'selected' : '' }}>Wanita
                                </option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Tanggal
                                Lahir</label>

                            <input type="date" id="born_date" name="born_date" value="{{ old('born_date') }}"
                                class="w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:placeholder-gray-400 sm:text-sm py-2.5"
                                required>
                        </div>
                        <div>
                            <label
                                class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Email</label>
                            <input type="email" id="email" name="email" value="{{ old('email') }}"
                                class="w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:placeholder-gray-400 sm:text-sm py-2.5"
                                placeholder="Contoh:  email@gmail.com" required>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Password
                            Default</label>
                        <input type="password" id="password" name="password" autocomplete="new-password" minlength="8"
                            class="w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:placeholder-gray-400 sm:text-sm py-2.5"
                            placeholder="Minimal 8 karakter" required>
                    </div>

                    <h3 class="text-lg font-medium mb-4">Alamat Lengkap</h3>

                    <div class="grid grid-cols-2 gap-4">

                        <div class="mb-4">
                            <label
                                class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Provinsi</label>
                            <select name="province" id="province"
                                class="w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:placeholder-gray-400 sm:text-sm py-2.5">
                                <option value="">-- Pilih Provinsi --</option>
                                @foreach ($provinces as $province)
                                    <option value="{{ $province->id }}"
                                        {{ old('id') == $province->id ? 'selected' : '' }}>

                                        {{ $province->province_name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-4">
                            <label
                                class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Kabupaten/Kota</label>
                            <select name="regency" id="regency"
                                class="w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:placeholder-gray-400 sm:text-sm py-2.5"
                                disabled>
                                <option value="">-- Pilih Kota --</option>
                            </select>
                        </div>

                        <div class="mb-4">
                            <label
                                class="block text-sm font-medium  text-gray-700 dark:text-gray-300 mb-1.5">Kecamatan</label>
                            <select name="district" id="district"
                                class="w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:placeholder-gray-400 sm:text-sm py-2.5"
                                disabled>
                                <option value="">-- Pilih Kecamatan --</option>
                            </select>
                        </div>

                        <div class="mb-4">
                            <label
                                class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Desa/Kelurahan</label>
                            <select name="village" id="village"
                                class="w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:placeholder-gray-400 sm:text-sm py-2.5"
                                disabled>
                                <option value="">-- Pilih Desa --</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Nama
                                Jalan
                                / RT RW</label>
                            <input type="text" name="street"
                                class="w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:placeholder-gray-400 sm:text-sm py-2.5">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Kode
                                Pos</label>
                            <input type="text" name="postal_code"
                                class="w-full rounded-lg border-gray-300 bg-white text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:placeholder-gray-400 sm:text-sm py-2.5">
                        </div>
                    </div>

                    <div class="mt-6">
                        <button type="submit"
                            class="rounded-lg bg-blue-700 px-5 py-2.5 text-center text-sm font-medium text-white hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-300">
                            Simpan User
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {

            // 1. Ambil Elemen Dropdown
            const provinceSelect = document.getElementById('province');
            const regencySelect = document.getElementById('regency');
            const districtSelect = document.getElementById('district');
            const villageSelect = document.getElementById('village');

            // 2. Event Listener: Ketika Provinsi Dipilih
            provinceSelect.addEventListener('change', function() {
                const provinceId = this.value;

                // Reset dropdown di bawahnya
                regencySelect.innerHTML = '<option value="">Loading...</option>';
                regencySelect.disabled = true;
                districtSelect.innerHTML = '<option value="">-- Pilih Kecamatan --</option>';
                districtSelect.disabled = true;
                villageSelect.innerHTML = '<option value="">-- Pilih Desa --</option>';
                villageSelect.disabled = true;

                // Jika ada ID provinsi yang dipilih, ambil data kota
                if (provinceId) {
                    fetch(`/get-regencies/${provinceId}`) // Panggil Route di web.php
                        .then(response => response.json())
                        .then(data => {
                            // Kosongkan dan isi opsi baru
                            regencySelect.innerHTML = '<option value="">-- Pilih Kota --</option>';

                            if (data.length > 0) {
                                data.forEach(item => {
                                    // Buat elemen option baru
                                    const option = document.createElement('option');
                                    option.value = item.id;
                                    option.textContent = item
                                        .regency_name; // Pastikan kolom di DB regencies adalah 'name'
                                    regencySelect.appendChild(option);
                                });
                                regencySelect.disabled = false; // Aktifkan dropdown
                            } else {
                                regencySelect.innerHTML = '<option value="">Data Kota Kosong</option>';
                            }
                        })
                        .catch(error => console.error('Error:', error));
                } else {
                    regencySelect.innerHTML = '<option value="">-- Pilih Kota --</option>';
                }
            });

            // 3. Event Listener: Ketika Kota Dipilih (Untuk memunculkan Kecamatan)
            regencySelect.addEventListener('change', function() {
                const regencyId = this.value;
                districtSelect.innerHTML = '<option value="">Loading...</option>';
                districtSelect.disabled = true;

                if (regencyId) {
                    fetch(`/get-districts/${regencyId}`)
                        .then(response => response.json())
                        .then(data => {
                            districtSelect.innerHTML =
                                '<option value="">-- Pilih Kecamatan --</option>';
                            data.forEach(item => {
                                const option = document.createElement('option');
                                option.value = item.id;
                                option.textContent = item.district_name;
                                districtSelect.appendChild(option);
                            });
                            districtSelect.disabled = false;
                        });
                }
            });

            // 4. Event Listener: Ketika Kecamatan Dipilih (Untuk memunculkan Desa)
            districtSelect.addEventListener('change', function() {
                const districtId = this.value;
                villageSelect.innerHTML = '<option value="">Loading...</option>';
                villageSelect.disabled = true;

                if (districtId) {
                    fetch(`/get-villages/${districtId}`)
                        .then(response => response.json())
                        .then(data => {
                            villageSelect.innerHTML = '<option value="">-- Pilih Desa --</option>';
                            data.forEach(item => {
                                const option = document.createElement('option');
                                option.value = item.id;
                                option.textContent = item.village_name;
                                villageSelect.appendChild(option);
                            });
                            villageSelect.disabled = false;
                        });
                }
            });

        });
    </script>
</x-app-layout>
