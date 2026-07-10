<?php

namespace App\View\Components;

use App\Enums\AssessmentStatus;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * One mapping, used everywhere a lifecycle status appears (component
 * architecture doc §02). Wave 0 only ever feeds it an AssessmentStatus,
 * but the tone is read off the enum itself so a later wave's Report/
 * AcquisitionJob status can reuse this same chip without touching it.
 */
class StatusChip extends Component
{
    public function __construct(public AssessmentStatus $status)
    {
    }

    public function render(): View
    {
        return view('components.status-chip');
    }
}
