<?php

declare(strict_types=1);

namespace App\Application\Services;

use App\Infrastructure\Persistence\FindingRepository;
use App\Infrastructure\Persistence\MetricResultRepository;
use App\Infrastructure\Persistence\ReportVersionRepository;

final class ReportService
{
    private $analytics;
    private $reportDrafts;
    private $reportVersions;
    private $metricResults;
    private $findings;
    private $analysisCases;

    public function __construct(
        AnalyticsService $analytics,
        ReportDraftService $reportDrafts,
        ReportVersionRepository $reportVersions,
        MetricResultRepository $metricResults,
        FindingRepository $findings,
        AnalysisCaseService $analysisCases
    ) {
        $this->analytics = $analytics;
        $this->reportDrafts = $reportDrafts;
        $this->reportVersions = $reportVersions;
        $this->metricResults = $metricResults;
        $this->findings = $findings;
        $this->analysisCases = $analysisCases;
    }

    /**
     * @return array<string, mixed>
     */
    public function preview(int $analysisCaseId, ?int $scenarioId = null): array
    {
        $analyticsSummary = $this->analytics->buildSummary($analysisCaseId, $scenarioId);
        $analyticsFindings = $this->analytics->buildFindings($analysisCaseId, $scenarioId);
        $analysisCase = $this->analysisCases->getById($analysisCaseId);
        $draft = $this->reportDrafts->getByAnalysisCaseId($analysisCaseId);

        return $this->composeReportDataset($analysisCase, $draft, $analyticsSummary, $analyticsFindings);
    }

    /**
     * @return array<string, mixed>
     */
    public function generate(int $analysisCaseId, ?int $scenarioId = null): array
    {
        $analyticsSummary = $this->analytics->buildSummary($analysisCaseId, $scenarioId);
        $analyticsFindings = $this->analytics->buildFindings($analysisCaseId, $scenarioId);
        $analysisCase = $this->analysisCases->getById($analysisCaseId);
        $draft = $this->reportDrafts->getByAnalysisCaseId($analysisCaseId);

        $metrics = $analyticsSummary['model']['metrics'] ?? [];
        $findings = $analyticsFindings['findings'] ?? [];
        $this->metricResults->replaceForScope($analysisCaseId, $scenarioId, $metrics);
        $this->findings->replaceForScope($analysisCaseId, $scenarioId, $findings);

        $dataset = $this->composeReportDataset($analysisCase, $draft, $analyticsSummary, $analyticsFindings);
        $versionLabel = 'v' . date('Ymd-His');
        $storageDirectory = dirname(__DIR__, 3) . '/storage/reports';

        if (!is_dir($storageDirectory) && !mkdir($storageDirectory, 0775, true) && !is_dir($storageDirectory)) {
            throw new \RuntimeException('Could not create the report archive directory.');
        }

        $filename = sprintf('report-case-%d-%s.json', $analysisCaseId, $versionLabel);
        $absolutePath = $storageDirectory . '/' . $filename;
        $bytesWritten = file_put_contents($absolutePath, json_encode($dataset, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        if ($bytesWritten === false) {
            throw new \RuntimeException('Could not write the generated report archive.');
        }

        $reportVersion = $this->reportVersions->create($analysisCaseId, [
            'report_type' => 'executive_financial_report',
            'version_label' => $versionLabel,
            'status' => 'generated',
            'storage_reference' => $absolutePath,
        ]);

        return [
            'report_version' => $reportVersion,
            'dataset' => $dataset,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listVersions(int $analysisCaseId): array
    {
        return $this->reportVersions->listByAnalysisCase($analysisCaseId);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listRecent(int $limit = 20): array
    {
        return $this->reportVersions->listRecent($limit);
    }

    /**
     * @param array<string, mixed> $analysisCase
     * @param array<string, mixed> $draft
     * @param array<string, mixed> $analyticsSummary
     * @param array<string, mixed> $analyticsFindings
     * @return array<string, mixed>
     */
    private function composeReportDataset(array $analysisCase, array $draft, array $analyticsSummary, array $analyticsFindings): array
    {
        $assumptions = $analyticsSummary['assumptions'] ?? [];
        $financialData = $analyticsSummary['financial_data'] ?? [];
        $model = $analyticsSummary['model'] ?? [];
        $findings = $analyticsFindings['findings'] ?? [];
        $recommendationGroups = $analyticsFindings['recommendation_groups'] ?? [];
        $scenario = $analyticsSummary['scenario'] ?? null;

        return [
            'header' => [
                'report_title' => $draft['report_title'] ?? ($analysisCase['title'] ?? 'Executive Financial Report'),
                'entity_name' => $draft['report_entity_name'] ?? ($analysisCase['organization_name'] ?? ''),
                'analysis_objective' => $analysisCase['objective'] ?? '',
                'periods_or_horizon' => $draft['report_periods'] ?? ($assumptions['forecast_horizon'] ?? ''),
                'scenario_name' => $scenario['name'] ?? ($assumptions['__scenario_name'] ?? 'legacy case assumptions'),
                'final_recommendation' => $draft['final_recommendation'] ?? 'monitor',
            ],
            'executive_summary' => [
                'overall_conclusion' => $draft['overall_conclusion'] ?? '',
                'positive_findings' => array_values(array_filter([
                    $draft['positive_finding_1'] ?? null,
                    $draft['positive_finding_2'] ?? null,
                    $draft['positive_finding_3'] ?? null,
                ])),
                'risk_findings' => array_values(array_filter([
                    $draft['risk_finding_1'] ?? null,
                    $draft['risk_finding_2'] ?? null,
                    $draft['risk_finding_3'] ?? null,
                ])),
            ],
            'scope_and_basis' => [
                'financial_base' => $financialData['financial_base'] ?? null,
                'periodicity' => $financialData['periodicity'] ?? null,
                'historical_periods' => $financialData['historical_periods'] ?? null,
                'benchmark_reference' => $assumptions['benchmark_notes'] ?? null,
                'validation_warnings' => $draft['validation_warnings'] ?? null,
            ],
            'ratio_analysis' => $model['metrics'] ?? [],
            'findings' => $findings,
            'recommendation_groups' => $recommendationGroups,
            'analyst_commentary' => $draft['analyst_commentary'] ?? null,
            'annex_flags' => [
                'include_formulas_annex' => !empty($draft['include_formulas_annex']),
                'include_scenario_annex' => !empty($draft['include_scenario_annex']),
                'include_account_mapping_annex' => !empty($draft['include_account_mapping_annex']),
                'include_movement_summary_annex' => !empty($draft['include_movement_summary_annex']),
            ],
            'generated_at' => date('c'),
        ];
    }
}
