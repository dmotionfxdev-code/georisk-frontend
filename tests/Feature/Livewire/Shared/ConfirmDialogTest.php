<?php

use App\Livewire\Shared\ConfirmDialog;
use Livewire\Livewire;

it('is closed until an open-confirm event arrives', function () {
    Livewire::test(ConfirmDialog::class)
        ->assertSet('open', false)
        ->assertDontSee('Are you sure');
});

it('opens with the caller-supplied title and body on open-confirm', function () {
    Livewire::test(ConfirmDialog::class)
        ->call('openDialog', 'Archive this assessment?', 'Are you sure? This can be reversed later.', 'archive-confirmed')
        ->assertSet('open', true)
        ->assertSee('Archive this assessment?')
        ->assertSee('Are you sure? This can be reversed later.');
});

it('dispatches the caller\'s named event, with payload, on confirm — then closes', function () {
    Livewire::test(ConfirmDialog::class)
        ->call('openDialog', 'Archive?', 'Body', 'archive-confirmed', 'Archive', false, '', ['id' => 'assessment-1'])
        ->call('confirm')
        ->assertDispatched('archive-confirmed', id: 'assessment-1')
        ->assertSet('open', false);
});

it('dispatches confirm-cancelled and closes on cancel, without dispatching the target event', function () {
    Livewire::test(ConfirmDialog::class)
        ->call('openDialog', 'Archive?', 'Body', 'archive-confirmed')
        ->call('cancel')
        ->assertDispatched('confirm-cancelled')
        ->assertNotDispatched('archive-confirmed')
        ->assertSet('open', false);
});

it('blocks confirm until the typed confirmation text matches exactly', function () {
    $test = Livewire::test(ConfirmDialog::class)
        ->call(
            'openDialog',
            'Finalize this report?',
            'This cannot be undone.',
            'finalize-confirmed',
            'Finalize',
            true,
            'Rufiji Basin — Q3 Flood Watch',
        );

    $test->set('typedInput', 'wrong text')
        ->call('confirm')
        ->assertNotDispatched('finalize-confirmed')
        ->assertSet('open', true);

    $test->set('typedInput', 'Rufiji Basin — Q3 Flood Watch')
        ->call('confirm')
        ->assertDispatched('finalize-confirmed')
        ->assertSet('open', false);
});
