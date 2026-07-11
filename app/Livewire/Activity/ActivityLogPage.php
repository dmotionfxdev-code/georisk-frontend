<?php

namespace App\Livewire\Activity;

use App\Repositories\AssessmentRepository;
use App\Repositories\DataAcquisitionRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\ReportRepository;
use App\Support\ActivityFeedAssembler;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Wave 10 — Activity Log (spec §7): User/Action/Assessment/Time/Status,
 * with search, filter, and pagination. Real data assembled by
 * ActivityFeedAssembler from several genuinely existing tenant-wide list
 * endpoints — no dedicated backend audit-log endpoint exists yet
 * (disclosed directly in the view). "Pagination" here paginates the
 * client-assembled feed itself (a plain array, since this app owns no
 * Eloquent models to page over — Livewire's WithPagination trait doesn't
 * apply), not a backend cursor — also disclosed.
 */
class ActivityLogPage extends Component
{
    #[Url]
    public string $search = '';

    #[Url]
    public string $sourceType = '';

    public bool $loaded = false;

    public ?string $loadError = null;

    /** @var list<\App\DTOs\ActivityEntryDto> */
    public array $allEntries = [];

    public int $perPage = 20;

    public int $page = 1;

    public function mount(
        AssessmentRepository $assessments,
        DataAcquisitionRepository $dataAcquisition,
        ReportRepository $reports,
        NotificationRepository $notifications,
    ): void {
        try {
            $this->allEntries = (new ActivityFeedAssembler($assessments, $dataAcquisition, $reports, $notifications))->assemble();
        } catch (\Throwable) {
            $this->loadError = 'Could not assemble the activity feed right now.';

            return;
        }

        $this->loaded = true;
    }

    public function updatingSearch(): void
    {
        $this->page = 1;
    }

    public function updatingSourceType(): void
    {
        $this->page = 1;
    }

    public function goToPage(int $page): void
    {
        $this->page = max(1, $page);
    }

    /** @return list<\App\DTOs\ActivityEntryDto> */
    public function filteredEntries(): array
    {
        $search = trim(mb_strtolower($this->search));

        return array_values(array_filter($this->allEntries, function ($entry) use ($search) {
            if ($this->sourceType !== '' && $entry->sourceType !== $this->sourceType) {
                return false;
            }
            if ($search === '') {
                return true;
            }

            return str_contains(mb_strtolower($entry->action), $search)
                || str_contains(mb_strtolower($entry->user), $search)
                || str_contains(mb_strtolower($entry->assessmentName ?? ''), $search)
                || str_contains(mb_strtolower($entry->status), $search);
        }));
    }

    /** @return list<\App\DTOs\ActivityEntryDto> */
    public function paginatedEntries(): array
    {
        $filtered = $this->filteredEntries();
        $offset = ($this->page - 1) * $this->perPage;

        return array_slice($filtered, $offset, $this->perPage);
    }

    public function totalPages(): int
    {
        return (int) max(1, ceil(count($this->filteredEntries()) / $this->perPage));
    }

    public function render()
    {
        return view('pages.activity.index')->layout('layouts.app', [
            'activeSection' => 'activity',
            'title' => 'Activity Log — NOVA GeoRisk',
        ]);
    }
}
