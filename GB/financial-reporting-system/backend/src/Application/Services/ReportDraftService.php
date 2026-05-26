<?php

declare(strict_types=1);

namespace App\Application\Services;

use App\Infrastructure\Persistence\ReportDraftRepository;

final class ReportDraftService
{
    private $repository;

    public function __construct(ReportDraftRepository $repository)
    {
        $this->repository = $repository;
    }

    /**
     * @return array<string, mixed>
     */
    public function getByAnalysisCaseId(int $analysisCaseId): array
    {
        $draft = $this->repository->findByAnalysisCaseId($analysisCaseId);

        if ($draft === null) {
            return [];
        }

        return $draft;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function upsert(int $analysisCaseId, array $payload): array
    {
        $finalRecommendation = trim((string) ($payload['final_recommendation'] ?? 'monitor'));

        if (!in_array($finalRecommendation, ['approve', 'monitor', 'restructure', 'reject', 'request-more-information'], true)) {
            throw new \InvalidArgumentException('The final recommendation is not valid.');
        }

        $cleanPayload = [
            'report_title' => $this->nullableString($payload, 'report_title'),
            'report_entity_name' => $this->nullableString($payload, 'report_entity_name'),
            'report_periods' => $this->nullableString($payload, 'report_periods'),
            'final_recommendation' => $finalRecommendation,
            'overall_conclusion' => $this->nullableString($payload, 'overall_conclusion'),
            'positive_finding_1' => $this->nullableString($payload, 'positive_finding_1'),
            'positive_finding_2' => $this->nullableString($payload, 'positive_finding_2'),
            'positive_finding_3' => $this->nullableString($payload, 'positive_finding_3'),
            'risk_finding_1' => $this->nullableString($payload, 'risk_finding_1'),
            'risk_finding_2' => $this->nullableString($payload, 'risk_finding_2'),
            'risk_finding_3' => $this->nullableString($payload, 'risk_finding_3'),
            'validation_warnings' => $this->nullableString($payload, 'validation_warnings'),
            'analyst_commentary' => $this->nullableString($payload, 'analyst_commentary'),
            'include_formulas_annex' => !empty($payload['include_formulas_annex']) ? 1 : 0,
            'include_scenario_annex' => !empty($payload['include_scenario_annex']) ? 1 : 0,
            'include_account_mapping_annex' => !empty($payload['include_account_mapping_annex']) ? 1 : 0,
            'include_movement_summary_annex' => !empty($payload['include_movement_summary_annex']) ? 1 : 0,
            'workflow_draft_generated' => !empty($payload['workflow_draft_generated']) ? 1 : 0,
            'workflow_reviewed' => !empty($payload['workflow_reviewed']) ? 1 : 0,
            'workflow_management_adjusted' => !empty($payload['workflow_management_adjusted']) ? 1 : 0,
            'workflow_approved' => !empty($payload['workflow_approved']) ? 1 : 0,
        ];

        return $this->repository->upsert($analysisCaseId, $cleanPayload);
    }

    private function nullableString(array $payload, string $key)
    {
        $value = trim((string) ($payload[$key] ?? ''));

        return $value !== '' ? $value : null;
    }
}
