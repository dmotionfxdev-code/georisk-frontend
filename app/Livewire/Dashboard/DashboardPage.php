<?php

namespace App\Livewire\Dashboard;

use App\Support\Breadcrumb;
use Livewire\Component;

/**
 * The dashboard shell (Wave 0 deliverable #6) — no business widgets yet.
 * Every card here is a placeholder; Wave 9 replaces them one at a time
 * with the real per-hazard/prediction/validation/alert/dataset boards
 * from the component architecture doc, without changing this page's
 * layout.
 */
class DashboardPage extends Component
{
    public function render()
    {
        return view('pages.dashboard')->layout('layouts.app', [
            'activeSection' => 'dashboard',
            'breadcrumbs' => [
                new Breadcrumb('Dashboard'),
            ],
            'title' => 'Dashboard — NOVA GeoRisk',
        ]);
    }
}
