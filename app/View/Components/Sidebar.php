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

        // Production Readiness wave — removed four permanently-disabled nav
        // items (Geospatial, Hazard Modeling, Prediction, Validation) left
        // over from early development. Each one's real functionality has
        // existed since Waves 3/4/6/7 respectively, but is reached through
        // an assessment's own tabs (AOI/Sampling, Hazard Analysis,
        // Prediction, Validation) rather than as a standalone top-level
        // page — no tenant-wide list endpoint exists for any of them to
        // back a dedicated page. Leaving them here, permanently greyed out
        // as "not available," misrepresented fully-shipped capability as
        // unbuilt; removing them is honest, not a feature regression.
        $items = [
            ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => '▦', 'route' => 'dashboard'],
            ['key' => 'assessments', 'label' => 'Assessments', 'icon' => '▤', 'route' => 'assessments.index'],
            ['key' => 'data-acquisition', 'label' => 'Remote Sensing', 'icon' => '⇪', 'route' => 'remote-sensing.index'],
            ['key' => 'reporting', 'label' => 'Reporting', 'icon' => '▣', 'route' => 'reports.index'],
            ['key' => 'alerts', 'label' => 'Alerts', 'icon' => '⚑', 'route' => 'notifications.index'],
            ['key' => 'activity', 'label' => 'Activity', 'icon' => '☰', 'route' => 'activity.index'],
        ];

        return view('components.sidebar', [
            'items' => $items,
            'isAdmin' => $isAdmin,
        ]);
    }
}
