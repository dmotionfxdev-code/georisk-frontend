<?php

namespace App\Services\GeoRisk\Exceptions;

/** Timeout, connection refused, or a 5xx — the backend itself is the problem, not the request. */
class ApiUnavailableException extends ApiException
{
}
