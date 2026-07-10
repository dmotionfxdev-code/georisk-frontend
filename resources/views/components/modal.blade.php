@php
    $widths = ['sm' => 'max-w-sm', 'md' => 'max-w-md', 'lg' => 'max-w-lg', 'xl' => 'max-w-xl'];
    $widthClass = $widths[$maxWidth] ?? $widths['md'];
@endphp

<div
    x-data="{ show: false }"
    x-on:open-modal.window="if ($event.detail === '{{ $name }}') show = true"
    x-on:keydown.escape.window="show = false"
    x-show="show"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4"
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
        x-transition
        class="relative w-full {{ $widthClass }} rounded-lg border border-line bg-surface-raised p-6 shadow-lg"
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
