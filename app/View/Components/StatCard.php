<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Presentational. A number, a label, and an optional delta — distinct
 * from Wave 0's <x-kpi-tile> (a plain value tile with a placeholder
 * state) in that StatCard is built for the general "here's a metric and
 * whether it moved" shape later waves' dashboards need. KpiTile is left
 * exactly as Wave 0 shipped it, untouched.
 */
class StatCard extends Component
{
    /**
     * @param  'up'|'down'|'flat'|null  $deltaDirection
     */
    public function __construct(
        public string $label,
        public string|int|float $value,
        public ?string $delta = null,
        public ?string $deltaDirection = null,
        public string $icon = '',
    ) {
    }

    public function render(): View
    {
        return view('components.stat-card');
    }
}
