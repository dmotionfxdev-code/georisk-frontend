<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/** Presentational. Icon + message + an optional CTA slot the caller wraps in <x-permission-gate> itself. */
class EmptyState extends Component
{
    public function __construct(
        public string $title = 'Nothing here yet',
        public string $message = '',
        public string $icon = '▤',
    ) {
    }

    public function render(): View
    {
        return view('components.empty-state');
    }
}
