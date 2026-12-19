<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
            Edit User: {{ $user->name }}
        </h1>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">

                <form action="{{ route('users.update', $user->id) }}" method="POST">
                    @csrf
                    @if($errors->any())
                        <div role="alert" class="mb-4 text-red-600">{{ $errors->first() }}</div>
                    @endif
                    @method('PUT') <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Nama
                                Lengkap</label>
                            <input type="text" name="name" value="{{ old('name', $user->name) }}"
                                class="w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:text-white"
                                required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Email</label>
                            <input type="email" name="email" value="{{ old('email', $user->email) }}"
                                class="w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:text-white"
                                required>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Password Baru
                            (Kosongkan jika tidak ingin mengganti)</label>
                        <input type="password" name="password"
                            class="w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:text-white">
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Tanggal
                                Lahir</label>
                            <input type="date" name="born_date" value="{{ old('born_date', $user->born_date) }}"
                                class="w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:text-white"
                                required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Jenis
                                Kelamin</label>
                            <select name="gender"
                                class="w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:text-white">
                                <option value="Laki-laki"
                                    {{ old('gender', $user->gender) == 'Laki-laki' ? 'selected' : '' }}>Laki-laki
                                </option>
                                <option value="Perempuan"
                                    {{ old('gender', $user->gender) == 'Perempuan' ? 'selected' : '' }}>Perempuan
                                </option>
                            </select>
                        </div>
                    </div>

                    <hr class="mb-6 border-gray-300 dark:border-gray-600">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Alamat Domisili</h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label
                                class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Provinsi</label>
                            <select name="province" id="province"
                                class="w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:text-white">
                                <option value="">-- Pilih Provinsi --</option>
                                @foreach ($provinces as $prov)
                                    <option value="{{ $prov->id }}"
                                        {{ $selectedProvinceId == $prov->id ? 'selected' : '' }}>
                                        {{ $prov->province_name }}
                                    </option>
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

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Jalan / RT
                                RW</label>
                            <input type="text" name="street" value="{{ old('street', $user->street) }}"
                                class="w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Kode
                                Pos</label>
                            <input type="text" name="postal_code"
                                value="{{ old('postal_code', $user->postal_code) }}"
                                class="w-full rounded-md border-gray-300 shadow-sm dark:bg-gray-700 dark:text-white">
                        </div>
                    </div>

                    <div class="flex justify-end gap-4">
                        <a href="{{ route('users.index') }}"
                            class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">Batal</a>
                        <button type="submit"
                            class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded">Update
                            Data</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Ambil Data Awal dari Controller (ID Wilayah Lama)
        const oldRegencyId = "{{ $selectedRegencyId }}";
        const oldDistrictId = "{{ $selectedDistrictId }}";
        const oldVillageId = "{{ $selectedVillageId }}";

        document.addEventListener('DOMContentLoaded', function() {
            const provinceSelect = document.getElementById('province');
            const regencySelect = document.getElementById('regency');
            const districtSelect = document.getElementById('district');
            const villageSelect = document.getElementById('village');

            // Fungsi Helper Fetch
            function fetchOptions(url, targetSelect, defaultText, selectedValue = null) {
                fetch(url)
                    .then(response => response.json())
                    .then(data => {
                        targetSelect.innerHTML = `<option value="">${defaultText}</option>`;

                        data.forEach(item => {
                            const option = document.createElement('option');
                            option.value = item.id;

                            option.textContent =
                                item.name ||
                                item.province_name ||
                                item.regency_name ||
                                item.district_name ||
                                item.village_name;

                            if (String(item.id) === String(selectedValue)) {
                                option.selected = true;
                            }
                            targetSelect.appendChild(option);
                        });

                        targetSelect.disabled = false; // PENTING
                    });
            }


            // 1. JIKA LAGI EDIT: Load otomatis data wilayah anak
            if (provinceSelect.value) {
                // Load Kota (dan pilih jika ada oldRegencyId)
                fetchOptions(`/get-regencies/${provinceSelect.value}`, regencySelect, '-- Pilih Kota --',
                    oldRegencyId);
            }

            // Tunggu sebentar agar regency terload, baru load district (manual chain)
            // Atau gunakan logic event listener biasa untuk perubahan selanjutnya

            // Logic Change Biasa (Copy dari Create)
            provinceSelect.addEventListener('change', function() {
                regencySelect.innerHTML = '<option value="">Loading...</option>';
                fetchOptions(`/get-regencies/${this.value}`, regencySelect, '-- Pilih Kota --');
                districtSelect.innerHTML = '<option value="">-- Pilih Kecamatan --</option>';
            });

            regencySelect.addEventListener('change', function() {
                districtSelect.innerHTML = '<option value="">Loading...</option>';
                fetchOptions(`/get-districts/${this.value}`, districtSelect, '-- Pilih Kecamatan --');
            });

            districtSelect.addEventListener('change', function() {
                villageSelect.innerHTML = '<option value="">Loading...</option>';
                fetchOptions(`/get-villages/${this.value}`, villageSelect, '-- Pilih Desa --');
            });

            // KHUSUS EDIT: Chain Loading (Manual trigger)
            if (oldRegencyId) {
                fetchOptions(`/get-districts/${oldRegencyId}`, districtSelect, '-- Pilih Kecamatan --',
                    oldDistrictId);
            }
            if (oldDistrictId) {
                // Beri jeda sedikit atau gunakan Promise all di real app, tapi ini cukup
                setTimeout(() => {
                    fetchOptions(`/get-villages/${oldDistrictId}`, villageSelect, '-- Pilih Desa --',
                        oldVillageId);
                }, 500);
            }
        });
    </script>
</x-app-layout>
