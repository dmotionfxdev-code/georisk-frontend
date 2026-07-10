<?php

namespace App\View\Components;

use App\Enums\RoleName;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Presentational only — no wire:model, no lifecycle, no request. Item
 * visibility is computed once per request from the authenticated role;
 * a Viewer's rendered HTML never contains the Admin markup at all, not
 * just CSS-hidden (component architecture doc §02).
 */
class Sidebar extends Component
{
    public function __construct(public string $active = '')
    {
    }

    public function render(): View
    {
        $user = auth()->user();
        $isAdmin = $user && in_array($user->role, [RoleName::Admin, RoleName::Owner], strict: true);

        $items = [
            ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => '▦', 'route' => 'dashboard', 'available' => true],
            ['key' => 'assessments', 'label' => 'Assessments', 'icon' => '▤', 'route' => 'assessments.index', 'available' => true],
            ['key' => 'geospatial', 'label' => 'Geospatial', 'icon' => '◇', 'route' => null, 'available' => false],
            ['key' => 'data-acquisition', 'label' => 'Data Acquisition', 'icon' => '⇪', 'route' => null, 'available' => false],
            ['key' => 'hazard-modeling', 'label' => 'Hazard Modeling', 'icon' => '⌖', 'route' => null, 'available' => false],
            ['key' => 'prediction', 'label' => 'Prediction', 'icon' => '↗', 'route' => null, 'available' => false],
            ['key' => 'validation', 'label' => 'Validation', 'icon' => '✓', 'route' => null, 'available' => false],
            ['key' => 'reporting', 'label' => 'Reporting', 'icon' => '▣', 'route' => null, 'available' => false],
            ['key' => 'alerts', 'label' => 'Alerts', 'icon' => '⚑', 'route' => null, 'available' => false],
        ];

        return view('components.sidebar', [
            'items' => $items,
            'isAdmin' => $isAdmin,
        ]);
    }
}
