<?php

use App\Livewire\Shared\DataTable;
use Livewire\Livewire;

function sampleColumns(): array
{
    return [
        ['key' => 'name', 'label' => 'Name'],
        ['key' => 'status', 'label' => 'Status'],
    ];
}

it('shows the empty state when there are no rows', function () {
    Livewire::test(DataTable::class, [
        'columns' => sampleColumns(),
        'rows' => [],
        'emptyTitle' => 'No records',
        'emptyMessage' => 'Nothing to show',
    ])->assertSee('No records')->assertSee('Nothing to show');
});

it('shows the loading skeleton instead of stale rows when loading is true', function () {
    Livewire::test(DataTable::class, [
        'columns' => sampleColumns(),
        'rows' => [['name' => 'Should not appear', 'status' => 'x']],
        'loading' => true,
    ])
        ->assertDontSee('Should not appear')
        ->assertSee('role="status"', false);
});

it('renders real rows with their column values', function () {
    Livewire::test(DataTable::class, [
        'columns' => sampleColumns(),
        'rows' => [
            ['id' => '1', 'name' => 'Rufiji Basin', 'status' => 'DRAFT'],
        ],
    ])->assertSee('Rufiji Basin')->assertSee('DRAFT');
});

it('dispatches row-action with the action name and row id when a row action button is clicked', function () {
    Livewire::test(DataTable::class, [
        'columns' => sampleColumns(),
        'rows' => [['id' => 'abc-1', 'name' => 'X', 'status' => 'Y']],
        'rowActions' => [['label' => 'Archive', 'event' => 'archive']],
    ])
        ->call('runAction', 'archive', 'abc-1')
        ->assertDispatched('row-action', action: 'archive', rowId: 'abc-1');
});

it('dispatches page-requested with the current cursor when "Load more" is used', function () {
    Livewire::test(DataTable::class, [
        'columns' => sampleColumns(),
        'rows' => [['id' => '1', 'name' => 'X', 'status' => 'Y']],
        'hasMore' => true,
        'nextCursor' => 'cursor-abc',
    ])
        ->assertSee('Load more')
        ->call('requestPage')
        ->assertDispatched('page-requested', cursor: 'cursor-abc');
});

it('hides a row action a Viewer does not hold the permission for', function () {
    actingAsGeoRisk(\App\Enums\RoleName::Viewer, ['assessment:view']);

    Livewire::test(DataTable::class, [
        'columns' => sampleColumns(),
        'rows' => [['id' => '1', 'name' => 'X', 'status' => 'Y']],
        'rowActions' => [['label' => 'Archive', 'event' => 'archive', 'permission' => 'assessment:archive']],
    ])->assertDontSee('Archive');
});

it('shows a row action once the user holds the required permission', function () {
    actingAsGeoRisk(\App\Enums\RoleName::Analyst, ['assessment:view', 'assessment:archive']);

    Livewire::test(DataTable::class, [
        'columns' => sampleColumns(),
        'rows' => [['id' => '1', 'name' => 'X', 'status' => 'Y']],
        'rowActions' => [['label' => 'Archive', 'event' => 'archive', 'permission' => 'assessment:archive']],
    ])->assertSee('Archive');
});
