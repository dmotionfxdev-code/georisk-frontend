<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/** Presentational. Every caller supplies a real, backend-derived value — never a placeholder. */
class KpiTile extends Component
{
    public function __construct(
        public string $label,
        public string|int|null $value = null,
    ) {
    }

    public function render(): View
    {
        return view('components.kpi-tile');
    }
}
