<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/** Presentational. Dashboard's real widgets (Wave 9) compose this same tile with real numbers. */
class KpiTile extends Component
{
    public function __construct(
        public string $label,
        public string|int|null $value = null,
        public bool $placeholder = false,
    ) {
    }

    public function render(): View
    {
        return view('components.kpi-tile');
    }
}
