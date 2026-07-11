<?php

namespace App\Http\Controllers;

use App\Enums\PermissionCode;
use App\Repositories\GeospatialRepository;
use App\Repositories\ReportRepository;
use App\Repositories\RiskLayerRepository;
use App\Services\GeoRisk\Exceptions\ApiException;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Wave 9 — the on-screen, printable report document (spec §2-§6). A plain
 * controller (not a Livewire full-page component): the report is a
 * point-in-time document built from already-fetched data, not something
 * that needs reactive server round-trips of its own — the one piece of
 * live interactivity it embeds (the risk map) is the existing Wave 8
 * MapCanvas Livewire component, unchanged.
 *
 * "Print" (spec §7) is satisfied by this same view plus a client-side
 * window.print() button — real browsers rasterize the live Leaflet/OSM
 * map correctly via their native print pipeline, unlike dompdf (see
 * ReportPdfController's docblock).
 */
class ReportViewController extends Controller
{
    public function __invoke(
        string $assessmentId,
        string $reportId,
        ReportRepository $reports,
        RiskLayerRepository $riskLayers,
        GeospatialRepository $geospatial,
    ): View|Response {
        if (! auth()->user()?->hasPermission(PermissionCode::AssessmentView)) {
            abort(403, "You don't have permission to do that.");
        }

        try {
            $report = $reports->get($assessmentId, $reportId);
            $riskLayer = $riskLayers->latest($assessmentId);
            $riskGeojson = $riskLayer !== null ? $riskLayers->geojson($assessmentId) : null;
            $aoi = $geospatial->currentAoi($assessmentId);
        } catch (ApiException $e) {
            abort(502, $e->getMessage());
        }

        if ($report === null) {
            abort(404, 'Report not found.');
        }

        return view('reports.document', [
            'title' => 'Report — '.($report->assessmentSummary?->name ?? $assessmentId),
            'assessmentId' => $assessmentId,
            'report' => $report,
            'riskLayer' => $riskLayer,
            'riskGeojson' => $riskGeojson,
            'aoiGeometry' => $aoi?->geometry,
            'preparedBy' => auth()->user()?->email ?? 'Unknown',
            'forPdf' => false,
        ]);
    }
}
