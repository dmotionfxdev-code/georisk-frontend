<?php

namespace App\Support;

/**
 * Wave 9 (GIS Section, spec §5) — a schematic, north-up equirectangular
 * rendering of the REAL risk-layer GeoJSON, for embedding in the PDF
 * export. Every coordinate drawn traces back to a real feature returned
 * by GET /assessments/{id}/risk-layer.geojson — nothing here invents
 * geometry.
 *
 * Deliberately NOT a screenshot of the live Leaflet/OSM map: dompdf has no
 * JavaScript engine, so it cannot render Leaflet, and OSM's raster tile
 * servers don't reliably send permissive CORS headers, so an in-browser
 * canvas capture (html2canvas) of the tiled basemap would silently
 * produce a blank/tainted image in many environments — shipping that
 * silently would be worse than an honest, simpler schematic. The
 * on-screen report view (and browser Print) instead embeds the real
 * interactive MapCanvas component directly, tiles included, since a
 * browser's native print pipeline does not have this limitation.
 */
final class RiskMapSvgRenderer
{
    private const WIDTH = 640;
    private const HEIGHT = 420;
    private const PADDING = 32;

    private const KNOWN_RISK_LEVEL_COLORS = [
        'LOW' => '#16a34a',
        'MODERATE' => '#d97706',
        'HIGH' => '#ea580c',
        'SEVERE' => '#b91c1c',
    ];

    private const FALLBACK_PALETTE = ['#0369a1', '#7c3aed', '#be123c', '#4d7c0f', '#6b7280'];

    /**
     * @param  array{type: string, features: list<array>}  $geojson
     * @param  array{0: float, 1: float, 2: float, 3: float}  $boundingBox  [minLon, minLat, maxLon, maxLat]
     */
    public static function render(array $geojson, array $boundingBox): string
    {
        [$minLon, $minLat, $maxLon, $maxLat] = $boundingBox;
        $centerLat = ($minLat + $maxLat) / 2;

        // Equirectangular (Plate Carrée) projection scaled by cos(latitude)
        // — a degree of longitude covers less real ground than a degree of
        // latitude away from the equator; without this, shapes stretch
        // east-west the further the AOI is from the equator.
        $lonScale = cos(deg2rad($centerLat));
        $lonSpan = max(($maxLon - $minLon) * $lonScale, 0.0000001);
        $latSpan = max($maxLat - $minLat, 0.0000001);

        $availableW = self::WIDTH - 2 * self::PADDING;
        $availableH = self::HEIGHT - 2 * self::PADDING - 40; // reserve bottom strip for scale bar
        $scale = min($availableW / $lonSpan, $availableH / $latSpan);

        $project = function (float $lon, float $lat) use ($minLon, $minLat, $lonScale, $scale, $lonSpan, $latSpan, $availableW, $availableH) {
            $x = self::PADDING + (($lon - $minLon) * $lonScale) * $scale + max(0, ($availableW - $lonSpan * $scale) / 2);
            // SVG y grows downward; latitude grows north (up) — flip.
            $y = self::PADDING + ($availableH - (($lat - $minLat) * $scale)) - max(0, ($availableH - $latSpan * $scale) / 2);

            return [round($x, 2), round($y, 2)];
        };

        $fallbackColors = [];
        $colorFor = function (?string $level) use (&$fallbackColors) {
            if ($level !== null && isset(self::KNOWN_RISK_LEVEL_COLORS[$level])) {
                return self::KNOWN_RISK_LEVEL_COLORS[$level];
            }
            $key = $level ?? '(none)';
            if (! isset($fallbackColors[$key])) {
                $fallbackColors[$key] = self::FALLBACK_PALETTE[count($fallbackColors) % count(self::FALLBACK_PALETTE)];
            }

            return $fallbackColors[$key];
        };

        $shapes = '';
        $legend = []; // label => color, first-seen order

        foreach ($geojson['features'] ?? [] as $feature) {
            $level = $feature['properties']['risk_level'] ?? null;
            $color = $colorFor($level);
            $legend[$level ?? 'Unknown'] = $color;
            $shapes .= self::renderGeometry($feature['geometry'] ?? [], $project, $color);
        }

        $legendSvg = self::renderLegend($legend);
        $scaleBarSvg = self::renderScaleBar($centerLat, $scale, $lonScale);
        $northArrowSvg = self::renderNorthArrow();
        $width = self::WIDTH;
        $height = self::HEIGHT;

        return <<<SVG
        <svg xmlns="http://www.w3.org/2000/svg" width="{$width}" height="{$height}" viewBox="0 0 {$width} {$height}" style="background:#f4f4f2;border:1px solid #d6d3d1;">
            <rect x="0" y="0" width="{$width}" height="{$height}" fill="#f4f4f2" />
            {$shapes}
            {$northArrowSvg}
            {$scaleBarSvg}
            {$legendSvg}
        </svg>
        SVG;
    }

