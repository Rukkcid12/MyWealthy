import $ from 'jquery';

const form = $('#newUser');
if (form.length) {
    form.find('.reveal').on('click', function () {
        const input = $(this).prev();
        const show = input.attr('type') === 'password';
        input.attr('type', show ? 'text' : 'password');
        $(this).attr('aria-pressed', String(show)).find('i').toggleClass('bi-eye bi-eye-slash');
    });
    function refreshAccess() {
        const admin = form.find('[data-admin="1"]:checked').length > 0;
        $('#confirmAdmin').prop('hidden', !admin);
        const confirm = form.find('[name=confirm_admin]').prop('required', admin);
        if (!admin) confirm.prop('checked', false);
        $('#groupNote').text($('#active').val()==='0' ? 'Pengguna tidak dapat masuk sampai akun diaktifkan.'
            : form.find('[data-admin]:checked').length ? '' : 'Tanpa grup, pengguna hanya dapat mengakses profilnya.');
    }
    form.on('change', '[data-admin], #active', refreshAccess);
    refreshAccess();

    const areas = ['province','regency','district','village'].map(id => document.getElementById(id));
    const paths = ['regencies','districts','villages'];
    let revision = 0;
    async function populate(index, restore = false) {
        const current = ++revision;
        $('#areaMessage').text('');
        for (const child of areas.slice(index+1)) {
            child.disabled = true;
            child.replaceChildren(new Option('Pilih wilayah',''));
        }
        const id = areas[index].value;
        if (!id || index === paths.length) return;
        const next = areas[index+1];
        next.options[0].text = 'Memuat…';
        try {
            const response = await fetch('/get-'+paths[index]+'/'+encodeURIComponent(id), { headers: {Accept:'application/json'} });
            if (!response.ok) throw Error();
            const entries = await response.json();
            if (current !== revision) return;
            next.options[0].text = entries.length ? 'Pilih wilayah' : 'Tidak ada data';
            for (const row of entries) next.add(new Option(row[next.id+'_name'],row.id));
            next.disabled = !entries.length;
            if (restore && next.dataset.initial) {
                next.value = next.dataset.initial;
                await populate(index+1,true);
            }
        } catch {
            if (current !== revision) return;
            next.options[0].text = 'Tidak tersedia';
            $('#areaMessage').text('Wilayah gagal dimuat. Pilih ulang wilayah sebelumnya.');
        }
    }
    areas.slice(0,-1).forEach((area,i)=>area.addEventListener('change',()=>populate(i)));
    populate(0,true);
}
