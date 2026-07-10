<?php

namespace App\Services\GeoRisk\Exceptions;

/** A 401 — the access token is missing, expired, or invalid, and refresh already failed once. */
class ApiAuthenticationException extends ApiException
{
}
