<?php

namespace App\Support;

use App\DTOs\ReportDto;
use App\DTOs\RiskLayerDto;

/**
 * Wave 9 — the Executive Summary's "Key Findings" (spec §3). Every bullet
 * below is a mechanical restatement of a real field already fetched from
 * the backend (ReportDto/RiskLayerDto) — nothing here computes a new
 * number, classifies anything, or writes free-text interpretation of
 * *why* a value is what it is. "Do not invent analysis" (spec, verbatim)
 * is enforced by construction: every string is built from a value that
 * already existed on a DTO before this class ever ran.
 */
final class ReportNarrative
{
    /** @return list<string> */
    public static function keyFindings(ReportDto $report, ?RiskLayerDto $riskLayer): array
    {
        $findings = [];

        if ($riskLayer !== null) {
            $findings[] = sprintf(
                'Risk index of %s (%s — %s) computed from %d real geospatial feature(s), formula version %s.',
                number_format($riskLayer->riskIndex, 4),
                $riskLayer->riskLevel,
                $riskLayer->classification,
                $riskLayer->featureCount,
                $riskLayer->formulaVersion,
            );
        }

        if ($report->riskSummary !== null && count($report->riskSummary->stages) > 0) {
            $completed = count(array_filter($report->riskSummary->stages, fn ($s) => $s->status === 'COMPLETE'));
            $findings[] = sprintf(
                '%d of %d analysis stage(s) completed for %s at report generation time.',
                $completed,
                count($report->riskSummary->stages),
                $report->riskSummary->hazardType,
            );
        }

        foreach ($report->predictorSummary as $prediction) {
            if ($prediction->regression !== null) {
                $findings[] = sprintf(
                    'Multiple Linear Regression (%s): R² = %s, Adjusted R² = %s, RMSE = %s (sample size %d).',
                    $prediction->formulaVersion,
                    number_format($prediction->regression->rSquared, 4),
                    number_format($prediction->regression->adjustedRSquared, 4),
                    number_format($prediction->regression->rmse, 4),
                    $prediction->sampleSize,
                );
            } elseif (count($prediction->correlationPairs) > 0) {
                $findings[] = sprintf(
                    '%d correlation pair(s) computed via %s (sample size %d).',
                    count($prediction->correlationPairs),
                    $prediction->method,
                    $prediction->sampleSize,
                );
            }
        }

        if ($report->validationSummary !== null) {
            $v = $report->validationSummary;
            $findings[] = sprintf(
                'Validation verdict: %s (%s mode, sample size %d).',
                $v->verdict ?? 'not available',
                $v->mode,
                $v->sampleSize,
            );
        }

        if ($findings === []) {
            $findings[] = 'No analysis, prediction, or validation results were available at the time this report was generated.';
        }

        return $findings;
    }

    /**
     * Spec §6 — "Render backend recommendations. If backend has none,
     * clearly state: 'No automated recommendations available.' Never
     * fabricate recommendations." The real ReportResponse schema (read
     * directly from georisk-platform's reporting/interface/schemas.py)
     * has no recommendations field at all — there is no recommendation
     * engine anywhere in this backend. This always returns the one
     * honest sentence the spec requires, never anything else.
     */
    public static function recommendations(): string
    {
        return 'No automated recommendations available.';
    }
}
