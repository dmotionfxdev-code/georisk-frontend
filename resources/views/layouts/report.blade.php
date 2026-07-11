<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $title ?? 'NOVA GeoRisk Report' }}</title>
    @if (! ($forPdf ?? false))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <style>
        /*
            Wave 9 — a dedicated, dompdf-safe stylesheet (no flexbox/grid,
            no CSS variables) shared by both the on-screen report view and
            the PDF export, so the two stay visually consistent. Written
            from scratch rather than reusing Tailwind's compiled utility
            classes: dompdf's CSS2.1-plus-partial-CSS3 engine cannot be
            assumed to support every utility class the app's own build
            emits, and a report that silently renders wrong in the PDF
            (but fine on screen) would be worse than one styled plainly
            but reliably in both.
        */
        * { box-sizing: border-box; }
        body { font-family: 'Helvetica', Arial, sans-serif; color: #292524; font-size: 12px; margin: 0; }
        .report-page { padding: 28px 36px; }
        .cover-page { page-break-after: always; padding-top: 120px; text-align: center; }
        .cover-logo { font-size: 28px; font-weight: bold; color: #3d6b52; }
        .cover-logo .glyph { font-size: 32px; }
        .cover-title { font-size: 26px; font-weight: bold; margin-top: 60px; }
        .cover-meta { margin-top: 40px; text-align: left; display: inline-block; }
        .cover-meta table td { padding: 4px 12px; font-size: 13px; }
        .cover-meta table td.label { color: #78716c; text-transform: uppercase; font-size: 10px; letter-spacing: 0.05em; }
        h1.section-title { font-size: 16px; border-bottom: 2px solid #3d6b52; padding-bottom: 6px; margin: 24px 0 12px; page-break-after: avoid; }
        h2.subsection-title { font-size: 13px; font-weight: bold; margin: 16px 0 6px; color: #44403c; }
        table.data-table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        table.data-table th { background: #f5f5f4; text-align: left; padding: 5px 8px; font-size: 10px; text-transform: uppercase; letter-spacing: 0.04em; color: #57534e; border-bottom: 1px solid #d6d3d1; }
        table.data-table td { padding: 5px 8px; border-bottom: 1px solid #e7e5e4; font-size: 11px; }
        .stat-grid { width: 100%; }
        .stat-box { display: inline-block; width: 22%; margin-right: 3%; border: 1px solid #d6d3d1; padding: 8px; margin-bottom: 8px; vertical-align: top; }
        .stat-label { font-size: 9px; text-transform: uppercase; color: #78716c; letter-spacing: 0.04em; }
        .stat-value { font-size: 16px; font-weight: bold; margin-top: 2px; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 3px; font-size: 10px; font-weight: bold; color: white; }
        .badge-low { background: #16a34a; }
        .badge-moderate { background: #d97706; }
        .badge-high { background: #ea580c; }
        .badge-severe { background: #b91c1c; }
        .badge-pass { background: #16a34a; }
        .badge-fail { background: #b91c1c; }
        .findings-list li { margin-bottom: 6px; font-size: 11.5px; }
        .honest-note { background: #fafaf9; border: 1px dashed #d6d3d1; padding: 8px 12px; font-size: 11px; color: #57534e; margin: 8px 0; }
        .gis-map-wrap { text-align: center; margin: 10px 0; }
        .report-toolbar { position: sticky; top: 0; z-index: 20; background: #292524; color: white; padding: 8px 16px; display: flex; gap: 12px; align-items: center; font-family: sans-serif; }
        .report-toolbar a, .report-toolbar button { color: white; background: transparent; border: 1px solid #57534e; border-radius: 4px; padding: 4px 10px; font-size: 12px; cursor: pointer; }
        .report-toolbar a:hover, .report-toolbar button:hover { background: #44403c; }
        @media print {
            .no-print { display: none !important; }
        }
        @if ($forPdf ?? false)
            .report-header { position: fixed; top: -20px; left: 0; right: 0; height: 20px; font-size: 9px; color: #a8a29e; border-bottom: 1px solid #e7e5e4; }
            .report-footer { position: fixed; bottom: -30px; left: 0; width: 70%; height: 20px; font-size: 9px; color: #a8a29e; text-align: left; }
        @endif
    </style>
</head>
<body>
    @if ($forPdf ?? false)
        <div class="report-header">NOVA GeoRisk — {{ $report->assessmentSummary?->name ?? $assessmentId }}</div>
        <div class="report-footer">Generated {{ $report->generatedAt->toDayDateTimeString() }}</div>
    @endif

    @yield('content')

    @if ($forPdf ?? false)
        {{-- Must come AFTER all page content — dompdf only correctly
             repeats this per-page (with the real total in {PAGE_COUNT})
             when the script tag is encountered at the end of the body;
             placed before the content, {PAGE_COUNT} silently stuck at 1
             and the text rendered once instead of once per page
             (confirmed empirically, not assumed from docs alone). --}}
        <script type="text/php">
            if (isset($pdf)) {
                $pdf->page_text(480, 812, "Page {PAGE_NUM} of {PAGE_COUNT}", null, 8, array(0.4, 0.4, 0.4));
            }
        </script>
    @endif
</body>
</html>
