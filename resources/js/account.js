import { replaceIcon } from './icons';

const form = document.getElementById('newUser');
if (form) {
    form.querySelectorAll('.reveal').forEach(button => button.addEventListener('click', () => {
        const input = button.previousElementSibling;
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(show));
        replaceIcon(button.querySelector('.mw-icon'), show ? 'eye-slash' : 'eye');
    }));

    function refreshAccess() {
        const admin = !!form.querySelector('[data-admin="1"]:checked');
        document.getElementById('confirmAdmin').hidden = !admin;
        const confirm = form.querySelector('[name=confirm_admin]');
        confirm.required = admin;
        if (!admin) confirm.checked = false;
        document.getElementById('groupNote').textContent = document.getElementById('active').value === '0'
            ? 'Pengguna tidak dapat masuk sampai akun diaktifkan.'
            : form.querySelector('[data-admin]:checked') ? '' : 'Tanpa grup, pengguna hanya dapat mengakses profilnya.';
    }

    form.addEventListener('change', event => {
        if (event.target.matches('[data-admin], #active')) refreshAccess();
    });
    refreshAccess();

    const areas = ['province', 'regency', 'district', 'village'].map(id => document.getElementById(id));
    const paths = ['regencies', 'districts', 'villages'];
    let revision = 0;

    async function populate(index, restore = false) {
        const current = ++revision;
        document.getElementById('areaMessage').textContent = '';
        for (const child of areas.slice(index + 1)) {
            child.disabled = true;
            child.replaceChildren(new Option('Pilih wilayah', ''));
        }
        const id = areas[index].value;
        if (!id || index === paths.length) return;
        const next = areas[index + 1];
        next.options[0].text = 'Memuat…';
        try {
            const response = await fetch('/get-' + paths[index] + '/' + encodeURIComponent(id), {
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) throw Error();
            const entries = await response.json();
            if (current !== revision) return;
            next.options[0].text = entries.length ? 'Pilih wilayah' : 'Tidak ada data';
            for (const row of entries) next.add(new Option(row[next.id + '_name'], row.id));
            next.disabled = !entries.length;
            if (restore && next.dataset.initial) {
                next.value = next.dataset.initial;
                await populate(index + 1, true);
            }
        } catch {
            if (current !== revision) return;
            next.options[0].text = 'Tidak tersedia';
            document.getElementById('areaMessage').textContent = 'Wilayah gagal dimuat. Pilih ulang wilayah sebelumnya.';
        }
    }

    areas.slice(0, -1).forEach((area, index) => area.addEventListener('change', () => populate(index)));
    populate(0, true);
}
