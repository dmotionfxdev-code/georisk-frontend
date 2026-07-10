<div class="rounded-lg border border-dashed border-line bg-surface-raised p-10 text-center">
    <div class="mb-2 text-2xl text-ink-faint">{{ $icon }}</div>
    <p class="text-sm font-medium text-ink">{{ $title }}</p>
    @if ($message)
        <p class="mt-1 text-xs text-ink-dim">{{ $message }}</p>
    @endif
    @isset($slot)
        @if (trim((string) $slot) !== '')
            <div class="mt-4">{{ $slot }}</div>
        @endif
    @endisset
</div>
