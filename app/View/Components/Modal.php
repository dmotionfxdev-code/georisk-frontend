<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Generic centered overlay shell — Alpine-only, no Livewire (client-only
 * open/close state, per Wave 0 spec's tier conventions: reach for
 * Livewire only when a piece genuinely needs its own request).
 *
 * Opened from anywhere on the page — even a sibling far away in the
 * Blade tree — by dispatching a plain browser CustomEvent named
 * `open-modal` with this modal's `name` as the detail:
 *
 *     <button x-on:click="$dispatch('open-modal', 'my-modal')">Open</button>
 *     <x-modal name="my-modal" title="…">…</x-modal>
 *
 * ConfirmDialog does NOT reuse this component — it's opened by a
 * cross-component *Livewire* event (`open-confirm`) with server-tracked
 * state, a different mechanism for a different reason (component
 * architecture doc §02).
 */
class Modal extends Component
{
    public function __construct(
        public string $name,
        public string $title = '',
        public string $maxWidth = 'md',
    ) {
    }

    public function render(): View
    {
        return view('components.modal');
    }
}