    private static function renderGeometry(array $geometry, callable $project, string $color): string
    {
        $type = $geometry['type'] ?? null;
        $coords = $geometry['coordinates'] ?? [];

        return match ($type) {
            'Polygon' => self::renderPolygonRings($coords, $project, $color),
            'MultiPolygon' => implode('', array_map(fn ($polygon) => self::renderPolygonRings($polygon, $project, $color), $coords)),
            'LineString' => self::renderLine($coords, $project, $color),
            'MultiLineString' => implode('', array_map(fn ($line) => self::renderLine($line, $project, $color), $coords)),
            'Point' => self::renderPoint($coords, $project, $color),
            'MultiPoint' => implode('', array_map(fn ($point) => self::renderPoint($point, $project, $color), $coords)),
            default => '',
        };
    }

    private static function renderPolygonRings(array $rings, callable $project, string $color): string
    {
        $path = '';
        foreach ($rings as $ring) {
            $points = array_map(fn ($coord) => $project($coord[0], $coord[1]), $ring);
            if ($points === []) {
                continue;
            }
            $path .= 'M'.implode(' L', array_map(fn ($p) => "{$p[0]},{$p[1]}", $points)).' Z ';
        }

        return sprintf(
            '<path d="%s" fill="%s" fill-opacity="0.45" stroke="%s" stroke-width="1.5" fill-rule="evenodd" />',
            trim($path),
            $color,
            $color,
        );
    }

    private static function renderLine(array $line, callable $project, string $color): string
    {
        $points = array_map(fn ($coord) => $project($coord[0], $coord[1]), $line);
        $pointsAttr = implode(' ', array_map(fn ($p) => "{$p[0]},{$p[1]}", $points));

        return sprintf('<polyline points="%s" fill="none" stroke="%s" stroke-width="2" />', $pointsAttr, $color);
    }

    private static function renderPoint(array $coord, callable $project, string $color): string
    {
        [$x, $y] = $project($coord[0], $coord[1]);

        return sprintf('<circle cx="%s" cy="%s" r="5" fill="%s" fill-opacity="0.85" stroke="%s" stroke-width="1" />', $x, $y, $color, $color);
    }

    /** @param  array<string, string>  $legend  label => color */
    private static function renderLegend(array $legend): string
    {
        if ($legend === []) {
            return '';
        }
        $x = self::WIDTH - 150;
        $y = 20;
        $rows = '';
        $i = 0;
        foreach ($legend as $label => $color) {
            $rowY = $y + 18 + $i * 16;
            $rows .= sprintf(
                '<rect x="%d" y="%d" width="10" height="10" fill="%s" /><text x="%d" y="%d" font-size="10" font-family="sans-serif" fill="#292524">%s</text>',
                $x + 6, $rowY, $color, $x + 20, $rowY + 9, htmlspecialchars($label),
            );
            $i++;
        }
        $boxHeight = 20 + $i * 16 + 6;

        return sprintf(
            '<rect x="%d" y="%d" width="140" height="%d" fill="white" fill-opacity="0.9" stroke="#d6d3d1" /><text x="%d" y="%d" font-size="10" font-family="sans-serif" font-weight="bold" fill="#57534e">RISK LEVEL</text>%s',
            $x, $y, $boxHeight, $x + 6, $y + 12, $rows,
        );
    }

    private static function renderNorthArrow(): string
    {
        // Top-left, clear of the top-right legend box.
        $x = self::PADDING + 14;
        $y = self::PADDING + 20;

        return sprintf(
            '<g transform="translate(%d,%d)"><polygon points="0,-14 6,8 0,3 -6,8" fill="#292524" /><text x="0" y="20" font-size="11" font-family="sans-serif" text-anchor="middle" fill="#292524">N</text></g>',
            $x, $y,
        );
    }

    /**
     * A "nice round number" scale bar (100/200/500/1/2/5/10/20/50 km,
     * whichever fits within roughly a third of the map's real width) —
     * computed from the real bounding box's own longitude span at its
     * own center latitude (standard equirectangular ground-distance
     * approximation: 1° longitude ≈ 111.32km × cos(latitude)).
     */
    private static function renderScaleBar(float $centerLat, float $scale, float $lonScale): string
    {
        $metersPerDegreeLon = 111_320 * cos(deg2rad($centerLat)) ?: 111_320;
        $pixelsPerMeter = ($scale * $lonScale) / $metersPerDegreeLon;

        $niceMeters = [100, 200, 500, 1000, 2000, 5000, 10000, 20000, 50000, 100000];
        $maxBarPixels = self::WIDTH / 3;
        $chosen = $niceMeters[0];
        foreach ($niceMeters as $meters) {
            if ($meters * $pixelsPerMeter <= $maxBarPixels) {
                $chosen = $meters;
            }
        }
        $barPixels = max(round($chosen * $pixelsPerMeter), 10);
        $label = $chosen >= 1000 ? ($chosen / 1000).' km' : $chosen.' m';
        $x = self::PADDING;
        $y = self::HEIGHT - 24;

        return sprintf(
            '<g transform="translate(%d,%d)"><line x1="0" y1="0" x2="%d" y2="0" stroke="#292524" stroke-width="2" /><line x1="0" y1="-4" x2="0" y2="4" stroke="#292524" stroke-width="2" /><line x1="%d" y1="-4" x2="%d" y2="4" stroke="#292524" stroke-width="2" /><text x="%d" y="-8" font-size="10" font-family="sans-serif" fill="#292524">%s</text></g>',
            $x, $y, $barPixels, $barPixels, $barPixels, $barPixels / 2, $label,
        );
    }
}
