<?php

namespace App\Livewire\Admin;

use App\DTOs\WorkflowTemplateDto;
use App\Enums\PermissionCode;
use App\Repositories\WorkflowTemplateRepository;
use App\Services\GeoRisk\Exceptions\ApiException;
use App\Support\Breadcrumb;
use Livewire\Attributes\On;
use Livewire\Component;

class WorkflowTemplatePage extends Component
{
    /** @var list<WorkflowTemplateDto> */
    public array $templates = [];

    public bool $loading = false;

    public ?string $loadError = null;

    public function mount(WorkflowTemplateRepository $templates): void
    {
        abort_unless(auth()->user()?->hasPermission(PermissionCode::WorkflowTemplateView), 403);

        $this->loadTemplates($templates);
    }

    private function loadTemplates(WorkflowTemplateRepository $repository): void
    {
        $this->loading = true;
        $this->loadError = null;

        try {
            // GET /workflow-templates returns a plain array — no cursor
            // envelope, so there's nothing to paginate (WorkflowTemplateRepository §list).
            $this->templates = $repository->list();
        } catch (ApiException $e) {
            $this->loadError = $e->getMessage();
        } finally {
            $this->loading = false;
        }
    }

    #[On('row-action')]
    public function handleRowAction(string $action, string $rowId, WorkflowTemplateRepository $templates): void
    {
        if ($action !== 'publish') {
            return;
        }

        try {
            $templates->publish($rowId);
            $this->dispatch('toast', message: 'Template published.', severity: 'success');
            $this->loadTemplates($templates);
        } catch (ApiException $e) {
            // Publishing an already-published/deprecated template is a real,
            // honest backend rejection — surfaced verbatim, never swallowed.
            $this->dispatch('toast', message: $e->getMessage(), severity: 'error');
        }
    }

    public function rows(): array
    {
        return array_map(function (WorkflowTemplateDto $template) {
            return [
                'id' => $template->id,
                'name' => e($template->name),
                'hazard' => e($template->hazardType->label()),
                'version' => (string) $template->version,
                'status' => (string) view('components.status-pill', [
                    'label' => $template->status->label(),
                    'tone' => $template->status->tone(),
                ]),
                'stages' => (string) count($template->stageDefinitions),
            ];
        }, $this->templates);
    }

    public function rowActions(): array
    {
        return [
            ['label' => 'Publish', 'event' => 'publish', 'permission' => PermissionCode::WorkflowTemplateManage->value],
        ];
    }

    public function render()
    {
        return view('pages.admin.workflow-templates')->layout('layouts.app', [
            'activeSection' => 'admin',
            'breadcrumbs' => [
                new Breadcrumb('Admin'),
                new Breadcrumb('Workflow Templates'),
            ],
            'title' => 'Workflow Templates — NOVA GeoRisk',
        ]);
    }
}
