<div class="w-full max-w-sm rounded-lg border border-line bg-surface-raised p-8 shadow-sm">
    <div class="mb-6 text-center">
        <span class="text-2xl">◎</span>
        <h1 class="mt-2 text-lg font-bold text-ink">Choose a new password</h1>
    </div>

    @if ($bannerError)
        <div class="mb-4 rounded-md border border-status-red bg-status-red/10 px-3 py-2 text-sm text-status-red">
            {{ $bannerError }}
        </div>
    @endif

    @if ($done)
        <div class="rounded-md border border-status-green bg-status-green/10 px-3 py-3 text-sm text-status-green">
            Your password has been reset.
        </div>
        <p class="mt-4 text-center text-xs text-ink-dim">
            <a href="{{ route('login') }}" class="font-medium text-brand-strong hover:underline">Continue to sign in →</a>
        </p>
    @else
        <form wire:submit="submit" class="space-y-4">
            <div>
                <label for="newPassword" class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">New password</label>
                <input
                    type="password"
                    id="newPassword"
                    wire:model="newPassword"
                    autofocus
                    class="w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand"
                >
                @error('newPassword') <p class="mt-1 text-xs text-status-red">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="newPasswordConfirmation" class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Confirm new password</label>
                <input
                    type="password"
                    id="newPasswordConfirmation"
                    wire:model="newPasswordConfirmation"
                    class="w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand"
                >
                @error('newPasswordConfirmation') <p class="mt-1 text-xs text-status-red">{{ $message }}</p> @enderror
            </div>
            <p class="text-xs text-ink-faint">At least 12 characters.</p>

            <button
                type="submit"
                wire:loading.attr="disabled"
                wire:target="submit"
                class="w-full rounded-md bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-brand-strong disabled:opacity-60"
            >
                <span wire:loading.remove wire:target="submit">Reset password</span>
                <span wire:loading wire:target="submit">Resetting…</span>
            </button>
        </form>
    @endif

    <p class="mt-4 text-center text-xs text-ink-dim">
        <a href="{{ route('login') }}" class="font-medium text-brand-strong hover:underline">← Back to sign in</a>
    </p>
</div>
