<div>
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold text-ink">Users</h1>
            <p class="text-sm text-ink-dim">Real data from {{ config('georisk.base_url') }}</p>
        </div>

        <x-permission-gate permission="user:invite">
            <button
                type="button"
                wire:click="$set('showInvite', true)"
                class="rounded-md bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-brand-strong"
            >
                + Invite user
            </button>
        </x-permission-gate>
    </div>

    @if ($loadError)
        <div class="rounded-lg border border-status-red bg-status-red/10 p-6 text-center text-sm text-status-red">
            {{ $loadError }}
        </div>
    @else
        <livewire:shared.data-table
            key="user-roster-table"
            :columns="[
                ['key' => 'email', 'label' => 'Email'],
                ['key' => 'role', 'label' => 'Role'],
                ['key' => 'status', 'label' => 'Status'],
                ['key' => 'last_login', 'label' => 'Last login'],
            ]"
            :rows="$this->rows()"
            :row-actions="$this->rowActions()"
            :next-cursor="$cursor"
            :has-more="$hasMore"
            :loading="$loading"
            empty-title="No users yet"
            empty-message="Invite the first teammate to this tenant."
            empty-icon="◍"
        />
    @endif

    @if ($showInvite)
        <div class="fixed inset-0 z-[55] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/40" wire:click="$set('showInvite', false)"></div>

            <div class="relative w-full max-w-sm rounded-lg border border-line bg-surface-raised p-6 shadow-lg">
                <h2 class="text-base font-bold text-ink">Invite a user</h2>

                <form wire:submit="inviteUser" class="mt-4 space-y-4">
                    <div>
                        <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Email</label>
                        <input
                            type="email"
                            wire:model="inviteEmail"
                            autofocus
                            class="w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand"
                        >
                        @error('inviteEmail') <p class="mt-1 text-xs text-status-red">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-medium uppercase tracking-wide text-ink-dim">Role</label>
                        <select
                            wire:model="inviteRole"
                            class="w-full rounded-md border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand"
                        >
                            <option value="VIEWER">Viewer</option>
                            <option value="ANALYST">Analyst</option>
                            <option value="ADMIN">Admin</option>
                            @if (auth()->user()?->role === \App\Enums\RoleName::Owner)
                                <option value="OWNER">Owner</option>
                            @endif
                        </select>
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <button
                            type="button"
                            wire:click="$set('showInvite', false)"
                            class="rounded-md border border-line px-4 py-1.5 text-sm font-medium text-ink-dim hover:bg-surface-sunken hover:text-ink"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="inviteUser"
                            class="rounded-md bg-brand px-4 py-1.5 text-sm font-semibold text-white hover:bg-brand-strong disabled:opacity-60"
                        >
                            <span wire:loading.remove wire:target="inviteUser">Send invite</span>
                            <span wire:loading wire:target="inviteUser">Sending…</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
