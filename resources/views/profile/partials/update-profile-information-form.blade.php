 {{--<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
            {{ __('Profile Information') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
            {{ __("Update your account's profile information and email address.") }}
        </p>
    </header>

    {{-- tombol verifikasi email bawaan --}}
    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    {{-- ====================== FORM PROFIL ====================== --}}
    {{-- ========== FORM: INFORMASI UMUM ========== --}}
    <form id="formGeneral" method="post" action="{{ route('profile.update') }}" class="space-y-4" enctype="multipart/form-data">
    @csrf @method('patch')

    <div class="flex items-center gap-2">
        <button type="button" data-edit class="px-3 py-1 rounded bg-indigo-600 text-white">Update</button>
        <button type="submit" data-save class="px-3 py-1 rounded bg-emerald-600 text-white" disabled>Save</button>
        <button type="button" data-cancel class="px-3 py-1 rounded bg-gray-600 text-white hidden">Cancel</button>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
        <x-input-label for="first_name" :value="__('Nama Depan')" />
        <input id="first_name" name="first_name" type="text" class="mt-1 block w-full rounded-md
                border-gray-700 bg-gray-800 text-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                value="{{ old('first_name', $user->first_name) }}" readonly />
        </div>

        <div>
        <x-input-label for="last_name" :value="__('Nama Belakang')" />
        <input id="last_name" name="last_name" type="text" class="mt-1 block w-full rounded-md
                border-gray-700 bg-gray-800 text-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                value="{{ old('last_name', $user->last_name) }}" readonly />
        </div>

        <div class="md:col-span-2">
        <x-input-label for="email" :value="__('Email')" />
        <input id="email" name="email" type="email" class="mt-1 block w-full rounded-md
                border-gray-700 bg-gray-800 text-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                value="{{ old('email', $user->email) }}" readonly />
        </div>

        <div class="md:col-span-2">
        <x-input-label for="phone" :value="__('Nomor HP')" />
        <input id="phone" name="phone" type="text" class="mt-1 block w-full rounded-md
                border-gray-700 bg-gray-800 text-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                value="{{ old('phone', $user->phone) }}" readonly />
        </div>
    </div>

    <div>
        <x-input-label for="bio" :value="__('Bio')" />
        <textarea id="bio" name="bio" rows="4" class="mt-1 block w-full rounded-md
                border-gray-700 bg-gray-800 text-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                readonly>{{ old('bio', $user->bio) }}</textarea>
    </div>
    </form>

    <hr class="my-6 border-gray-700">

    {{-- ========== FORM: ALAMAT ========== --}}
    <form id="formAddress" method="post" action="{{ route('profile.update') }}" class="space-y-4">
    @csrf @method('patch')

    <div class="flex items-center gap-2">
        <button type="button" data-edit class="px-3 py-1 rounded bg-indigo-600 text-white">Update</button>
        <button type="submit" data-save class="px-3 py-1 rounded bg-emerald-600 text-white" disabled>Save</button>
        <button type="button" data-cancel class="px-3 py-1 rounded bg-gray-600 text-white hidden">Cancel</button>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="md:col-span-2">
        <x-input-label for="address_street" :value="__('Alamat Jalan')" />
        <input id="address_street" name="address_street" type="text" class="mt-1 block w-full rounded-md
                border-gray-700 bg-gray-800 text-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                value="{{ old('address_street', $user->address_street) }}" readonly />
        </div>

        <div>
        <x-input-label for="address_rt" :value="__('RT')" />
        <input id="address_rt" name="address_rt" type="text" class="mt-1 block w-full rounded-md
                border-gray-700 bg-gray-800 text-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                value="{{ old('address_rt', $user->address_rt) }}" readonly />
        </div>

        <div>
        <x-input-label for="address_rw" :value="__('RW')" />
        <input id="address_rw" name="address_rw" type="text" class="mt-1 block w-full rounded-md
                border-gray-700 bg-gray-800 text-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                value="{{ old('address_rw', $user->address_rw) }}" readonly />
        </div>

        <div>
        <x-input-label for="address_hamlet" :value="__('Dusun')" />
        <input id="address_hamlet" name="address_hamlet" type="text" class="mt-1 block w-full rounded-md
                border-gray-700 bg-gray-800 text-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                value="{{ old('address_hamlet', $user->address_hamlet) }}" readonly />
        </div>

        <div>
        <x-input-label for="address_village" :value="__('Desa')" />
        <input id="address_village" name="address_village" type="text" class="mt-1 block w-full rounded-md
                border-gray-700 bg-gray-800 text-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                value="{{ old('address_village', $user->address_village) }}" readonly />
        </div>

        <div>
        <x-input-label for="address_postal_code" :value="__('Kode Pos')" />
        <input id="address_postal_code" name="address_postal_code" type="text" class="mt-1 block w-full rounded-md
                border-gray-700 bg-gray-800 text-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                value="{{ old('address_postal_code', $user->address_postal_code) }}" readonly />
        </div>

        <div>
        <x-input-label for="address_district" :value="__('Kecamatan')" />
        <input id="address_district" name="address_district" type="text" class="mt-1 block w-full rounded-md
                border-gray-700 bg-gray-800 text-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                value="{{ old('address_district', $user->address_district) }}" readonly />
        </div>

        <div>
        <x-input-label for="address_regency" :value="__('Kabupaten/Kota')" />
        <input id="address_regency" name="address_regency" type="text" class="mt-1 block w-full rounded-md
                border-gray-700 bg-gray-800 text-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                value="{{ old('address_regency', $user->address_regency) }}" readonly />
        </div>

        <div>
        <x-input-label for="address_province" :value="__('Provinsi')" />
        <input id="address_province" name="address_province" type="text" class="mt-1 block w-full rounded-md
                border-gray-700 bg-gray-800 text-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                value="{{ old('address_province', $user->address_province) }}" readonly />
        </div>

        <div>
        <x-input-label for="address_country" :value="__('Negara')" />
        <input id="address_country" name="address_country" type="text" class="mt-1 block w-full rounded-md
                border-gray-700 bg-gray-800 text-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                value="{{ old('address_country', $user->address_country) }}" readonly />
        </div>
    </div>
    </form>

    {{-- ===== JS kecil untuk toggle tiap form ===== --}}
    <script>
    function wireInlineEditor(formId){
    const form = document.getElementById(formId);
    const btnEdit   = form.querySelector('[data-edit]');
    const btnSave   = form.querySelector('[data-save]');
    const btnCancel = form.querySelector('[data-cancel]');
    const fields = form.querySelectorAll('input:not([type=hidden]), textarea');

    const setEditable = (on) => {
        fields.forEach(el => {
        if (el.name === '_token' || el.name === '_method') return;
        el.readOnly = !on;
        el.classList.toggle('bg-white', on);
        el.classList.toggle('text-gray-900', on);
        el.classList.toggle('bg-gray-800', !on);
        el.classList.toggle('text-gray-300', !on);
        });
        btnSave.disabled = !on;
        btnCancel.classList.toggle('hidden', !on);
        btnEdit.classList.toggle('hidden', on);
    };

    setEditable(false);
    btnEdit.addEventListener('click', () => { setEditable(true); (fields[0]||{}).focus?.(); });
    btnCancel.addEventListener('click', () => { form.reset(); setEditable(false); });
    }

    document.addEventListener('DOMContentLoaded', () => {
    wireInlineEditor('formGeneral');
    wireInlineEditor('formAddress');
    });
    </script>


    {{-- ========= JS: Toggle Edit Mode (tanpa Alpine) ========= --}}
    <script>
      document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('profileForm');
        const btnEdit = document.getElementById('btnEdit');
        const btnSaveTop = document.getElementById('btnSave');
        const btnSaveBottom = document.getElementById('btnSaveBottom');
        const btnCancel = document.getElementById('btnCancel');

        const fields = form.querySelectorAll('input:not([type=hidden]), textarea, select');

        function setEditable(on) {
          // toggle readonly/disabled + styling
          fields.forEach(el => {
            if (el.name === '_token' || el.name === '_method') return;
            if (el.type === 'file') {
              el.disabled = !on;
            } else {
              el.readOnly = !on;
              el.classList.toggle('bg-white', on);
              el.classList.toggle('text-gray-900', on);
              el.classList.toggle('dark:bg-gray-900', on);
              el.classList.toggle('dark:text-gray-100', on);

              el.classList.toggle('bg-gray-800', !on);
              el.classList.toggle('text-gray-300', !on);
            }
          });
          btnSaveTop.disabled = !on;
          btnSaveBottom.disabled = !on;
          btnCancel.classList.toggle('hidden', !on);
          btnEdit.classList.toggle('hidden', on);
        }

        // default readonly
        setEditable(false);

        btnEdit.addEventListener('click', () => {
          setEditable(true);
          // fokus ke kolom pertama
          const first = form.querySelector('input[readonly=false], textarea[readonly=false]');
          (first || form.querySelector('input,textarea'))?.focus();
        });

        btnCancel.addEventListener('click', () => {
          // kembali readonly + rollback nilai ke nilai awal (tanpa reload)
          form.reset();
          setEditable(false);
        });
      });
    </script>
</section>--}}
