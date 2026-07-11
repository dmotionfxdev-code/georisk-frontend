<div>
    <div class="mb-6">
        <h1 class="text-xl font-bold text-ink">Profile</h1>
        <p class="text-sm text-ink-dim">Real account data from GET /users/me — this backend stores no display name, avatar, or bio field.</p>
    </div>

    @if ($loadError)
        <div class="rounded-md border border-status-red bg-status-red/10 px-3 py-2 text-sm text-status-red">{{ $loadError }}</div>
    @elseif (! $loaded)
        <x-loading-state variant="default" :rows="4" />
    @else
        <div class="mb-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="rounded-lg border border-line bg-surface-raised p-4">
                <h2 class="mb-3 text-sm font-semibold text-ink">Account</h2>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-ink-dim">Email</dt><dd class="text-ink">{{ $profile->email }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-dim">Role</dt><dd class="text-ink">{{ $profile->roleName->label() }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-dim">Status</dt><dd><x-status-chip :status="$profile->status" /></dd></div>
                    <div class="flex justify-between"><dt class="text-ink-dim">Member since</dt><dd class="text-ink">{{ $profile->createdAt->diffForHumans() }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ink-dim">Last login</dt><dd class="text-ink">{{ $profile->lastLoginAt?->diffForHumans() ?? 'Never recorded' }}</dd></div>
                </dl>
            </div>

            <div class="rounded-lg border border-line bg-surface-raised p-4">
                <h2 class="mb-3 text-sm font-semibold text-ink">Change password</h2>

                @if ($passwordError)
                    <div class="mb-3 rounded-md border border-status-red bg-status-red/10 px-3 py-2 text-xs text-status-red">{{ $passwordError }}</div>
                @endif

                <form wire:submit="changePassword" class="space-y-3">
                    <div>
                        <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Current password</label>
                        <input type="password" wire:model="currentPassword" class="w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink">
                        @error('currentPassword') <p class="mt-1 text-xs text-status-red">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">New password</label>
                        <input type="password" wire:model="newPassword" class="w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink">
                        @error('newPassword') <p class="mt-1 text-xs text-status-red">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Confirm new password</label>
                        <input type="password" wire:model="newPasswordConfirmation" class="w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink">
                        @error('newPasswordConfirmation') <p class="mt-1 text-xs text-status-red">{{ $message }}</p> @enderror
                    </div>
                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        wire:target="changePassword"
                        class="w-full rounded-md bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-brand-strong disabled:opacity-60"
                    >
                        <span wire:loading.remove wire:target="changePassword">Update password</span>
                        <span wire:loading wire:target="changePassword">Updating…</span>
                    </button>
                </form>
            </div>
        </div>
    @endif
</div>
