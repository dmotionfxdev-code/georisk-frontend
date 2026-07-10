@php
    $deltaClasses = match ($deltaDirection) {
        'up' => 'text-status-green',
        'down' => 'text-status-red',
        default => 'text-ink-faint',
    };
    $deltaGlyph = match ($deltaDirection) {
        'up' => '▲',
        'down' => '▼',
        default => '',
    };
@endphp

<div class="rounded-lg border border-line bg-surface-raised p-4">
    <div class="flex items-start justify-between">
        <p class="font-mono text-[10px] uppercase tracking-wide text-ink-faint">{{ $label }}</p>
        @if ($icon)
            <span class="text-ink-faint">{{ $icon }}</span>
        @endif
    </div>

    <p class="mt-2 text-2xl font-bold text-ink">{{ $value }}</p>

    @if ($delta)
        <p class="mt-1 text-xs font-medium {{ $deltaClasses }}">
            {{ $deltaGlyph }} {{ $delta }}
        </p>
    @endif
</div>
