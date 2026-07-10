<?php

namespace App\Services\GeoRisk;

use App\Services\GeoRisk\Exceptions\ApiAuthenticationException;
use App\Services\GeoRisk\Exceptions\ApiNotFoundException;
use App\Services\GeoRisk\Exceptions\ApiPermissionDeniedException;
use App\Services\GeoRisk\Exceptions\ApiUnavailableException;
use App\Services\GeoRisk\Exceptions\ApiValidationException;

/**
 * One typed client, one place that knows the backend has no PATCH/PUT/
 * DELETE — every mutation is POST /resource/{id}/actions/{verb} (Wave 0
 * spec §5). Every Repository in app/Repositories talks to the API only
 * through this contract, never through Illuminate\Http\Client directly.
 */
interface ApiClientContract
{
    /**
     * @throws ApiNotFoundException
     * @throws ApiPermissionDeniedException
     * @throws ApiAuthenticationException
     * @throws ApiUnavailableException
     */
    public function get(string $path, array $query = []): array;

    /**
     * @throws ApiValidationException
     * @throws ApiPermissionDeniedException
     * @throws ApiAuthenticationException
     * @throws ApiUnavailableException
     */
    public function post(string $path, array $body = []): array;
}
