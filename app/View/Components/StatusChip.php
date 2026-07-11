<?php

namespace App\View\Components;

use App\Contracts\HasStatusTone;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * One mapping, used everywhere a lifecycle status appears (component
 * architecture doc §02). Wave 0 only ever fed it an AssessmentStatus; the
 * tone is read off the enum itself via HasStatusTone (Wave 9), so
 * Report's status (and any future one) can reuse this same chip without
 * touching its Blade template — only the constructor's type-hint needed
 * to widen from the one concrete enum to the shared contract.
 */
class StatusChip extends Component
{
    public function __construct(public HasStatusTone $status)
    {
    }

    public function render(): View
    {
        return view('components.status-chip');
    }
}
