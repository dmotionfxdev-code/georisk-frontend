<?php

namespace App\Services\GeoRisk\Exceptions;

/** A 403 from the backend — the JWT's own permission grant said no. */
class ApiPermissionDeniedException extends ApiException
{
}
