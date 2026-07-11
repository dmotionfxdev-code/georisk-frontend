<div class="w-full max-w-md rounded-lg border border-line bg-surface-raised p-8 shadow-sm">
    <div class="mb-6 text-center">
        <span class="text-2xl">◎</span>
        <h1 class="mt-2 text-lg font-bold text-ink">NOVA GeoRisk</h1>
        <p class="text-sm text-ink-dim">Create your organization's workspace</p>
        <p class="mt-1 text-xs text-ink-faint">Free plan — no payment required. There is currently only one plan.</p>
    </div>

    @if ($bannerError)
        <div class="mb-4 rounded-md border border-status-red bg-status-red/10 px-3 py-2 text-sm text-status-red">
            {{ $bannerError }}
        </div>
    @endif

    <form wire:submit="submit" class="space-y-4">
        <div>
            <label for="tenantName" class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Organization / Tenant Name</label>
            <input
                type="text"
                id="tenantName"
                wire:model="form.tenantName"
                autofocus
                class="w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand"
            >
            @error('form.tenantName') <p class="mt-1 text-xs text-status-red">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="tenantEmail" class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Organization Contact Email</label>
            <input
                type="email"
                id="tenantEmail"
                wire:model="form.tenantEmail"
                class="w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand"
            >
            @error('form.tenantEmail') <p class="mt-1 text-xs text-status-red">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="tenantPhone" class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Phone (optional)</label>
                <input
                    type="text"
                    id="tenantPhone"
                    wire:model="form.tenantPhone"
                    class="w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand"
                >
                @error('form.tenantPhone') <p class="mt-1 text-xs text-status-red">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="tenantAddress" class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Address (optional)</label>
                <input
                    type="text"
                    id="tenantAddress"
                    wire:model="form.tenantAddress"
                    class="w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand"
                >
                @error('form.tenantAddress') <p class="mt-1 text-xs text-status-red">{{ $message }}</p> @enderror
            </div>
        </div>

        <hr class="border-line">

        <div>
            <label for="ownerEmail" class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Administrator Email</label>
            <input
                type="email"
                id="ownerEmail"
                wire:model="form.ownerEmail"
                class="w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand"
            >
            @error('form.ownerEmail') <p class="mt-1 text-xs text-status-red">{{ $message }}</p> @enderror
            <p class="mt-1 text-xs text-ink-faint">This becomes the Owner account for your new workspace.</p>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="ownerPassword" class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Password</label>
                <input
                    type="password"
                    id="ownerPassword"
                    wire:model="form.ownerPassword"
                    class="w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand"
                >
                @error('form.ownerPassword') <p class="mt-1 text-xs text-status-red">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="ownerPasswordConfirmation" class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Confirm Password</label>
                <input
                    type="password"
                    id="ownerPasswordConfirmation"
                    wire:model="form.ownerPasswordConfirmation"
                    class="w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand"
                >
                @error('form.ownerPasswordConfirmation') <p class="mt-1 text-xs text-status-red">{{ $message }}</p> @enderror
            </div>
        </div>
        <p class="text-xs text-ink-faint">At least 12 characters. No other complexity rule is enforced.</p>

        <label class="flex items-start gap-2 text-xs text-ink-dim">
            <input type="checkbox" wire:model="form.acceptTerms" class="mt-0.5">
            <span>I accept the Terms of Service and Privacy Policy.</span>
        </label>
        @error('form.acceptTerms') <p class="text-xs text-status-red">{{ $message }}</p> @enderror

        <button
            type="submit"
            wire:loading.attr="disabled"
            wire:target="submit"
            class="w-full rounded-md bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-brand-strong disabled:opacity-60"
        >
            <span wire:loading.remove wire:target="submit">Create workspace</span>
            <span wire:loading wire:target="submit">Creating your workspace…</span>
        </button>
    </form>

    <p class="mt-4 text-center text-xs text-ink-dim">
        Already have a workspace? <a href="{{ route('login') }}" class="font-medium text-brand-strong hover:underline">Sign in</a>
    </p>
</div>
