<section>
    <div class="max-w-3xl mx-auto px-4 space-y-6">

        <header>
            <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">Profile Information</h2>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                Update your account's profile information and email address.
            </p>
        </header>

        {{-- tombol verifikasi email bawaan --}}
        <form id="send-verification" method="post" action="{{ route('verification.send') }}">
            @csrf
        </form>

        {{-- ========== FORM: ALAMAT ========== --}}
        <form id="formAddress" method="post" action="{{ route('profile.update') }}" class="space-y-6">
            @csrf @method('patch')

            <div class="flex items-center gap-3">
                <button type="button" id="btnAddressEdit"
                    class="px-3 py-1 rounded bg-indigo-600 text-white hover:bg-indigo-700">Update</button>
                <button type="submit" data-save class="px-3 py-1 rounded bg-emerald-600 text-white hover:bg-emerald-700"
                    disabled>Save</button>
                <button type="button" data-cancel
                    class="px-3 py-1 rounded bg-gray-600 text-white hover:bg-gray-700 hidden">Cancel</button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                <div>
                    <x-input-label for="address_country" :value="__('Negara')" />
                    <select id="address_country" name="address_country" disabled
                        class="mt-1 block w-full rounded-md border-gray-700 bg-gray-800 text-gray-300
                         focus:border-indigo-500 focus:ring-indigo-500
                         disabled:bg-gray-700 disabled:text-gray-400 disabled:cursor-not-allowed">
                        <option value="">-- Pilih Negara --</option>
                        <option value="Indonesia"
                            {{ old('address_country', $user->address_country) === 'Indonesia' ? 'selected' : '' }}>
                            Indonesia</option>
                    </select>
                </div>

                <div>
                    <x-input-label for="address_province" :value="__('Provinsi')" />
                    <select id="address_province" name="address_province" disabled
                        class="mt-1 block w-full rounded-md border-gray-700 bg-gray-800 text-gray-300
                         focus:border-indigo-500 focus:ring-indigo-500
                         disabled:bg-gray-700 disabled:text-gray-400 disabled:cursor-not-allowed">
                        <option value="">-- Pilih Provinsi --</option>
                        @foreach ($provinces as $prov)
                            <option value="{{ $prov->id }}"
                                {{ old('address_province', $user->address_province) == $prov->id ? 'selected' : '' }}>
                                {{ $prov->province_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <x-input-label for="address_regency" :value="__('Kabupaten/Kota')" />
                    <select id="address_regency" name="address_regency" disabled
                        class="mt-1 block w-full rounded-md border-gray-700 bg-gray-800 text-gray-300
                         focus:border-indigo-500 focus:ring-indigo-500
                         disabled:bg-gray-700 disabled:text-gray-400 disabled:cursor-not-allowed">
                        <option value="">-- Pilih Kabupaten/Kota --</option>
                    </select>
                </div>

                <div>
                    <x-input-label for="address_district" :value="__('Kecamatan')" />
                    <select id="address_district" name="address_district" disabled
                        class="mt-1 block w-full rounded-md border-gray-700 bg-gray-800 text-gray-300
                         focus:border-indigo-500 focus:ring-indigo-500
                         disabled:bg-gray-700 disabled:text-gray-400 disabled:cursor-not-allowed">
                        <option value="">-- Pilih Kecamatan --</option>
                    </select>
                </div>

                <div>
                    <x-input-label for="address_village" :value="__('Desa/Kelurahan')" />
                    <select id="address_village" name="address_village" disabled
                        class="mt-1 block w-full rounded-md border-gray-700 bg-gray-800 text-gray-300
                         focus:border-indigo-500 focus:ring-indigo-500
                         disabled:bg-gray-700 disabled:text-gray-400 disabled:cursor-not-allowed">
                        <option value="">-- Pilih Desa/Kelurahan --</option>
                    </select>
                </div>

                <div>
                    <x-input-label for="address_hamlet" :value="__('Dusun')" />
                    <input id="address_hamlet" name="address_hamlet" type="text"
                        class="mt-1 block w-full rounded-md border-gray-700 bg-gray-800 text-gray-300
                        focus:border-indigo-500 focus:ring-indigo-500"
                        value="{{ old('address_hamlet', $user->address_hamlet) }}" readonly />
                </div>

                <div>
                    <x-input-label for="address_rw" :value="__('RW')" />
                    <input id="address_rw" name="address_rw" type="text"
                        class="mt-1 block w-full rounded-md border-gray-700 bg-gray-800 text-gray-300
                        focus:border-indigo-500 focus:ring-indigo-500"
                        value="{{ old('address_rw', $user->address_rw) }}" readonly />
                </div>

                <div>
                    <x-input-label for="address_rt" :value="__('RT')" />
                    <input id="address_rt" name="address_rt" type="text"
                        class="mt-1 block w-full rounded-md border-gray-700 bg-gray-800 text-gray-300
                        focus:border-indigo-500 focus:ring-indigo-500"
                        value="{{ old('address_rt', $user->address_rt) }}" readonly />
                </div>

                <div class="md:col-span-2">
                    <x-input-label for="address_street" :value="__('Alamat Jalan')" />
                    <input id="address_street" name="address_street" type="text"
                        class="mt-1 block w-full rounded-md border-gray-700 bg-gray-800 text-gray-300
                        focus:border-indigo-500 focus:ring-indigo-500"
                        value="{{ old('address_street', $user->address_street) }}" readonly />
                </div>

                <div>
                    <x-input-label for="address_postal_code" :value="__('Kode Pos')" />
                    <input id="address_postal_code" name="address_postal_code" type="text"
                        class="mt-1 block w-full rounded-md border-gray-700 bg-gray-800 text-gray-300
                        focus:border-indigo-500 focus:ring-indigo-500"
                        value="{{ old('address_postal_code', $user->address_postal_code) }}" readonly />
                </div>

            </div>
        </form>
    </div>
</section>

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('formAddress');
            if (!form) return;

            const btnEdit = document.getElementById('btnAddressEdit');
            const btnSave = form.querySelector('[data-save]');
            const btnCancel = form.querySelector('[data-cancel]');

            const selProv = document.getElementById('address_province');
            const selKab = document.getElementById('address_regency');
            const selKec = document.getElementById('address_district');
            const selDesa = document.getElementById('address_village');

            const savedProv = "{{ old('address_province', $user->address_province) }}";
            const savedKab = "{{ old('address_regency', $user->address_regency) }}";
            const savedKec = "{{ old('address_district', $user->address_district) }}";
            const savedDesa = "{{ old('address_village', $user->address_village) }}";

            function setEditable(on) {
                form.querySelectorAll('input:not([type=hidden]), textarea, select').forEach(el => {
                    if (el.tagName === 'SELECT') el.disabled = !on;
                    else el.readOnly = !on;
                });
                btnSave.disabled = !on;
                btnCancel.classList.toggle('hidden', !on);
            }

            // -------- loader dengan flag enable --------
            async function loadRegencies(provinceId, pre = '', enable = false) {
                if (!provinceId) {
                    selKab.innerHTML = '<option value="">-- Pilih Kabupaten/Kota --</option>';
                    selKab.disabled = true;
                    return;
                }
                const r = await fetch(`/api/locations/regencies/${provinceId}`, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                const data = await r.json();
                selKab.innerHTML = '<option value="">-- Pilih Kabupaten/Kota --</option>';
                data.forEach(x => selKab.insertAdjacentHTML('beforeend',
                    `<option value="${x.id}">${x.name}</option>`));
                if (pre) selKab.value = pre;
                // kunci/aktifkan sesuai mode
                selKab.disabled = !enable;
            }

            async function loadDistricts(regencyId, pre = '', enable = false) {
                if (!regencyId) {
                    selKec.innerHTML = '<option value="">-- Pilih Kecamatan --</option>';
                    selKec.disabled = true;
                    return;
                }
                const r = await fetch(`/api/locations/districts/${regencyId}`, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                const data = await r.json();
                selKec.innerHTML = '<option value="">-- Pilih Kecamatan --</option>';
                data.forEach(x => selKec.insertAdjacentHTML('beforeend',
                    `<option value="${x.id}">${x.name}</option>`));
                if (pre) selKec.value = pre;
                selKec.disabled = !enable;
            }

            async function loadVillages(districtId, pre = '', enable = false) {
                if (!districtId) {
                    selDesa.innerHTML = '<option value="">-- Pilih Desa/Kelurahan --</option>';
                    selDesa.disabled = true;
                    return;
                }
                const r = await fetch(`/api/locations/villages/${districtId}`, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                const data = await r.json();
                selDesa.innerHTML = '<option value="">-- Pilih Desa/Kelurahan --</option>';
                data.forEach(x => selDesa.insertAdjacentHTML('beforeend',
                    `<option value="${x.id}">${x.name}</option>`));
                if (pre) selDesa.value = pre;
                selDesa.disabled = !enable;
            }
            // ------------------------------------------

            // keadaan awal: view mode (terkunci)
            setEditable(false);

            // PRELOAD pada page load -> enable = false (tetap terkunci)
            if (savedProv) {
                loadRegencies(savedProv, savedKab, false).then(() => {
                    if (savedKab) loadDistricts(savedKab, savedKec, false).then(() => {
                        if (savedKec) loadVillages(savedKec, savedDesa, false);
                    });
                });
            }

            // Klik Update -> edit mode (enable = true)
            btnEdit?.addEventListener('click', () => {
                setEditable(true);
                if (savedProv) {
                    loadRegencies(savedProv, savedKab, true).then(() => {
                        if (savedKab) loadDistricts(savedKab, savedKec, true).then(() => {
                            if (savedKec) loadVillages(savedKec, savedDesa, true);
                        });
                    });
                }
            });

            // Cancel -> kembali view mode, preload terkunci
            btnCancel?.addEventListener('click', () => {
                form.reset();
                setEditable(false);
                if (savedProv) {
                    loadRegencies(savedProv, savedKab, false).then(() => {
                        if (savedKab) loadDistricts(savedKab, savedKec, false).then(() => {
                            if (savedKec) loadVillages(savedKec, savedDesa, false);
                        });
                    });
                }
            });

            // Cascading (hanya terjadi di edit mode, jadi enable = true)
            selProv?.addEventListener('change', () => {
                loadRegencies(selProv.value, '', true);
                selKec.innerHTML = '<option value="">-- Pilih Kecamatan --</option>';
                selKec.disabled = true;
                selDesa.innerHTML = '<option value="">-- Pilih Desa/Kelurahan --</option>';
                selDesa.disabled = true;
            });
            selKab?.addEventListener('change', () => {
                loadDistricts(selKab.value, '', true);
                selDesa.innerHTML = '<option value="">-- Pilih Desa/Kelurahan --</option>';
                selDesa.disabled = true;
            });
            selKec?.addEventListener('change', () => loadVillages(selKec.value, '', true));

            // pastikan select ikut terkirim saat submit (sementara dibuka saat submit)
            form.addEventListener('submit', () => {
                form.querySelectorAll('select').forEach(s => s.removeAttribute('disabled'));
            });
        });
    </script>
@endpush
