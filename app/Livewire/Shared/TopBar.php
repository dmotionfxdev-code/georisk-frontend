<?php

namespace App\Livewire\Shared;

use App\Services\GeoRisk\AuthApi;
use App\Support\RoleBadge;
use Livewire\Component;

/**
 * Persists across every authenticated page — mounted once from
 * layouts/app.blade.php, not per-route. A Feature-tier Livewire
 * component (not Blade) because logout is a real action with a real
 * server round trip.
 */
class TopBar extends Component
{
    public function logout(AuthApi $auth): void
    {
        $auth->logout();

        $this->redirect(route('login'), navigate: true);
    }

    public function render()
    {
        $user = auth()->user();

        return view('components.top-bar', [
            'user' => $user,
            'roleTone' => $user ? RoleBadge::tone($user->role) : 'neutral',
        ]);
    }
}
