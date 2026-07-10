<?php

namespace App\Services\GeoRisk\Exceptions;

/**
 * A 422 from the backend. Carries a field => [messages] map straight from
 * FastAPI/Pydantic's own error shape, so it can be dropped directly onto a
 * Livewire Form object's validation errors — the backend's own message
 * wins, never a re-worded client copy (Wave 0 spec §5).
 */
class ApiValidationException extends ApiException
{
    /**
     * @param  array<string, list<string>>  $errors
     */
    public function __construct(string $message, public readonly array $errors)
    {
        parent::__construct($message);
    }
}
