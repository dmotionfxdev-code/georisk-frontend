<?php

namespace App\Repositories;

use App\DTOs\CursorPageDto;
use App\DTOs\ValidationRunDto;
use App\Enums\SubjectType;
use App\Services\GeoRisk\ApiClientContract;

/**
 * Wave 7 — Validation Module. Nested under `/assessments/{id}/validations`
 * (the real route), same "URL-path convenience, not a real ownership
 * relationship" reasoning as every prior nested context. Reuses
 * validation:view/validation:manage (already registered in Wave 4's
 * exploration — no new permission codes needed).
 */
class ValidationRepository
{
    public function __construct(private readonly ApiClientContract $client)
    {
    }

    /** GET /assessments/{id}/validations — validation:view. Cursor-paginated (the real route's own shape, unlike Analysis/Prediction/DataAcquisition's plain arrays). */
    public function list(string $assessmentId, ?string $cursor = null, int $limit = 25): CursorPageDto
    {
        $query = array_filter(['cursor' => $cursor, 'limit' => $limit], fn ($v) => $v !== null);
        $response = $this->client->get("/assessments/{$assessmentId}/validations", $query);

        return CursorPageDto::fromArray($response, ValidationRunDto::fromArray(...));
    }

    /** GET /assessments/{id}/validations/{id} — validation:view. */
    public function get(string $assessmentId, string $validationRunId): ValidationRunDto
    {
        return ValidationRunDto::fromArray($this->client->get("/assessments/{$assessmentId}/validations/{$validationRunId}"));
    }

    /**
     * POST /assessments/{id}/validations/actions/run — validation:manage.
     * Classification mode. The real backend always resolves against a
     * fixed stub dataset regardless of `$subjectId`/`$subjectType`
     * (`StubValidationSubjectResolver` — no real StageResult/Prediction
     * ground-truth resolver is wired for classification yet), so this
     * proves the metrics/verdict pipeline genuinely runs without
     * pretending the subject reference does anything real server-side today.
     */
    public function runClassification(string $assessmentId, string $subjectId, SubjectType $subjectType): ValidationRunDto
    {
        return ValidationRunDto::fromArray($this->client->post("/assessments/{$assessmentId}/validations/actions/run", [
            'subject_id' => $subjectId,
            'subject_type' => $subjectType->value,
        ]));
    }

    /**
     * POST /assessments/{id}/validations/actions/run-regression —
     * validation:manage. Regression mode — `$predictionRunId` MUST be a
     * real, COMPLETED, MULTIPLE_LINEAR_REGRESSION PredictionRun belonging
     * to this same assessment (Wave 6). This IS the real integration:
     * the composition root reads that run's already-computed RMSE/MAE/
     * MSE/R²/Adjusted R² directly rather than resolving a stub.
     */
    public function runRegression(string $assessmentId, string $predictionRunId): ValidationRunDto
    {
        return ValidationRunDto::fromArray($this->client->post("/assessments/{$assessmentId}/validations/actions/run-regression", [
            'subject_id' => $predictionRunId,
        ]));
    }
}
