<div>
    <div class="mb-6">
        <h1 class="text-xl font-bold text-ink">Executive overview</h1>
        <p class="text-sm text-ink-dim">
            Real data from <code>GET /dashboards/executive</code>, the real Acquisition Job/Notification lists,
            and the same Activity feed the Activity Log page assembles (spec §7/§8) — nothing below is a
            simulated or hardcoded number.
        </p>
    </div>

    @if ($loadError)
        <div class="rounded-lg border border-status-red bg-status-red/10 p-6 text-center text-sm text-status-red">{{ $loadError }}</div>
    @else
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
            <x-kpi-tile label="Running Analyses" :value="$runningAnalyses" />
            <x-kpi-tile label="Completed Today" :value="$completedToday" />
            <x-kpi-tile label="Failed Jobs" :value="$failedJobs" />
            <x-kpi-tile label="Unread Notifications" :value="$unreadNotifications" />
            <x-kpi-tile label="Total Assessments" :value="$executive->totalAssessments" />
            <x-kpi-tile label="Reports (recent)" :value="count($executive->recentReports)" />
        </div>

        <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
            {{-- Latest Reports --}}
            <div>
                <h2 class="mb-2 text-sm font-semibold text-ink">Latest Reports</h2>
                @if (count($executive->recentReports) === 0)
                    <x-empty-state icon="▣" title="No reports yet" message="Generate one from any assessment's Reports tab." />
                @else
                    <div class="overflow-hidden rounded-lg border border-line">
                        <table class="w-full text-sm">
                            <tbody>
                                @foreach ($executive->recentReports as $r)
                                    <tr class="border-t border-line first:border-t-0">
                                        <td class="px-3 py-2">
                                            <a href="{{ route('assessments.show', $r->assessmentId) }}" class="text-brand-strong hover:underline">{{ $r->assessmentName }}</a>
                                        </td>
                                        <td class="px-3 py-2 text-xs text-ink-dim">v{{ $r->reportVersion }} · {{ $r->status }}</td>
                                        <td class="px-3 py-2 text-right text-xs text-ink-dim">{{ $r->generatedAt->diffForHumans() }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- Recent Activity --}}
            <div>
                <h2 class="mb-2 text-sm font-semibold text-ink">Recent Activity</h2>
                @if (count($recentActivity) === 0)
                    <x-empty-state icon="☰" title="No activity yet" />
                @else
                    <div class="space-y-1.5">
                        @foreach ($recentActivity as $entry)
                            <div class="flex items-center justify-between rounded-md border border-line px-3 py-1.5 text-xs">
                                <span class="truncate">{{ $entry->action }}</span>
                                <span class="shrink-0 text-ink-faint">{{ $entry->timestamp->diffForHumans() }}</span>
                            </div>
                        @endforeach
                    </div>
                    <a href="{{ route('activity.index') }}" class="mt-2 inline-block text-xs font-medium text-brand-strong hover:underline">View full Activity Log →</a>
                @endif
            </div>
        </div>

        <div class="mt-6 rounded-lg border border-line bg-surface-raised p-4">
            <h2 class="mb-2 text-sm font-semibold text-ink">Assessments by status (real)</h2>
            @if (count($executive->assessmentsByStatus) === 0)
                <p class="text-xs text-ink-faint">No assessments yet. <a href="{{ route('assessments.create') }}" class="font-medium text-brand-strong hover:underline">Create your first one</a>.</p>
            @else
                <div class="flex flex-wrap gap-3 text-xs">
                    @foreach ($executive->assessmentsByStatus as $status => $count)
                        <span class="rounded-full border border-line px-2.5 py-1">{{ ucfirst(strtolower($status)) }}: <strong>{{ $count }}</strong></span>
                    @endforeach
                </div>
            @endif
        </div>
    @endif
</div>
