<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Presentational. Label + a small bar sparkline built with plain CSS —
 * no JS charting dependency for something this simple. The last bar is
 * visually emphasized (the "current" reading), matching the dataviz
 * convention every earlier planning doc in this series used.
 */
class TrendCard extends Component
{
    /** @param  list<float>  $series */
    public function __construct(
        public string $label,
        public array $series = [],
        public ?string $currentValue = null,
    ) {
    }

    /** @return list<int> 0-100 heights, safe against an all-zero or empty series. */
    public function heights(): array
    {
        if (count($this->series) === 0) {
            return [];
        }

        $max = max($this->series);

        if ($max <= 0.0) {
            return array_fill(0, count($this->series), 8);
        }

        return array_map(fn (float $v) => (int) max(6, round(($v / $max) * 100)), $this->series);
    }

    public function render(): View
    {
        return view('components.trend-card');
    }
}
