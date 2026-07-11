<?php

namespace App\Services\GeoRisk;

use App\Auth\TokenStore;
use App\Services\GeoRisk\Exceptions\ApiAuthenticationException;
use App\Services\GeoRisk\Exceptions\ApiNotFoundException;
use App\Services\GeoRisk\Exceptions\ApiPermissionDeniedException;
use App\Services\GeoRisk\Exceptions\ApiUnavailableException;
use App\Services\GeoRisk\Exceptions\ApiValidationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * The one client every Repository talks through. See Wave 0 spec §5 for
 * the full exception-mapping and retry-policy rationale.
 */
class ApiClient implements ApiClientContract
{
    public function __construct(
        private readonly TokenStore $tokens,
        private readonly AuthApi $auth,
    ) {
    }

    public function get(string $path, array $query = []): array
    {
        $attempt = fn () => $this->pending()->get($path, $query);

        try {
            $response = $attempt();
        } catch (ConnectionException) {
            // GETs are safe to repeat once — see Wave 0 spec §5's retry policy.
            usleep((int) config('georisk.retry_sleep_ms') * 1000);

            try {
                $response = $attempt();
            } catch (ConnectionException) {
                throw new ApiUnavailableException('GeoRisk is unavailable right now — try again in a moment.');
            }
        }

        if ($response->status() === 401 && $this->auth->refresh()) {
            $response = $attempt();
        }

        return $this->handle($response, $path);
    }

    public function post(string $path, array $body = []): array
    {
        // FastAPI's Pydantic request-body parsing needs a JSON *object*,
        // even an empty one, for every action route (SuspendUserRequest's
        // `reason: str = ""` only ever applies once the body itself
        // parses) — json_encode([]) produces `[]`, not `{}`, and the
        // route rejects that as "body: Field required" before any field
        // default is considered. Found only by exercising a real
        // no-payload action (`.../actions/suspend`) against the live
        // backend, not by unit tests alone.
        $payload = count($body) === 0 ? new \stdClass() : $body;

        try {
            $response = $this->pending()->post($path, $payload);
        } catch (ConnectionException) {
            // POST .../actions/{verb} is never auto-retried — the
            // backend's command handlers aren't guaranteed idempotent
            // (Wave 0 spec §5). A failed write surfaces as a retryable
            // button, not a silent background retry.
            throw new ApiUnavailableException('GeoRisk is unavailable right now — try again in a moment.');
        }

        if ($response->status() === 401 && $this->auth->refresh()) {
            $response = $this->pending()->post($path, $payload);
        }

        return $this->handle($response, $path);
    }

    private function handle(Response $response, string $path): array
    {
        if ($response->successful()) {
            return $response->json() ?? [];
        }

        $body = $response->json() ?? [];

        throw match ($response->status()) {
            401 => new ApiAuthenticationException('Session is no longer valid.'),
            403 => new ApiPermissionDeniedException($body['detail'] ?? 'You don\'t have permission to do that.'),
            404 => new ApiNotFoundException($body['detail'] ?? "Not found: {$path}"),
            // A 422 has two real, distinct shapes from this backend: FastAPI/
            // Pydantic's own request-schema validation (`detail` is a list of
            // {loc, msg} objects) versus a domain-level GuardRejectedError
            // (`detail` is a plain string — georisk-platform's own
            // error_handling.py `_problem_response`). Passing a string
            // through unchanged (rather than only ever handling the list
            // shape) is what surfaces the backend's real, specific rejection
            // instead of a generic "Validation failed." losing that message.
            422 => is_string($body['detail'] ?? null)
                ? new ApiValidationException($body['detail'], [])
                : new ApiValidationException('Validation failed.', $this->fieldErrors($body)),
            default => new ApiUnavailableException(
                $body['detail'] ?? 'GeoRisk is unavailable right now — try again in a moment.',
            ),
        };
    }

    /** FastAPI/Pydantic's 422 shape: {"detail": [{"loc": [...], "msg": "..."}]}. */
    private function fieldErrors(array $body): array
    {
        $errors = [];

        foreach ($body['detail'] ?? [] as $item) {
            if (! is_array($item)) {
                continue;
            }

            $loc = $item['loc'] ?? ['field'];
            $field = end($loc);
            $errors[$field][] = $item['msg'] ?? 'Invalid value.';
        }

        return $errors;
    }

    private function pending(): PendingRequest
    {
        $request = Http::baseUrl(config('georisk.base_url'))
            ->timeout((float) config('georisk.timeout'))
            ->connectTimeout((float) config('georisk.connect_timeout'))
            ->acceptJson();

        $token = $this->tokens->accessToken();

        return $token !== null ? $request->withToken($token) : $request;
    }
}
