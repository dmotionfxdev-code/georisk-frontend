<div class="w-full max-w-sm rounded-lg border border-line bg-surface-raised p-8 shadow-sm">
    <div class="mb-6 text-center">
        <span class="text-2xl">◎</span>
        <h1 class="mt-2 text-lg font-bold text-ink">NOVA GeoRisk</h1>
        <p class="text-sm text-ink-dim">Sign in to continue</p>
    </div>

    @if ($bannerError)
        <div class="mb-4 rounded-md border border-status-red bg-status-red/10 px-3 py-2 text-sm text-status-red">
            {{ $bannerError }}
        </div>
    @endif

    <form wire:submit="submit" class="space-y-4">
        <div>
            <label for="email" class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Email</label>
            <input
                type="email"
                id="email"
                wire:model="form.email"
                autofocus
                class="w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand"
            >
            @error('form.email') <p class="mt-1 text-xs text-status-red">{{ $message }}</p> @enderror
        </div>

        <div>
            <div class="mb-1 flex items-center justify-between">
                <label for="password" class="block text-xs font-medium uppercase tracking-wide text-ink-dim">Password</label>
                <a href="{{ route('password.request') }}" class="text-xs text-brand-strong hover:underline">Forgot password?</a>
            </div>
            <input
                type="password"
                id="password"
                wire:model="form.password"
                class="w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand"
            >
            @error('form.password') <p class="mt-1 text-xs text-status-red">{{ $message }}</p> @enderror
        </div>

        <button
            type="submit"
            wire:loading.attr="disabled"
            wire:target="submit"
            class="w-full rounded-md bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-brand-strong disabled:opacity-60"
        >
            <span wire:loading.remove wire:target="submit">Sign in</span>
            <span wire:loading wire:target="submit">Signing in…</span>
        </button>
    </form>

    <p class="mt-4 text-center text-xs text-ink-dim">
        New organization? <a href="{{ route('register') }}" class="font-medium text-brand-strong hover:underline">Create a workspace</a>
    </p>
</div>
