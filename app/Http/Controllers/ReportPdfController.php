<?php

namespace App\Http\Controllers;

use App\Enums\PermissionCode;
use App\Repositories\GeospatialRepository;
use App\Repositories\ReportRepository;
use App\Repositories\RiskLayerRepository;
use App\Services\GeoRisk\Exceptions\ApiException;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Wave 9 — PDF export (spec §7): renders the exact same reports.document
 * template ReportViewController shows on screen, through dompdf, to a
 * real PDF file. dompdf has no JavaScript engine, so the GIS section
 * intentionally swaps the live interactive Leaflet map for a schematic,
 * real-coordinate SVG rendering (RiskMapSvgRenderer) — the one
 * on-screen-vs-PDF content difference in the shared template, clearly
 * disclosed in the PDF itself.
 *
 * Page numbers/header/footer (spec §7's "page numbers, header/footer")
 * use dompdf's own documented `<script type="text/php">`/`page_text()`
 * mechanism (layouts/report.blade.php) — safe here specifically because
 * the HTML is entirely server-generated from our own template, never
 * from user-supplied input.
 */
class ReportPdfController extends Controller
{
    public function __invoke(
        Request $request,
        string $assessmentId,
        string $reportId,
        ReportRepository $reports,
        RiskLayerRepository $riskLayers,
        GeospatialRepository $geospatial,
    ): Response {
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

        $html = view('reports.document', [
            'title' => 'Report — '.($report->assessmentSummary?->name ?? $assessmentId),
            'assessmentId' => $assessmentId,
            'report' => $report,
            'riskLayer' => $riskLayer,
            'riskGeojson' => $riskGeojson,
            'aoiGeometry' => $aoi?->geometry,
            'preparedBy' => auth()->user()?->email ?? 'Unknown',
            'forPdf' => true,
        ])->render();

        // isPhpEnabled must be set BEFORE loadHTML(): dompdf's HTML parser
        // strips <script type="text/php"> tags at parse time unless the
        // option is already true, so setting it only afterward (harmless
        // for most other options, which dompdf reads at render() time
        // instead) silently drops the page-numbering script.
        $pdf = Pdf::setOptions(['isPhpEnabled' => true, 'isRemoteEnabled' => false])
            ->loadHTML($html)
            ->setPaper('a4', 'portrait');

        $filename = 'nova-georisk-report-'.$assessmentId.'-v'.$report->version.'.pdf';

        // This package's stream()/download() are two separate methods,
        // each hardcoding its own Content-Disposition — stream() ignores
        // any options array passed to it (confirmed by reading its
        // source: it takes only a filename), so the inline/attachment
        // choice has to be which method is called, not a stream() flag.
        return $request->boolean('download')
            ? $pdf->download($filename)
            : $pdf->stream($filename);
    }
}
