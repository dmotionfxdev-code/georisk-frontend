<?php

use App\Support\NotificationReadTracker;

it('starts with nothing read', function () {
    $tracker = new NotificationReadTracker();

    expect($tracker->readIds())->toBe([])
        ->and($tracker->isRead('n-1'))->toBeFalse();
});

it('marks a single real notification id as read, honestly scoped to this session', function () {
    $tracker = new NotificationReadTracker();

    $tracker->markRead('n-1');

    expect($tracker->isRead('n-1'))->toBeTrue()
        ->and($tracker->isRead('n-2'))->toBeFalse();
});

it('does not duplicate an id marked read twice', function () {
    $tracker = new NotificationReadTracker();

    $tracker->markRead('n-1');
    $tracker->markRead('n-1');

    expect($tracker->readIds())->toBe(['n-1']);
});

it('marks every given id read at once', function () {
    $tracker = new NotificationReadTracker();

    $tracker->markAllRead(['n-1', 'n-2', 'n-3']);

    expect($tracker->isRead('n-1'))->toBeTrue()
        ->and($tracker->isRead('n-2'))->toBeTrue()
        ->and($tracker->isRead('n-3'))->toBeTrue();
});

it('computes a real unread count against a given id list, never fabricated', function () {
    $tracker = new NotificationReadTracker();
    $tracker->markRead('n-1');

    expect($tracker->unreadCount(['n-1', 'n-2', 'n-3']))->toBe(2);
});
