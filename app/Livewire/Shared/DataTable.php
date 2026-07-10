<?php

namespace App\Livewire\Shared;

use Livewire\Attributes\Reactive;
use Livewire\Component;

/**
 * The one table component (Wave 0 spec §2 / dev plan §W1) — every list
 * screen in the app configures and renders one of these rather than
 * hand-rolling its own. Deliberately dumb: rows arrive as plain,
 * already-formatted scalar arrays (never raw DTOs, never closures — a
 * Livewire component can't serialize a closure prop between requests),
 * and the parent Page owns fetching/pagination state. This component
 * only ever renders what it's handed and reports back what the user
 * did with it.
 */
class DataTable extends Component
{
    /** @var list<array{key: string, label: string}> */
    #[Reactive]
    public array $columns = [];

    /** @var list<array<string, mixed>> */
    #[Reactive]
    public array $rows = [];

    /** Which key in each row is its unique identifier — used for row actions and the Blade wire:key. */
    public string $rowKey = 'id';

    /** @var list<array{label: string, event: string, permission?: string}> */
    public array $rowActions = [];

    #[Reactive]
    public ?string $nextCursor = null;

    #[Reactive]
    public bool $hasMore = false;

    /** True while the parent is (re)fetching — shows <x-loading-state> instead of stale rows. */
    #[Reactive]
    public bool $loading = false;

    public string $emptyTitle = 'Nothing here yet';

    public string $emptyMessage = 'No records match right now.';

    public string $emptyIcon = '▤';

    public function requestPage(): void
    {
        $this->dispatch('page-requested', cursor: $this->nextCursor);
    }

    public function runAction(string $event, string $rowId): void
    {
        $this->dispatch('row-action', action: $event, rowId: $rowId);
    }

    public function render()
    {
        return view('components.data-table');
    }
}
