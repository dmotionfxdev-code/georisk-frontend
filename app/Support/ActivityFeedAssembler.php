<?php

namespace App\Support;

use App\DTOs\AcquisitionJobDto;
use App\DTOs\ActivityEntryDto;
use App\DTOs\AssessmentDto;
use App\DTOs\NotificationDto;
use App\DTOs\ReportDto;
use App\Repositories\AssessmentRepository;
use App\Repositories\DataAcquisitionRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\ReportRepository;
use App\Services\GeoRisk\Exceptions\ApiException;

/**
 * Wave 10 — assembles the Activity Log (spec §7) and feeds the Dashboard's
 * "Completed Today"/"Recent Activity" widgets (spec §8) from several real,
 * already-existing tenant-wide list endpoints. No backend audit-log
 * endpoint exists (see ActivityEntryDto's docblock) — this is a frontend
 * composition, disclosed as such everywhere it's shown.
 *
 * Deliberately excludes Prediction/Validation runs: those only have a
 * per-assessment list endpoint (no tenant-wide one), so including them
 * here would mean an API call per assessment — an honest limitation
 * rather than a silently slow or incomplete-looking feed. Both are still
 * fully visible on their own assessment's Prediction/Validation tabs.
 */
final class ActivityFeedAssembler
{
    public function __construct(
        private readonly AssessmentRepository $assessments,
        private readonly DataAcquisitionRepository $dataAcquisition,
        private readonly ReportRepository $reports,
        private readonly NotificationRepository $notifications,
    ) {
    }

    /** @return list<ActivityEntryDto> newest first */
    public function assemble(): array
    {
        $entries = [];

        try {
            $assessmentPage = $this->assessments->list();
            $assessmentNames = [];
            foreach ($assessmentPage->data as $assessment) {
                /** @var AssessmentDto $assessment */
                $assessmentNames[$assessment->id] = $assessment->name;
                $entries[] = new ActivityEntryDto(
                    timestamp: $assessment->createdAt,
                    user: $assessment->createdBy,
                    action: 'Assessment created',
                    assessmentId: $assessment->id,
                    assessmentName: $assessment->name,
                    status: $assessment->status->value,
                    sourceType: 'ASSESSMENT',
                );
            }
        } catch (ApiException) {
            $assessmentNames = [];
        }

        try {
            foreach ($this->dataAcquisition->listAcquisitionJobs() as $job) {
                /** @var AcquisitionJobDto $job */
                foreach ($job->provenance as $entry) {
                    $entries[] = new ActivityEntryDto(
                        timestamp: $entry->timestamp,
                        user: $entry->actor,
                        action: "Dataset job — {$entry->description}",
                        assessmentId: null,
                        assessmentName: $job->sourceReference,
                        status: $entry->action,
                        sourceType: 'DATA_ACQUISITION',
                    );
                }
            }
        } catch (ApiException) {
            // Honest omission — the feed still renders whatever else succeeded.
        }

        try {
            foreach ($this->reports->listForTenant() as $report) {
                /** @var ReportDto $report */
                $entries[] = new ActivityEntryDto(
                    timestamp: $report->generatedAt,
                    user: $report->issuedBy,
                    action: "Report v{$report->version} generated",
                    assessmentId: $report->assessmentId,
                    assessmentName: $report->assessmentSummary?->name ?? $assessmentNames[$report->assessmentId] ?? $report->assessmentId,
                    status: $report->status->value,
                    sourceType: 'REPORT',
                );
            }
        } catch (ApiException) {
        }

        try {
            $notificationPage = $this->notifications->listForTenant(limit: 50);
            foreach ($notificationPage->data as $notification) {
                /** @var NotificationDto $notification */
                $entries[] = new ActivityEntryDto(
                    timestamp: $notification->createdAt,
                    user: $notification->recipient,
                    action: "Notification — {$notification->message}",
                    assessmentId: $notification->assessmentId,
                    assessmentName: $assessmentNames[$notification->assessmentId] ?? $notification->assessmentId,
                    status: $notification->status->value,
                    sourceType: 'NOTIFICATION',
                );
            }
        } catch (ApiException) {
        }

        usort($entries, fn (ActivityEntryDto $a, ActivityEntryDto $b) => $b->timestamp <=> $a->timestamp);

        return $entries;
    }
}
