@if (app()->environment('testing') && !Vite::isRunningHot())
    {{-- Keep the UAT panel usable when separate asset requests fail. --}}
    <style>{!! Vite::content('resources/css/app.css') !!}</style>
    <script type="module">{!! str_ireplace('</script', '<\/script', Vite::content('resources/js/app.js')) !!}</script>
@else
    @vite(['resources/css/app.css', 'resources/js/app.js'])
@endif
@livewireStyles
