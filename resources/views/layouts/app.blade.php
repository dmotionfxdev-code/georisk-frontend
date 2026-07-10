<!DOCTYPE html>
<html lang="en" class="{{ (request()->cookie('theme') === 'dark') ? 'dark' : '' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'NOVA GeoRisk' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body
    x-data="{ sidebarCollapsed: localStorage.getItem('georisk.sidebarCollapsed') === '1' }"
    x-effect="localStorage.setItem('georisk.sidebarCollapsed', sidebarCollapsed ? '1' : '0')"
    class="min-h-screen bg-surface text-ink antialiased"
>
    <div class="flex min-h-screen">
        <x-sidebar :active="$activeSection ?? ''" />

        <div class="flex min-h-screen flex-1 flex-col min-w-0">
            @livewire('shared.top-bar')

            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                @isset($breadcrumbs)
                    <x-breadcrumbs :items="$breadcrumbs" />
                @endisset

                {{ $slot }}
            </main>
        </div>
    </div>

    {{-- Wave 1: global, mounted once — any page dispatches 'toast' / 'open-confirm' without knowing these exist. --}}
    @livewire('shared.toast-notification')
    @livewire('shared.confirm-dialog')

    @livewireScripts
</body>
</html>
