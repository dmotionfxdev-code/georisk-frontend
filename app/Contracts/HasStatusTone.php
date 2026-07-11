<?php

namespace App\Contracts;

/**
 * Wave 9 — extracted from AssessmentStatus so <x-status-chip> can render
 * any lifecycle-status enum (StatusChip's own Wave 0 docblock already
 * anticipated this: "a later wave's Report/AcquisitionJob status can
 * reuse this same chip without touching it" — the chip's Blade template
 * never assumed AssessmentStatus specifically, only its constructor's
 * type-hint did).
 */
interface HasStatusTone
{
    public function label(): string;

    /** One of: neutral | amber | green | red | dim. */
    public function tone(): string;
}
