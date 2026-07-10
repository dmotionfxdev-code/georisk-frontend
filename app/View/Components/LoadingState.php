<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Presentational skeleton. Used both directly (`wire:loading` targets)
 * and as DataTable's stand-in for stale rows while a parent refetches
 * (Wave 0 spec §3's "loading is content, not a spinner" convention).
 */
class LoadingState extends Component
{
    public function __construct(
        public string $variant = 'table',
        public int $rows = 4,
    ) {
    }

    public function render(): View
    {
        return view('components.loading-state');
    }
}
