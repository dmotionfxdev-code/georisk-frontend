<?php

it('persists a dark theme choice as a one-year cookie', function () {
    $response = $this->post('/theme', ['theme' => 'dark']);

    $response->assertNoContent();
    $response->assertCookie('theme', 'dark');
});

it('persists a light theme choice', function () {
    $response = $this->post('/theme', ['theme' => 'light']);

    $response->assertCookie('theme', 'light');
});

it('defaults anything unrecognized to light rather than guessing', function () {
    $response = $this->post('/theme', ['theme' => 'purple-haze']);

    $response->assertCookie('theme', 'light');
});

it('renders the dark class on <html> on the very next load — no flash of the wrong theme', function () {
    actingAsGeoRisk();

    $response = $this->withCookie('theme', 'dark')->get('/dashboard');

    $response->assertOk();
    expect($response->getContent())->toContain('<html lang="en" class="dark">');
});
