const root = document.documentElement;
const themeSelect = document.getElementById('mwThemeSelect');
const systemTheme = window.matchMedia('(prefers-color-scheme: dark)');
const supportedThemes = new Set(['default', 'light', 'dark']);

function applyTheme(preference, notify = true) {
    if (!supportedThemes.has(preference)) {
        throw new RangeError(`Unsupported theme preference: ${preference}`);
    }

    const dark = preference === 'dark' || (preference === 'default' && systemTheme.matches);
    root.dataset.themePreference = preference;
    root.classList.toggle('dark', dark);

    if (themeSelect) themeSelect.value = preference;
    if (notify) {
        window.dispatchEvent(new CustomEvent('mywealthy:theme-changed', {
            detail: { preference, dark },
        }));
    }
}

if (themeSelect) {
    themeSelect.value = root.dataset.themePreference || 'default';
    themeSelect.addEventListener('change', () => {
        const preference = themeSelect.value;
        applyTheme(preference);

        try {
            window.localStorage.setItem('mywealthy.theme', preference);
        } catch (error) {
            console.error('Unable to save the theme preference.', error);
        }
    });
}

const handleSystemThemeChange = () => {
    if (root.dataset.themePreference === 'default') applyTheme('default');
};

if (typeof systemTheme.addEventListener === 'function') {
    systemTheme.addEventListener('change', handleSystemThemeChange);
} else {
    systemTheme.addListener(handleSystemThemeChange);
}
