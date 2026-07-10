<?php

namespace App\Support;

/**
 * Copied verbatim from georisk-platform's geospatial.value_objects
 * (MIN_SAMPLE_SIZE/MAX_SAMPLE_SIZE/DEFAULT_SAMPLE_SIZE/MIN_PER_CLASS) —
 * GEORISK_SCOPE_REALIGNMENT.md §4, binding platform-wide. The wizard's
 * client-side bounds mirror these so a submission never has to bounce
 * off the backend's own validation for something this cheap to check
 * first — the backend guard is still what's actually enforced.
 */
final class SamplingBounds
{
    public const MIN_SAMPLE_SIZE = 1_000;
    public const MAX_SAMPLE_SIZE = 5_000;
    public const DEFAULT_SAMPLE_SIZE = 5_000;
    public const MIN_PER_CLASS = 30;
}
