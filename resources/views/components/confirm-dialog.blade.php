{{-- Livewire requires a root element present even when closed — the @if
     gates the visible content inside it, not the root itself. Plain
     server-side @if, not Alpine x-show: $open is a real Livewire
     property, so a wire:click action already triggers a full re-render
     of this component. --}}
<div>
    @if ($open)
        <div class="fixed inset-0 z-[55] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/40" wire:click="cancel"></div>

            <div class="relative w-full max-w-md rounded-lg border border-line bg-surface-raised p-6 shadow-lg">
                <h2 class="text-base font-bold text-ink">{{ $title }}</h2>
                <p class="mt-2 text-sm text-ink-dim">{{ $body }}</p>

                @if ($requireTypedConfirmation)
                    <div class="mt-4">
                        <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">
                            Type "{{ $typedConfirmationText }}" to confirm
                        </label>
                        <input
                            type="text"
                            wire:model.live="typedInput"
                            class="w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand"
                        >
                    </div>
                @endif

                <div class="mt-6 flex justify-end gap-3">
                    <button
                        type="button"
                        wire:click="cancel"
                        class="rounded-md border border-line px-4 py-1.5 text-sm font-medium text-ink-dim hover:bg-surface-sunken hover:text-ink"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        wire:click="confirm"
                        @disabled(! $this->canConfirm())
                        class="rounded-md bg-status-red px-4 py-1.5 text-sm font-semibold text-white hover:opacity-90 disabled:opacity-40"
                    >
                        {{ $confirmLabel }}
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
