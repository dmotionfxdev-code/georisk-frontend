<div class="rounded-lg border border-line bg-surface-raised p-4">
    <div class="flex items-baseline justify-between">
        <p class="font-mono text-[10px] uppercase tracking-wide text-ink-faint">{{ $label }}</p>
        @if ($currentValue !== null)
            <p class="text-sm font-bold text-ink">{{ $currentValue }}</p>
        @endif
    </div>

    @php $heights = $heights(); @endphp

    @if (count($heights) === 0)
        <p class="mt-3 text-xs text-ink-faint">No data yet</p>
    @else
        <div class="mt-3 flex h-10 items-end gap-1" role="img" aria-label="Trend sparkline">
            @foreach ($heights as $index => $height)
                <span
                    class="{{ $index === count($heights) - 1 ? 'bg-brand' : 'bg-line' }} flex-1 rounded-t-sm"
                    style="height: {{ $height }}%"
                ></span>
            @endforeach
        </div>
    @endif
</div>
