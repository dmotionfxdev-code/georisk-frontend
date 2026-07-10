<?php

namespace App\Livewire\Assessments;

use App\DTOs\AssessmentDto;
use App\Enums\HazardType;
use App\Repositories\AssessmentRepository;
use App\Repositories\UserRepository;
use App\Services\GeoRisk\Exceptions\ApiException;
use App\Support\Breadcrumb;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Assessment module POC (Wave 0 deliverable #7) — read-only against the
 * real API. The full wireframed toolbar (search, hazard filter, "New
 * assessment") is Wave 2's AssessmentListPage in the development plan;
 * this is deliberately just enough to prove the read path end to end.
 *
 * Wave 1 update: now composes the shared <livewire:shared.data-table>
 * instead of a hand-rolled <table> — the same component UserRosterPage
 * and WorkflowTemplatePage use, proving the shared library actually
 * works across pages rather than just existing in isolation. The page's
 * own behavior (what loads, what it shows on error) is unchanged from
 * Wave 0 — only the rendering is shared now.
 *
 * Wave 2 update: real filters. `GET /assessments` only ever supported
 * `status`/`hazard_type` server-side (confirmed against the real route,
 * not assumed) — those two re-query the API and reset pagination. Search,
 * owner, and date-range have no server-side equivalent, so they filter
 * whatever's already been loaded into `$assessments` — a real, honest
 * limitation surfaced in the UI, not a fake "search everything" that only
 * ever searches the current page.
 */
class AssessmentListPage extends Component
{
    #[Url(as: 'status')]
    public ?string $statusFilter = null;

    #[Url(as: 'hazard')]
    public ?string $hazardFilter = null;

    #[Url(as: 'q')]
    public string $searchTerm = '';

    #[Url(as: 'owner')]
    public string $ownerFilter = '';

    #[Url(as: 'from')]
    public string $dateFrom = '';

    #[Url(as: 'to')]
    public string $dateTo = '';

    /** @var list<AssessmentDto> */
    public array $assessments = [];

    /** @var list<array{id: string, email: string}> owners available in the dropdown — this tenant's first page of users. */
    public array $owners = [];

    public ?string $cursor = null;

    public bool $hasMore = false;

    public bool $loading = false;

    public ?string $loadError = null;

    public function mount(AssessmentRepository $assessments, UserRepository $users): void
    {
        $this->loadAssessments($assessments);
        $this->loadOwners($users);
    }

    private function loadAssessments(AssessmentRepository $repository, ?string $cursor = null, bool $append = false): void
    {
        $this->loading = true;
        $this->loadError = null;

        try {
            $page = $repository->list(
                cursor: $cursor,
                status: $this->statusFilter ?: null,
                hazardType: $this->hazardFilter ? HazardType::from($this->hazardFilter) : null,
            );
            $this->assessments = $append ? [...$this->assessments, ...$page->data] : $page->data;
            $this->cursor = $page->nextCursor;
            $this->hasMore = $page->hasMore;
        } catch (ApiException $e) {
            $this->loadError = $e->getMessage();
            $this->assessments = [];
        } finally {
            $this->loading = false;
        }
    }

    private function loadOwners(UserRepository $users): void
    {
        try {
            $page = $users->list();
            $this->owners = array_map(fn ($u) => ['id' => $u->id, 'email' => $u->email], $page->data);
        } catch (ApiException) {
            // Non-fatal — the owner filter just has nothing to offer if this fails.
            $this->owners = [];
        }
    }

    public function retry(AssessmentRepository $repository): void
    {
        $this->loadAssessments($repository);
    }

    #[On('page-requested')]
    public function loadMore(string $cursor, AssessmentRepository $repository): void
    {
        $this->loadAssessments($repository, cursor: $cursor, append: true);
    }

    /** Status/hazard are real server-side filters — changing either re-queries from scratch. */
    public function updatedStatusFilter(AssessmentRepository $assessments): void
    {
        $this->cursor = null;
        $this->loadAssessments($assessments);
    }

    public function updatedHazardFilter(AssessmentRepository $assessments): void
    {
        $this->cursor = null;
        $this->loadAssessments($assessments);
    }

    public function clearFilters(AssessmentRepository $assessments): void
    {
        $this->statusFilter = null;
        $this->hazardFilter = null;
        $this->searchTerm = '';
        $this->ownerFilter = '';
        $this->dateFrom = '';
        $this->dateTo = '';
        $this->cursor = null;
        $this->loadAssessments($assessments);
    }

    /**
     * Search/owner/date apply only to rows already fetched — a real,
     * disclosed limitation (see the class docblock), not a silent one.
     *
     * @return list<AssessmentDto>
     */
    private function filteredAssessments(): array
    {
        return array_values(array_filter($this->assessments, function (AssessmentDto $assessment) {
            if ($this->searchTerm !== '' && ! str_contains(mb_strtolower($assessment->name), mb_strtolower($this->searchTerm))) {
                return false;
            }

            if ($this->ownerFilter !== '' && $assessment->createdBy !== $this->ownerFilter) {
                return false;
            }

            if ($this->dateFrom !== '' && $assessment->createdAt->lt(\Carbon\CarbonImmutable::parse($this->dateFrom)->startOfDay())) {
                return false;
            }

            if ($this->dateTo !== '' && $assessment->createdAt->gt(\Carbon\CarbonImmutable::parse($this->dateTo)->endOfDay())) {
                return false;
            }

            return true;
        }));
    }

    public function hasLocalFilters(): bool
    {
        return $this->searchTerm !== '' || $this->ownerFilter !== '' || $this->dateFrom !== '' || $this->dateTo !== '';
    }

    /** Rows pre-formatted into plain scalars/safe HTML — DataTable never sees a raw DTO. */
    public function rows(): array
    {
        return array_map(function (AssessmentDto $assessment) {
            return [
                'id' => $assessment->id,
                'name' => e($assessment->name),
                'hazard' => e($assessment->hazardType->label()),
                'status' => (string) view('components.status-chip', ['status' => $assessment->status]),
                'updated' => e($assessment->updatedAt->diffForHumans()),
                'actions' => '<a href="'.route('assessments.show', $assessment->id).'" class="font-medium text-brand-strong hover:underline">View</a>',
            ];
        }, $this->filteredAssessments());
    }

    public function render()
    {
        return view('pages.assessments.list')->layout('layouts.app', [
            'activeSection' => 'assessments',
            'breadcrumbs' => [
                new Breadcrumb('Assessments'),
            ],
            'title' => 'Assessments — NOVA GeoRisk',
        ]);
    }
}
