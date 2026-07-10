<?php

namespace App\Services\GeoRisk\Exceptions;

/** A 404 from the backend — the resource genuinely doesn't exist (or isn't this tenant's). */
class ApiNotFoundException extends ApiException
{
}
