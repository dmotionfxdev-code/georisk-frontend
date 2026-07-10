<div class="pointer-events-none fixed bottom-4 right-4 z-[60] flex w-full max-w-sm flex-col gap-2">
    @foreach ($toasts as $toast)
        @php
            $toneClasses = match ($toast['severity']) {
                'success' => 'border-status-green text-status-green',
                'error' => 'border-status-red text-status-red',
                'warning' => 'border-status-amber text-status-amber',
                default => 'border-line text-ink',
            };
        @endphp
        <div
            wire:key="toast-{{ $toast['id'] }}"
            x-data
            x-init="setTimeout(() => $wire.dismiss('{{ $toast['id'] }}'), 6000)"
            class="pointer-events-auto flex items-start gap-3 rounded-lg border bg-surface-raised px-4 py-3 text-sm shadow-lg {{ $toneClasses }}"
        >
            <span class="flex-1">{{ $toast['message'] }}</span>
            <button
                type="button"
                wire:click="dismiss('{{ $toast['id'] }}')"
                class="text-ink-faint hover:text-ink"
                aria-label="Dismiss"
            >
                ✕
            </button>
        </div>
    @endforeach
</div>
