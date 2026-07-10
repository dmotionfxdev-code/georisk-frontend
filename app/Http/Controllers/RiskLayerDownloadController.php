<?php

namespace App\Http\Controllers;

use App\Enums\PermissionCode;
use App\Repositories\RiskLayerRepository;
use App\Services\GeoRisk\Exceptions\ApiAuthenticationException;
use App\Services\GeoRisk\Exceptions\ApiException;
use App\Services\GeoRisk\Exceptions\ApiPermissionDeniedException;
use App\Services\GeoRisk\Exceptions\ApiUnavailableException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Wave 8 requirement #7 — "Download GeoJSON using the existing backend
 * endpoint." A plain <a href> can't carry this app's server-side-stored
 * bearer token (Wave 0 spec §1 — the JWT never touches the browser), so
 * this controller proxies GET /risk-layer.geojson through the same
 * ApiClient every Repository uses, then re-serves it as a real file
 * download. No backend change, no new API contract — just a download
 * wrapper around the existing read.
 */
class RiskLayerDownloadController extends Controller
{
    public function __invoke(string $assessmentId, RiskLayerRepository $riskLayers): Response|JsonResponse
    {
        if (! auth()->user()?->hasPermission(PermissionCode::AssessmentView)) {
            return response()->json(['detail' => "You don't have permission to do that."], 403);
        }

        try {
            $geojson = $riskLayers->geojson($assessmentId);
        } catch (ApiAuthenticationException $e) {
            return response()->json(['detail' => $e->getMessage()], 401);
        } catch (ApiPermissionDeniedException $e) {
            return response()->json(['detail' => $e->getMessage()], 403);
        } catch (ApiUnavailableException|ApiException $e) {
            return response()->json(['detail' => $e->getMessage()], 503);
        }

        if ($geojson === null) {
            return response()->json(['detail' => 'No risk layer has been generated for this assessment yet.'], 404);
        }

        $filename = "risk-layer-{$assessmentId}.geojson";

        return response(json_encode($geojson, JSON_PRETTY_PRINT), 200, [
            'Content-Type' => 'application/geo+json',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
