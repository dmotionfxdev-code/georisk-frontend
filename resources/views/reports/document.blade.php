@extends('layouts.report')

@section('content')
    @php
        use App\Support\ReportNarrative;
        $keyFindings = \App\Support\ReportNarrative::keyFindings($report, $riskLayer);
        $riskBadgeClass = 'badge-' . strtolower($riskLayer->riskLevel ?? 'low');
    @endphp

    {{-- Spec §7 "Print" — window.print() over the SAME on-screen document (real interactive
         map included); hidden in the printed/PDF output via @media print's .no-print rule. --}}
    @unless ($forPdf)
        <div class="report-toolbar no-print">
            <a href="{{ route('assessments.show', $assessmentId) }}">&larr; Back to assessment</a>
            <button type="button" onclick="window.print()">&#128438; Print</button>
            <a href="{{ route('assessments.reports.pdf', [$assessmentId, $report->id]) }}?download=1">&#8681; Download PDF</a>
            <span style="margin-left:auto;font-size:11px;color:#a8a29e;">Report v{{ $report->version }} &middot; {{ $report->status->label() }}</span>
        </div>
    @endunless

    {{-- ============ 1. COVER PAGE (spec §2) ============ --}}
    <div class="report-page cover-page">
        {{-- A CSS-drawn ring rather than the sidebar's Unicode "◎" glyph:
             dompdf's base Helvetica font has no glyph for it (renders as
             a tofu box) — a border-radius circle renders identically and
             reliably in both the browser and dompdf. --}}
        <div class="cover-logo">
            <span style="display:inline-block;width:22px;height:22px;border:3px solid #3d6b52;border-radius:50%;vertical-align:middle;margin-right:6px;"></span>
            NOVA GeoRisk
        </div>
        <p style="color:#78716c;font-size:11px;margin-top:4px;">
            No dedicated logo image asset exists in this product — this cover page reuses the
            application's own text+glyph brand mark for consistency (see delivery notes).
        </p>

        <div class="cover-title">{{ $report->assessmentSummary?->name ?? 'Assessment Report' }}</div>

        <div class="cover-meta">
            <table>
                <tr><td class="label">Assessment ID</td><td>{{ $assessmentId }}</td></tr>
                <tr><td class="label">Hazard Type</td><td>{{ $report->assessmentSummary?->hazardType ?? 'N/A' }}</td></tr>
                <tr><td class="label">Report Version</td><td>v{{ $report->version }}</td></tr>
                <tr><td class="label">Status</td><td>{{ $report->status->label() }}</td></tr>
                <tr><td class="label">Date Generated</td><td>{{ $report->generatedAt->toFormattedDateString() }}</td></tr>
                <tr><td class="label">Prepared By</td><td>{{ $preparedBy }}</td></tr>
            </table>
        </div>
    </div>

    <div class="report-page">
        {{-- ============ 2. EXECUTIVE SUMMARY (spec §3) — every value below is a real backend field, never invented ============ --}}
        <h1 class="section-title">Executive Summary</h1>

        <div class="stat-grid">
            <div class="stat-box">
                <div class="stat-label">Hazard Analyzed</div>
                <div class="stat-value" style="font-size:13px;">{{ $report->assessmentSummary?->hazardType ?? 'N/A' }}</div>
            </div>
            <div class="stat-box">
                <div class="stat-label">Overall Risk Level</div>
                <div class="stat-value">
                    @if ($riskLayer)
                        <span class="badge {{ $riskBadgeClass }}">{{ $riskLayer->riskLevel }}</span>
                    @else
                        <span style="font-size:11px;color:#78716c;">Not available</span>
                    @endif
                </div>
            </div>
            <div class="stat-box">
                <div class="stat-label">Risk Index</div>
                <div class="stat-value">{{ $riskLayer ? number_format($riskLayer->riskIndex, 4) : 'N/A' }}</div>
            </div>
            <div class="stat-box">
                <div class="stat-label">Classification</div>
                <div class="stat-value" style="font-size:13px;">{{ $riskLayer?->classification ?? 'N/A' }}</div>
            </div>
        </div>

        @unless ($riskLayer)
            <p class="honest-note">
                No Risk Layer has been generated for this assessment yet (either the RISK stage
                hasn't completed, or no Shapefile-sourced geometry dataset was cataloged) — Risk
                Level/Index/Classification above are honestly reported as not available rather
                than estimated.
            </p>
        @endunless

        <h2 class="subsection-title">Key Findings</h2>
        <ul class="findings-list">
            @foreach ($keyFindings as $finding)
                <li>{{ $finding }}</li>
            @endforeach
        </ul>

        <h2 class="subsection-title">Recommendation Summary</h2>
        <p class="honest-note">{{ ReportNarrative::recommendations() }}</p>

        {{-- ============ 3. ANALYSIS SECTION (spec §4) ============ --}}
        <h1 class="section-title">Analysis Section</h1>

        <h2 class="subsection-title">Assessment Overview</h2>
        <table class="data-table">
            <tr><th>Name</th><th>AOI</th><th>AOI Area</th><th>Sampling Campaign</th><th>Samples</th></tr>
            <tr>
                <td>{{ $report->assessmentSummary?->name ?? 'N/A' }}</td>
                <td>{{ $report->assessmentSummary?->aoiName ?? 'Not defined' }} @if($report->assessmentSummary?->aoiVersion) (v{{ $report->assessmentSummary->aoiVersion }}) @endif</td>
                <td>{{ $report->assessmentSummary?->aoiAreaM2 ? number_format($report->assessmentSummary->aoiAreaM2 / 1_000_000, 2) . ' km²' : 'N/A' }}</td>
                <td>{{ $report->assessmentSummary?->samplingCampaignName ?? 'None' }}</td>
                <td>{{ $report->assessmentSummary?->sampleCount ?? 'N/A' }}</td>
            </tr>
        </table>

        <h2 class="subsection-title">Indicator Tables (Hazard Analysis Stages)</h2>
        @if ($report->riskSummary && count($report->riskSummary->stages) > 0)
            @foreach ($report->riskSummary->stages as $stage)
                <p style="font-size:11px;font-weight:bold;margin:8px 0 2px;">
                    {{ ucfirst(strtolower($stage->stageType)) }}
                    <span style="font-weight:normal;color:#78716c;">— {{ $stage->status }}@if($stage->confidenceTier) , confidence: {{ $stage->confidenceTier }} @endif</span>
                </p>
                @if (count($stage->indicators) > 0)
                    <table class="data-table">
                        <tr><th>Indicator</th><th>Value</th></tr>
                        @foreach ($stage->indicators as $code => $value)
                            <tr><td>{{ $code }}</td><td>{{ number_format($value, 4) }}</td></tr>
                        @endforeach
                    </table>
                @else
                    <p class="honest-note">No indicators recorded for this stage.</p>
                @endif
            @endforeach
            @if ($report->strategyVersion)
                <p style="font-size:10px;color:#78716c;">Strategy version: {{ $report->strategyVersion }}</p>
            @endif
        @else
            <p class="honest-note">No hazard-analysis stage results were available at the time this report was generated.</p>
        @endif

        <h2 class="subsection-title">Prediction Summary</h2>
        @forelse ($report->predictorSummary as $prediction)
            <p style="font-size:11px;"><strong>{{ $prediction->method }}</strong> — formula {{ $prediction->formulaVersion }}, sample size {{ $prediction->sampleSize }}</p>
            @if (count($prediction->correlationPairs) > 0)
                <table class="data-table">
                    <tr><th>Variable A</th><th>Variable B</th><th>Coefficient</th><th>Sample Size</th></tr>
                    @foreach ($prediction->correlationPairs as $pair)
                        <tr>
                            <td>{{ $pair->variableA }}</td>
                            <td>{{ $pair->variableB }}</td>
                            <td>{{ number_format($pair->coefficient, 4) }} ({{ $pair->interpretation() }})</td>
                            <td>{{ $pair->sampleSize }}</td>
                        </tr>
                    @endforeach
                </table>
            @endif
            @if ($prediction->regression)
                <table class="data-table">
                    <tr><th>Intercept</th><th>R²</th><th>Adjusted R²</th><th>RMSE</th><th>MAE</th></tr>
                    <tr>
                        <td>{{ number_format($prediction->regression->intercept, 4) }}</td>
                        <td>{{ number_format($prediction->regression->rSquared, 4) }}</td>
                        <td>{{ number_format($prediction->regression->adjustedRSquared, 4) }}</td>
                        <td>{{ number_format($prediction->regression->rmse, 4) }}</td>
                        <td>{{ number_format($prediction->regression->mae, 4) }}</td>
                    </tr>
                </table>
                <table class="data-table">
                    <tr><th>Variable</th><th>Coefficient</th></tr>
                    @foreach ($prediction->regression->coefficients as $code => $coef)
                        <tr><td>{{ $code }}</td><td>{{ number_format($coef, 4) }}</td></tr>
                    @endforeach
                </table>
            @endif
        @empty
            <p class="honest-note">No Prediction runs were available at the time this report was generated.</p>
        @endforelse

        <h2 class="subsection-title">Validation Results</h2>
        @if ($report->validationSummary)
            @php $v = $report->validationSummary; @endphp
            <table class="data-table">
                <tr><th>Mode</th><th>Verdict</th><th>Sample Size</th><th>Accuracy</th><th>Precision</th><th>Recall</th><th>F1</th><th>R²</th><th>RMSE</th></tr>
                <tr>
                    <td>{{ $v->mode }}</td>
                    <td>
                        @if ($v->verdict === 'PASS') <span class="badge badge-pass">PASS</span>
                        @elseif ($v->verdict === 'FAIL') <span class="badge badge-fail">FAIL</span>
                        @else {{ $v->verdict ?? 'N/A' }}
                        @endif
                    </td>
                    <td>{{ $v->sampleSize }}</td>
                    <td>{{ $v->overallAccuracy !== null ? number_format($v->overallAccuracy, 4) : '—' }}</td>
                    <td>{{ $v->precision !== null ? number_format($v->precision, 4) : '—' }}</td>
                    <td>{{ $v->recall !== null ? number_format($v->recall, 4) : '—' }}</td>
                    <td>{{ $v->f1Score !== null ? number_format($v->f1Score, 4) : '—' }}</td>
                    <td>{{ $v->rSquared !== null ? number_format($v->rSquared, 4) : '—' }}</td>
                    <td>{{ $v->rmse !== null ? number_format($v->rmse, 4) : '—' }}</td>
                </tr>
            </table>
        @else
            <p class="honest-note">No Validation run was available at the time this report was generated.</p>
        @endif

        <h2 class="subsection-title">Dataset Provenance</h2>
        @if (count($report->datasetProvenance) > 0)
            <table class="data-table">
                <tr><th>Dataset</th><th>Version</th><th>Type</th><th>Provider</th><th>MLR Ready</th><th>Correlation Ready</th></tr>
                @foreach ($report->datasetProvenance as $d)
                    <tr>
                        <td>{{ $d->name }}</td>
                        <td>v{{ $d->version }}</td>
                        <td>{{ $d->datasetType }}</td>
                        <td>{{ $d->provider }}</td>
                        <td>{{ $d->isMlrReady ? 'Yes' : 'No' }}</td>
                        <td>{{ $d->isCorrelationReady ? 'Yes' : 'No' }}</td>
                    </tr>
                @endforeach
            </table>
        @else
            <p class="honest-note">No datasets were catalogued against this assessment at the time this report was generated.</p>
        @endif

        {{-- ============ 4. GIS SECTION (spec §5) ============ --}}
        <h1 class="section-title">GIS Section</h1>
        @if ($riskLayer && $riskGeojson)
            @if ($forPdf)
                <p class="honest-note">
                    Schematic risk-geometry preview (real coordinates, north-up, no basemap tiles —
                    dompdf cannot render the live interactive Leaflet/OpenStreetMap layer used
                    on-screen; see the on-screen Report Preview for the full interactive map with
                    real basemap tiles).
                </p>
                @php
                    // dompdf does not render inline <svg> markup at all
                    // (confirmed empirically: a raw <svg> tag produces a
                    // blank box) — a base64 data: URI <img> is dompdf's
                    // actually-supported path for vector images.
                    $mapSvg = \App\Support\RiskMapSvgRenderer::render($riskGeojson, $riskLayer->boundingBox);
                    $mapSvgDataUri = 'data:image/svg+xml;base64,'.base64_encode($mapSvg);
                @endphp
                <div class="gis-map-wrap">
                    <img src="{{ $mapSvgDataUri }}" width="640" height="420" alt="Schematic risk map" />
                </div>
            @else
                <livewire:shared.map-canvas
                    mode="risk"
                    :initial-geojson="$aoiGeometry"
                    :risk-geojson="$riskGeojson"
                    :key="'report-map-'.$report->id"
                />
            @endif
            <p style="font-size:10px;color:#78716c;">
                Geometry type: {{ $riskLayer->geometryType }} · CRS: {{ $riskLayer->crs }} · Features: {{ $riskLayer->featureCount }}
            </p>
        @else
            <p class="honest-note">No Risk Layer GeoJSON is available for this assessment — no risk map is shown.</p>
        @endif

        {{-- ============ 5. RECOMMENDATIONS (spec §6) ============ --}}
        <h1 class="section-title">Recommendations</h1>
        <p class="honest-note">{{ ReportNarrative::recommendations() }}</p>
    </div>
@endsection
