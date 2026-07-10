<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Generic slide-in side panel — same open-by-name pattern as <x-modal>,
 * same Alpine-only tier (component architecture doc §02's Drawer entry).
 *
 *     <button x-on:click="$dispatch('open-drawer', 'my-drawer')">Open</button>
 *     <x-drawer name="my-drawer" title="…">…</x-drawer>
 */
class Drawer extends Component
{
    public function __construct(
        public string $name,
        public string $title = '',
        public string $side = 'right',
    ) {
    }

    public function render(): View
    {
        return view('components.drawer');
    }
}
