<?php

namespace App\Enums;

/** Copied verbatim from georisk-platform's data_acquisition.value_objects.DatasetReadinessTag. */
enum DatasetReadinessTag: string
{
    case MlrReady = 'MLR_READY';
    case CorrelationReady = 'CORRELATION_READY';

    public function label(): string
    {
        return match ($this) {
            self::MlrReady => 'MLR ready',
            self::CorrelationReady => 'Correlation ready',
        };
    }
}
