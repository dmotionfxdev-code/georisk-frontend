<?php

use App\Enums\RoleName;
use Illuminate\Support\Facades\Http;

it('shows real, clickable Admin links for an Owner now that the pages exist', function () {
    actingAsGeoRisk(RoleName::Owner, ['dashboard:view']);

    $response = $this->get('/dashboard');

    $response->assertOk();
    $response->assertSee(route('admin.users'), false);
    $response->assertSee(route('admin.workflow-templates'), false);
    $response->assertSee('Workflow Templates');
});

it('still hides the Admin section entirely for an Analyst — unchanged from Wave 0', function () {
    actingAsGeoRisk(RoleName::Analyst, ['dashboard:view']);

    $this->get('/dashboard')
        ->assertOk()
        ->assertDontSee('Admin / Owner only')
        ->assertDontSee('Workflow Templates');
});

it('reaches the real User Roster page from the sidebar link', function () {
    actingAsGeoRisk(RoleName::Owner, ['dashboard:view', 'user:view']);

    Http::fake(['*/users*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200)]);

    $this->get(route('admin.users'))->assertOk()->assertSee('Users');
});
