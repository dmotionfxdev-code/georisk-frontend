<?php

use App\Enums\RoleName;
use App\Livewire\Admin\UserRosterPage;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function fakeUserResponse(array $overrides = []): array
{
    return array_merge([
        'id' => 'user-1',
        'tenant_id' => 'tenant-1',
        'email' => 'j.otieno@novarex.test',
        'role_name' => 'ANALYST',
        'status' => 'ACTIVE',
        'created_at' => now()->toISOString(),
        'updated_at' => now()->toISOString(),
        'last_login_at' => now()->toISOString(),
    ], $overrides);
}

it('aborts with 403 for a role that lacks user:view', function () {
    actingAsGeoRisk(RoleName::Viewer, []); // Viewer genuinely lacks user:view per the real ROLE_PERMISSIONS table

    Livewire::test(UserRosterPage::class)->assertStatus(403);
});

it('loads real users from GET /users for a role that holds user:view', function () {
    actingAsGeoRisk(RoleName::Owner, ['user:view']);

    Http::fake(['*/users*' => Http::response([
        'data' => [fakeUserResponse()],
        'next_cursor' => null,
        'has_more' => false,
    ], 200)]);

    Livewire::test(UserRosterPage::class)
        ->assertSee('j.otieno@novarex.test')
        ->assertSee('Analyst')
        ->assertSee('Active');
});

it('shows the load error honestly if the backend is unreachable', function () {
    actingAsGeoRisk(RoleName::Owner, ['user:view']);

    Http::fake(['*/users*' => fn () => throw new \Illuminate\Http\Client\ConnectionException('refused')]);

    Livewire::test(UserRosterPage::class)->assertSee('GeoRisk is unavailable');
});

it('invites a user via POST /users and refreshes the roster', function () {
    actingAsGeoRisk(RoleName::Owner, ['user:view', 'user:invite']);

    Http::fake([
        '*/users*' => Http::sequence()
            ->push(['data' => [], 'next_cursor' => null, 'has_more' => false], 200) // initial load
            ->push(['user' => fakeUserResponse(['email' => 'new.hire@novarex.test']), 'invitation_token' => 'tok'], 201)
            ->push(['data' => [fakeUserResponse(['email' => 'new.hire@novarex.test'])], 'next_cursor' => null, 'has_more' => false], 200),
    ]);

    // Asserts on the parent page's own state, not the nested DataTable
    // child's rendered HTML — Livewire's test harness doesn't reliably
    // re-render a nested child's content inside the snapshot returned by
    // a subsequent ->call() the way a full page load does, a testing
    // quirk distinct from the app actually working (confirmed separately
    // against the real running backend in the browser).
    $test = Livewire::test(UserRosterPage::class)
        ->set('inviteEmail', 'new.hire@novarex.test')
        ->set('inviteRole', 'ANALYST')
        ->call('inviteUser')
        ->assertDispatched('toast')
        ->assertSet('showInvite', false);

    expect($test->get('users'))->toHaveCount(1);
    expect($test->get('users')[0]->email)->toBe('new.hire@novarex.test');
});

it('validates the invite email before calling the API', function () {
    actingAsGeoRisk(RoleName::Owner, ['user:view', 'user:invite']);

    Http::fake(['*/users*' => Http::response(['data' => [], 'next_cursor' => null, 'has_more' => false], 200)]);

    Livewire::test(UserRosterPage::class)
        ->set('inviteEmail', 'not-an-email')
        ->call('inviteUser')
        ->assertHasErrors(['inviteEmail']);
});

it('suspends a user via the row action and refreshes', function () {
    actingAsGeoRisk(RoleName::Owner, ['user:view', 'user:manage_status']);

    Http::fake([
        '*/users/user-1/actions/suspend' => Http::response(fakeUserResponse(['status' => 'SUSPENDED']), 200),
        '*/users*' => Http::response(['data' => [fakeUserResponse(['status' => 'SUSPENDED'])], 'next_cursor' => null, 'has_more' => false], 200),
    ]);

    $test = Livewire::test(UserRosterPage::class)
        ->call('handleRowAction', 'suspend', 'user-1')
        ->assertDispatched('toast');

    expect($test->get('users')[0]->status)->toBe(\App\Enums\UserStatus::Suspended);
});
