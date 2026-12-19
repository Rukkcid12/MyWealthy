<section>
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

    {{-- ========== FORM: INFORMASI UMUM ========== --}}
    <form id="formGeneral" method="post" action="{{ route('profile.update') }}" class="space-y-4"
        enctype="multipart/form-data">
        @csrf @method('patch')

        <div class="flex items-center gap-2">
            <button type="button" data-edit
                class="px-3 py-1 rounded bg-indigo-600 text-white hover:bg-indigo-700">Update</button>
            <button type="submit" data-save class="px-3 py-1 rounded bg-emerald-600 text-white hover:bg-emerald-700"
                disabled>Save</button>
            <button type="button" data-cancel
                class="px-3 py-1 rounded bg-gray-600 text-white hover:bg-gray-700 hidden">Cancel</button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <x-input-label for="first_name" :value="__('Nama Depan')" />
                <input id="first_name" name="first_name" type="text"
                    class="mt-1 block w-full rounded-md
                    border-gray-700 bg-gray-800 text-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                    value="{{ old('first_name', $user->first_name) }}" readonly />
            </div>

            <div>
                <x-input-label for="last_name" :value="__('Nama Belakang')" />
                <input id="last_name" name="last_name" type="text"
                    class="mt-1 block w-full rounded-md
                    border-gray-700 bg-gray-800 text-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                    value="{{ old('last_name', $user->last_name) }}" readonly />
            </div>

            <div class="md:col-span-2">
                <x-input-label for="email" :value="__('Email')" />
                <input id="email" name="email" type="email"
                    class="mt-1 block w-full rounded-md
                    border-gray-700 bg-gray-800 text-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                    value="{{ old('email', $user->email) }}" readonly />
            </div>

            <div class="md:col-span-2">
                <x-input-label for="phone" :value="__('Nomor HP')" />
                <input id="phone" name="phone" type="text"
                    class="mt-1 block w-full rounded-md
                    border-gray-700 bg-gray-800 text-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                    value="{{ old('phone', $user->phone) }}" readonly />
            </div>
        </div>

        <div>
            <x-input-label for="bio" :value="__('Bio')" />
            <textarea id="bio" name="bio" rows="4"
                class="mt-1 block w-full rounded-md
                border-gray-700 bg-gray-800 text-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                readonly>{{ old('bio', $user->bio) }}</textarea>
        </div>
    </form>

    <hr class="my-6 border-gray-700">

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('formGeneral');
            if (!form) return;

            const btnEdit = form.querySelector('[data-edit]');
            const btnSave = form.querySelector('[data-save]');
            const btnCancel = form.querySelector('[data-cancel]');
            const fields = form.querySelectorAll('input:not([type=hidden]), textarea');

            const setEditable = (on) => {
                fields.forEach(el => {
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

            btnEdit.addEventListener('click', () => {
                setEditable(true);
                (fields[0] || {}).focus?.();
            });

            btnCancel.addEventListener('click', () => {
                form.reset();
                setEditable(false);
            });
        });
    </script>

</section>
