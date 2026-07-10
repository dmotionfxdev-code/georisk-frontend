<?php

use Illuminate\Support\Facades\Blade;

it('renders with its name wired into the open-modal listener', function () {
    $html = Blade::render('<x-modal name="invite-user" title="Invite a user">form goes here</x-modal>');

    expect($html)->toContain("'invite-user'");
    expect($html)->toContain('open-modal.window');
    expect($html)->toContain('Invite a user');
    expect($html)->toContain('form goes here');
});

it('starts hidden via x-cloak and a closed Alpine state', function () {
    $html = Blade::render('<x-modal name="m">content</x-modal>');

    expect($html)->toContain('x-cloak');
    expect($html)->toContain("{ show: false }");
});

it('applies the requested max width', function () {
    $html = Blade::render('<x-modal name="m" max-width="lg">content</x-modal>');

    expect($html)->toContain('max-w-lg');
});
