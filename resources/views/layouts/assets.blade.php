<script>
    (() => {
        const supportedThemes = ['default', 'light', 'dark'];
        let preference = 'default';

        try {
            const savedPreference = localStorage.getItem('mywealthy.theme');
            if (supportedThemes.includes(savedPreference)) preference = savedPreference;
        } catch (error) {
            console.error('Unable to read the saved theme preference.', error);
        }

        const systemPrefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        const useDarkTheme = preference === 'dark' || (preference === 'default' && systemPrefersDark);
        document.documentElement.dataset.themePreference = preference;
        document.documentElement.classList.toggle('dark', useDarkTheme);
    })();
</script>
@if (app()->environment('testing') && !Vite::isRunningHot())
    {{-- Keep the UAT panel usable when separate asset requests fail. --}}
    <style>{!! Vite::content('resources/css/app.css') !!}</style>
    <script type="module">{!! str_ireplace('</script', '<\/script', Vite::content('resources/js/app.js')) !!}</script>
@else
    @vite(['resources/css/app.css', 'resources/js/app.js'])
@endif
@livewireStyles
