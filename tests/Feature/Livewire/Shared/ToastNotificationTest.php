<?php

use App\Livewire\Shared\ToastNotification;
use Livewire\Livewire;

it('starts with no toasts', function () {
    Livewire::test(ToastNotification::class)->assertCount('toasts', 0);
});

it('pushes a toast with the caller\'s exact message, verbatim', function () {
    Livewire::test(ToastNotification::class)
        ->call('push', 'USGS is not configured (no base_url set).', 'error')
        ->assertSee('USGS is not configured (no base_url set).')
        ->assertCount('toasts', 1);
});

it('defaults to info severity when none is given', function () {
    $test = Livewire::test(ToastNotification::class)->call('push', 'Saved.');

    expect($test->get('toasts')[0]['severity'])->toBe('info');
});

it('stacks multiple toasts independently', function () {
    Livewire::test(ToastNotification::class)
        ->call('push', 'First')
        ->call('push', 'Second')
        ->assertCount('toasts', 2)
        ->assertSee('First')
        ->assertSee('Second');
});

it('dismisses only the toast asked for, by id', function () {
    $test = Livewire::test(ToastNotification::class)
        ->call('push', 'Keep me')
        ->call('push', 'Dismiss me');

    $idToDismiss = $test->get('toasts')[1]['id'];

    $test->call('dismiss', $idToDismiss)
        ->assertCount('toasts', 1)
        ->assertSee('Keep me')
        ->assertDontSee('Dismiss me');
});
