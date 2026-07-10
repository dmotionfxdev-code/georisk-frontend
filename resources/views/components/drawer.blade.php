@php
    $sideClass = $side === 'left' ? 'left-0' : 'right-0';
    $enterFrom = $side === 'left' ? '-translate-x-full' : 'translate-x-full';
@endphp

<div
    x-data="{ show: false }"
    x-on:open-drawer.window="if ($event.detail === '{{ $name }}') show = true"
    x-on:keydown.escape.window="show = false"
    x-show="show"
    x-cloak
    class="fixed inset-0 z-50"
    style="display: none;"
>
    <div
        x-show="show"
        x-transition.opacity
        x-on:click="show = false"
        class="absolute inset-0 bg-black/40"
    ></div>

    <div
        x-show="show"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="{{ $enterFrom }}"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="{{ $enterFrom }}"
        class="absolute {{ $sideClass }} top-0 h-full w-full max-w-sm overflow-y-auto border-line bg-surface-raised p-6 shadow-lg {{ $side === 'left' ? 'border-r' : 'border-l' }}"
    >
        <div class="mb-4 flex items-center justify-between">
            @if ($title)
                <h2 class="text-base font-bold text-ink">{{ $title }}</h2>
            @endif
            <button type="button" x-on:click="show = false" class="text-ink-faint hover:text-ink" aria-label="Close">✕</button>
        </div>

        {{ $slot }}
    </div>
</div>
