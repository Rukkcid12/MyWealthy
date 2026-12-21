<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'MyWealthy') }}</title>

        <!-- Scripts -->
        @include('layouts.assets')
    </head>
    <body class="antialiased">
        <div class="min-h-screen flex flex-col items-center justify-center bg-[var(--mw-bg)] px-4 py-8">
            <a href="{{ route('login') }}" class="mb-6 flex items-center gap-3 text-xl font-extrabold text-[var(--mw-ink)]">
                @include('layouts.mark') MyWealthy
            </a>
            <div class="mw-guest-card w-full sm:max-w-md px-6 py-6 sm:px-8">
                {{ $slot }}
            </div>
        </div>
        @include('layouts.loading-overlay')
        @livewireScripts
    </body>
</html>
