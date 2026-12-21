import Chart from 'chart.js/auto';
import { replaceIcon } from './icons';

window.Chart = Chart;

const side = document.getElementById('mwSide');
if (side) {
    const mobile = matchMedia('(max-width: 980px)');
    const toggle = document.getElementById('mwToggle');
    const shade = document.getElementById('mwShade');

    function setOpen(open) {
        document.body.classList.toggle('navOpen', open);
        toggle.setAttribute('aria-expanded', String(open));
        side.inert = mobile.matches && !open;
        shade.hidden = !open || !mobile.matches;
    }

    function reset() {
        setOpen(!mobile.matches && localStorage.mwNav !== 'closed');
    }

    reset();
    mobile.addEventListener('change', reset);
    for (const element of [toggle, shade]) {
        element.addEventListener('click', () => {
            const open = !document.body.classList.contains('navOpen');
            setOpen(open);
            if (!mobile.matches) localStorage.mwNav = open ? 'open' : 'closed';
            if (mobile.matches && open) side.querySelector('.mwBrand')?.focus();
        });
    }

    side.querySelectorAll('summary').forEach(summary => summary.addEventListener('click', event => {
        if (mobile.matches || document.body.classList.contains('navOpen')) return;
        event.preventDefault();
        setOpen(true);
        summary.parentElement.open = true;
        summary.scrollIntoView({ block: 'nearest' });
    }));

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && mobile.matches) {
            setOpen(false);
            toggle.focus();
        }
    });
}

const showPassword = document.getElementById('showPassword');
showPassword?.addEventListener('click', () => {
    const password = document.getElementById('password');
    const visible = password.type === 'password';
    password.type = visible ? 'text' : 'password';
    showPassword.setAttribute('aria-pressed', String(visible));
    replaceIcon(showPassword.querySelector('.mw-icon'), visible ? 'eye-slash' : 'eye');
});

const loginForm = document.getElementById('loginForm');
loginForm?.addEventListener('submit', () => {
    const button = loginForm.querySelector(':scope [type=submit]');
    button.disabled = true;
    button.textContent = 'Memeriksa…';
});
window.addEventListener('pageshow', () => {
    const button = loginForm?.querySelector(':scope [type=submit]');
    if (button) {
        button.disabled = false;
        button.textContent = 'Masuk';
    }
});
