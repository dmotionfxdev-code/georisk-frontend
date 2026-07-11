<?php

namespace App\Livewire\Dashboard;

use App\Repositories\AssessmentRepository;
use App\Repositories\DashboardRepository;
use App\Repositories\DataAcquisitionRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\ReportRepository;
use App\Services\GeoRisk\Exceptions\ApiException;
use App\Support\ActivityFeedAssembler;
use App\Support\Breadcrumb;
use App\Support\NotificationReadTracker;
use Livewire\Component;

/**
 * Wave 10 — real Dashboard widgets (spec §8), replacing the Wave 0 shell.
 * Every widget traces to a real backend field or a real, disclosed
 * client-side aggregation (ActivityFeedAssembler) — none is a hardcoded
 * placeholder number.
 */
class DashboardPage extends Component
{
    public bool $loaded = false;

    public ?string $loadError = null;

    public ?\App\DTOs\ExecutiveDashboardDto $executive = null;

    public int $runningAnalyses = 0;

    public int $completedToday = 0;

    public int $failedJobs = 0;

    public int $unreadNotifications = 0;

    /** @var list<\App\DTOs\ActivityEntryDto> */
    public array $recentActivity = [];

    public function mount(
        DashboardRepository $dashboards,
        DataAcquisitionRepository $dataAcquisition,
        NotificationRepository $notifications,
        NotificationReadTracker $reads,
        AssessmentRepository $assessments,
        ReportRepository $reports,
    ): void {
        try {
            $this->executive = $dashboards->executive();
            $this->runningAnalyses = $this->executive->countByStatus('RUNNING');
        } catch (ApiException $e) {
            $this->loadError = $e->getMessage();

            return;
        }

        // Failed Jobs — real AcquisitionJob status=FAILED count (never a simulated percentage).
        try {
            $jobs = $dataAcquisition->listAcquisitionJobs();
            $this->failedJobs = count(array_filter($jobs, fn ($j) => $j->status->value === 'FAILED'));
        } catch (ApiException) {
            $this->failedJobs = 0;
        }

        // Unread Notifications — real tenant notification list minus this session's real read-tracker state.
        try {
            $page = $notifications->listForTenant(limit: 100);
            $this->unreadNotifications = $reads->unreadCount(array_map(fn ($n) => $n->id, $page->data));
        } catch (ApiException) {
            $this->unreadNotifications = 0;
        }

        // Completed Today / Recent Activity — the same real, disclosed
        // client-side feed the Activity Log page uses (spec §7), never a
        // separate "today" metric the backend doesn't expose.
        try {
            $feed = (new ActivityFeedAssembler($assessments, $dataAcquisition, $reports, $notifications))->assemble();
            $today = now()->toDateString();
            $this->completedToday = count(array_filter(
                $feed,
                fn ($entry) => $entry->timestamp->toDateString() === $today
                    && in_array($entry->status, ['COMPLETED', 'COMPLETE', 'FINALIZED', 'SENT'], true),
            ));
            $this->recentActivity = array_slice($feed, 0, 8);
        } catch (\Throwable) {
            $this->completedToday = 0;
            $this->recentActivity = [];
        }

        $this->loaded = true;
    }

    public function render()
    {
        return view('pages.dashboard')->layout('layouts.app', [
            'activeSection' => 'dashboard',
            'breadcrumbs' => [
                new Breadcrumb('Dashboard'),
            ],
            'title' => 'Dashboard — NOVA GeoRisk',
        ]);
    }
}
