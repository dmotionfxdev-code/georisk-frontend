<div wire:init="load">
    <div class="mb-6">
        <h1 class="text-xl font-bold text-ink">Notification Center</h1>
        <p class="text-sm text-ink-dim">
            Real delivery records from the Early Warning Engine — a threshold-based alerting system
            (an <x-permission-gate permission="alert_rule:view"><button type="button" wire:click="switchTab('alert-rules')" class="underline">Alert Rule</button></x-permission-gate>
            crosses a real metric threshold, dispatched to whichever channels a Subscription names), not an
            automatic "your job finished" notifier — the backend has no such event hook yet.
        </p>
    </div>

    <div class="mb-4 flex gap-1 border-b border-line">
        <button type="button" wire:click="switchTab('notifications')" class="border-b-2 px-3 py-2 text-sm font-medium {{ $tab === 'notifications' ? 'border-brand text-brand-strong' : 'border-transparent text-ink-dim hover:text-ink' }}">
            Notifications
        </button>
        <button type="button" wire:click="switchTab('alert-rules')" class="border-b-2 px-3 py-2 text-sm font-medium {{ $tab === 'alert-rules' ? 'border-brand text-brand-strong' : 'border-transparent text-ink-dim hover:text-ink' }}">
            Alert Rules &amp; Channels
        </button>
    </div>

    @if ($loadError)
        <div class="mb-4 rounded-md border border-status-red bg-status-red/10 px-3 py-2 text-sm text-status-red">{{ $loadError }}</div>
    @endif
    @if ($flashMessage)
        <div class="mb-4 rounded-md border border-status-green bg-status-green/10 px-3 py-2 text-sm text-status-green">{{ $flashMessage }}</div>
    @endif
    @if ($actionError)
        <div class="mb-4 rounded-md border border-status-red bg-status-red/10 px-3 py-2 text-sm text-status-red">{{ $actionError }}</div>
    @endif

    {{-- ============ NOTIFICATIONS TAB ============ --}}
    <div @if ($tab !== 'notifications') style="display:none" @endif>
        @if (! $loaded && ! $loadError)
            <x-loading-state variant="table" :rows="4" />
        @else
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-3 text-sm">
                    <span class="rounded-full bg-brand-soft px-2.5 py-0.5 font-mono text-xs font-semibold text-brand-strong">
                        {{ $this->unreadCount() }} unread
                    </span>
                    <span class="text-ink-dim">{{ count($notifications) }} loaded</span>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" wire:click="markAllRead" class="rounded-md border border-line px-3 py-1.5 text-xs font-medium text-ink-dim hover:bg-surface-sunken hover:text-ink">
                        Mark all as read
                    </button>
                </div>
            </div>

            <p class="mb-3 text-xs text-ink-dim">
                Read/unread is tracked for your current browser session only — the real backend has no
                per-user read-state field, so this does not sync across devices or persist after logout.
                Deletion is not offered: the backend has no delete endpoint for a Notification (an immutable
                delivery record).
            </p>

            @if (count($notifications) === 0)
                <x-empty-state icon="⚑" title="No notifications yet" message="Configure an Alert Rule and a Subscription, then trigger evaluation from the Alert Rules tab — this is the only way a real notification is created." />
            @else
                <div class="space-y-2">
                    @foreach ($notifications as $n)
                        <div class="flex items-start justify-between gap-3 rounded-lg border p-3 {{ $this->isRead($n->id) ? 'border-line bg-surface' : 'border-brand-soft bg-brand-soft/20' }}">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded px-1.5 py-0.5 font-mono text-[10px] font-bold uppercase {{ match($n->severity->tone()) { 'red' => 'bg-status-red text-white', 'amber' => 'bg-status-amber text-white', default => 'bg-status-neutral text-ink' } }}">
                                        {{ $n->severity->label() }}
                                    </span>
                                    <x-status-chip :status="$n->status" />
                                    <span class="font-mono text-[10px] text-ink-faint">{{ $n->channel->label() }}</span>
                                    @unless ($this->isRead($n->id))
                                        <span class="h-1.5 w-1.5 rounded-full bg-brand-strong" title="Unread"></span>
                                    @endunless
                                </div>
                                <p class="mt-1 text-sm text-ink">{{ $n->message }}</p>
                                <p class="mt-1 text-xs text-ink-dim">
                                    {{ $n->metricCode }} {{ $n->operator }} {{ $n->threshold }} — actual: {{ number_format($n->triggeredValue, 4) }}
                                    &middot; <a href="{{ route('assessments.show', $n->assessmentId) }}" class="hover:underline">assessment</a>
                                    &middot; {{ $n->createdAt->diffForHumans() }}
                                </p>
                                @if ($n->error)
                                    <p class="mt-1 text-xs text-status-red">{{ $n->error }}</p>
                                @endif
                            </div>
                            @unless ($this->isRead($n->id))
                                <button type="button" wire:click="markRead('{{ $n->id }}')" class="shrink-0 rounded-md border border-line px-2 py-1 text-xs font-medium text-ink-dim hover:bg-surface-sunken hover:text-ink">
                                    Mark read
                                </button>
                            @endunless
                        </div>
                    @endforeach
                </div>

                @if ($notificationsHasMore)
                    <button type="button" wire:click="loadMore" wire:loading.attr="disabled" class="mt-3 w-full rounded-md border border-line py-2 text-sm text-ink-dim hover:bg-surface-sunken hover:text-ink disabled:opacity-60">
                        Load more
                    </button>
                @endif
            @endif
        @endif
    </div>

    {{-- ============ ALERT RULES & CHANNELS TAB ============ --}}
    <div @if ($tab !== 'alert-rules') style="display:none" @endif>
        <div class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div class="rounded-lg border border-line bg-surface-raised p-3 text-xs">
                <p class="font-semibold text-ink">Email (spec §4)</p>
                <p class="mt-1 text-ink-dim">Real SMTP integration (<code>SmtpEmailNotificationChannel</code>) — currently unconfigured in this environment (<code>SMTP_HOST</code> unset), so any Email-channel dispatch honestly fails immediately rather than pretending to send.</p>
            </div>
            <div class="rounded-lg border border-line bg-surface-raised p-3 text-xs">
                <p class="font-semibold text-ink">SMS (spec §5)</p>
                <p class="mt-1 text-ink-dim">SMS notifications are not yet configured. This is a deliberate, permanent stub in the backend — no SMS gateway has ever been integrated.</p>
            </div>
        </div>

        {{-- Trigger real evaluation --}}
        <x-permission-gate permission="notification:manage">
            <div class="mb-6 rounded-lg border border-line bg-surface-raised p-4">
                <h2 class="mb-2 text-sm font-semibold text-ink">Evaluate Alert Rules for an assessment</h2>
                <p class="mb-3 text-xs text-ink-dim">The only real action that creates a Notification — reads this assessment's actual current metric values and dispatches any rule whose threshold is crossed.</p>
                <div class="flex flex-wrap items-center gap-2">
                    <select wire:model="evaluateAssessmentId" class="rounded-md border border-line bg-surface px-3 py-1.5 text-sm">
                        <option value="">Choose an assessment…</option>
                        @foreach ($assessmentOptions as $a)
                            <option value="{{ $a->id }}">{{ $a->name }}</option>
                        @endforeach
                    </select>
                    <button type="button" wire:click="evaluateAlertRules" wire:loading.attr="disabled" wire:target="evaluateAlertRules" class="rounded-md bg-brand px-3 py-1.5 text-sm font-medium text-white hover:opacity-90 disabled:opacity-60">
                        Evaluate now
                    </button>
                </div>
            </div>
        </x-permission-gate>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            {{-- Alert Rules --}}
            <div>
                <h2 class="mb-2 text-sm font-semibold text-ink">Alert Rules</h2>
                <x-permission-gate permission="alert_rule:manage">
                    <div class="mb-3 space-y-2 rounded-lg border border-line bg-surface-raised p-3">
                        <input type="text" wire:model="newRuleName" placeholder="Name" class="w-full rounded-md border border-line bg-surface px-2 py-1 text-xs">
                        <div class="grid grid-cols-2 gap-2">
                            <select wire:model="newRuleSubjectType" class="rounded-md border border-line bg-surface px-2 py-1 text-xs">
                                <option value="STAGE_RESULT">Hazard Analysis Stage</option>
                                <option value="PREDICTION">Prediction</option>
                                <option value="VALIDATION">Validation</option>
                            </select>
                            <input type="text" wire:model="newRuleMetricCode" placeholder="Metric code (e.g. flood_risk_index)" class="rounded-md border border-line bg-surface px-2 py-1 text-xs">
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            <select wire:model="newRuleOperator" class="rounded-md border border-line bg-surface px-2 py-1 text-xs">
                                <option value="GREATER_THAN">&gt;</option>
                                <option value="LESS_THAN">&lt;</option>
                                <option value="GREATER_THAN_OR_EQUAL">&gt;=</option>
                                <option value="LESS_THAN_OR_EQUAL">&lt;=</option>
                            </select>
                            <input type="number" step="0.01" wire:model="newRuleThreshold" class="rounded-md border border-line bg-surface px-2 py-1 text-xs">
                            <select wire:model="newRuleSeverity" class="rounded-md border border-line bg-surface px-2 py-1 text-xs">
                                <option value="LOW">Low</option>
                                <option value="MEDIUM">Medium</option>
                                <option value="HIGH">High</option>
                                <option value="CRITICAL">Critical</option>
                            </select>
                        </div>
                        <button type="button" wire:click="createAlertRule" class="w-full rounded-md bg-brand px-3 py-1.5 text-xs font-medium text-white hover:opacity-90">Create rule</button>
                    </div>
                </x-permission-gate>

                @forelse ($alertRules as $rule)
                    <div class="mb-2 flex items-center justify-between rounded-lg border border-line p-2 text-xs">
                        <div>
                            <p class="font-medium text-ink">{{ $rule->name }}</p>
                            <p class="text-ink-dim">{{ $rule->subjectType->label() }} · {{ $rule->metricCode }} {{ $rule->operator->symbol() }} {{ $rule->threshold }} · {{ $rule->severity->label() }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <x-status-chip :status="$rule->isActive ? \App\Enums\ActiveStatus::fromBool(true) : \App\Enums\ActiveStatus::fromBool(false)" />
                            <x-permission-gate permission="alert_rule:manage">
                                <button type="button" wire:click="toggleAlertRule('{{ $rule->id }}', {{ $rule->isActive ? 'true' : 'false' }})" class="text-ink-dim hover:underline">
                                    {{ $rule->isActive ? 'Deactivate' : 'Activate' }}
                                </button>
                            </x-permission-gate>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-ink-dim">No alert rules yet.</p>
                @endforelse
            </div>

            {{-- Subscriptions --}}
            <div>
                <h2 class="mb-2 text-sm font-semibold text-ink">Notification Subscriptions</h2>
                <x-permission-gate permission="notification_subscription:manage">
                    <div class="mb-3 space-y-2 rounded-lg border border-line bg-surface-raised p-3">
                        <div class="flex flex-wrap gap-3 text-xs">
                            @foreach (['EMAIL', 'SMS', 'IN_APP'] as $ch)
                                <label class="flex items-center gap-1">
                                    <input type="checkbox" wire:model="newSubChannels" value="{{ $ch }}"> {{ $ch }}
                                </label>
                            @endforeach
                        </div>
                        <input type="email" wire:model="newSubEmail" placeholder="Email address (for EMAIL channel)" class="w-full rounded-md border border-line bg-surface px-2 py-1 text-xs">
                        <input type="text" wire:model="newSubPhone" placeholder="Phone number (for SMS channel — stub, never delivers)" class="w-full rounded-md border border-line bg-surface px-2 py-1 text-xs">
                        <button type="button" wire:click="createSubscription" class="w-full rounded-md bg-brand px-3 py-1.5 text-xs font-medium text-white hover:opacity-90">Create subscription</button>
                    </div>
                </x-permission-gate>

                @forelse ($subscriptions as $sub)
                    <div class="mb-2 flex items-center justify-between rounded-lg border border-line p-2 text-xs">
                        <div>
                            <p class="font-medium text-ink">{{ implode(', ', array_map(fn($c) => $c->label(), $sub->channels)) }}</p>
                            <p class="text-ink-dim">{{ $sub->hazardType ?? 'All hazard types' }} @if($sub->emailAddress) · {{ $sub->emailAddress }} @endif</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <x-status-chip :status="$sub->isActive ? \App\Enums\ActiveStatus::fromBool(true) : \App\Enums\ActiveStatus::fromBool(false)" />
                            <x-permission-gate permission="notification_subscription:manage">
                                <button type="button" wire:click="toggleSubscription('{{ $sub->id }}', {{ $sub->isActive ? 'true' : 'false' }})" class="text-ink-dim hover:underline">
                                    {{ $sub->isActive ? 'Deactivate' : 'Activate' }}
                                </button>
                            </x-permission-gate>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-ink-dim">No subscriptions yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
