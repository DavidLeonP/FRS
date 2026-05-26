<?php

declare(strict_types=1);

namespace App\Application\Services;

final class AnalyticsService
{
    private $financialData;
    private $assumptions;
    private $scenarios;

    public function __construct(
        FinancialDataService $financialData,
        AssumptionsService $assumptions,
        ScenarioService $scenarios
    ) {
        $this->financialData = $financialData;
        $this->assumptions = $assumptions;
        $this->scenarios = $scenarios;
    }

    /**
     * @return array<string, mixed>
     */
    public function buildSummary(int $analysisCaseId, ?int $scenarioId = null): array
    {
        $financialData = $this->financialData->getByAnalysisCaseId($analysisCaseId);
        $scenario = null;
        $assumptions = [];

        if ($scenarioId !== null && $scenarioId > 0) {
            $scenario = $this->scenarios->getById($scenarioId);
            $assumptions = $this->assumptions->getByScenarioId($scenarioId);
            $assumptions['__scenario_name'] = $scenario['name'] ?? ('Scenario ' . $scenarioId);
        } else {
            $assumptions = $this->assumptions->getByAnalysisCaseId($analysisCaseId);
            $assumptions['__scenario_name'] = 'legacy case assumptions';
        }

        $model = $this->calculateModel($financialData, $assumptions);

        return [
            'analysis_case_id' => $analysisCaseId,
            'scenario' => $scenario,
            'financial_data' => $financialData,
            'assumptions' => $assumptions,
            'model' => $model,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildFindings(int $analysisCaseId, ?int $scenarioId = null): array
    {
        $summary = $this->buildSummary($analysisCaseId, $scenarioId);
        $model = $summary['model'];
        $findings = $this->generateRuleFindings($model);

        return [
            'analysis_case_id' => $analysisCaseId,
            'scenario' => $summary['scenario'],
            'assumptions' => $summary['assumptions'],
            'model' => $model,
            'findings' => $findings,
            'recommendation_groups' => $this->groupedRecommendations($findings),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function compareScenarios(int $analysisCaseId): array
    {
        $scenarios = $this->scenarios->listByAnalysisCase($analysisCaseId);
        $comparison = [];

        foreach ($scenarios as $scenario) {
            $scenarioId = (int) ($scenario['id'] ?? 0);
            $summary = $this->buildSummary($analysisCaseId, $scenarioId);
            $findings = $this->generateRuleFindings($summary['model']);
            $metricsMap = $summary['model']['metrics_map'];

            $comparison[] = [
                'scenario_id' => $scenarioId,
                'name' => $scenario['name'] ?? '',
                'scenario_type' => $scenario['scenario_type'] ?? 'custom',
                'time_horizon_months' => (int) ($scenario['time_horizon_months'] ?? 0),
                'is_baseline' => (int) ($scenario['is_baseline'] ?? 0),
                'metrics' => [
                    'current_ratio' => $this->metricValue($metricsMap, 'current_ratio'),
                    'operating_margin' => $this->metricValue($metricsMap, 'operating_margin'),
                    'break_even_revenue' => $this->metricValue($metricsMap, 'break_even_revenue'),
                    'external_financing_requirement' => $this->metricValue($metricsMap, 'external_financing_requirement'),
                    'npv_preview' => $this->metricValue($metricsMap, 'npv_preview'),
                    'irr_preview' => $this->metricValue($metricsMap, 'irr_preview'),
                ],
                'findings_count' => count($findings),
                'critical_findings' => count(array_filter($findings, function (array $finding): bool {
                    return ($finding['severity'] ?? '') === 'critical';
                })),
            ];
        }

        return [
            'analysis_case_id' => $analysisCaseId,
            'scenarios' => $comparison,
        ];
    }

    /**
     * @param array<string, mixed> $metricsMap
     */
    private function metricValue(array $metricsMap, string $key)
    {
        if (!isset($metricsMap[$key])) {
            return null;
        }

        return $metricsMap[$key]['value'] ?? null;
    }

    /**
     * @param array<string, mixed> $financialData
     * @param array<string, mixed> $assumptions
     * @return array<string, mixed>
     */
    private function calculateModel(array $financialData, array $assumptions): array
    {
        $currentAssets = $this->numeric($financialData['current_assets'] ?? 0);
        $nonCurrentAssets = $this->numeric($financialData['non_current_assets'] ?? 0);
        $currentLiabilities = $this->numeric($financialData['current_liabilities'] ?? 0);
        $nonCurrentLiabilities = $this->numeric($financialData['non_current_liabilities'] ?? 0);
        $equity = $this->numeric($financialData['equity'] ?? 0);
        $revenue = $this->numeric($financialData['revenue'] ?? 0);
        $costOfSales = $this->numeric($financialData['cost_of_sales'] ?? 0);
        $operatingExpenses = $this->numeric($financialData['operating_expenses'] ?? 0);
        $financingCost = $this->numeric($financialData['financing_cost'] ?? 0);
        $netIncome = $this->numeric($financialData['net_income'] ?? 0);
        $operatingCashFlow = $this->numeric($financialData['operating_cash_flow'] ?? 0);

        $totalAssets = $currentAssets + $nonCurrentAssets;
        $totalLiabilities = $currentLiabilities + $nonCurrentLiabilities;
        $grossProfit = $revenue - $costOfSales;
        $operatingProfit = $grossProfit - $operatingExpenses;
        $inventoryEstimate = $this->estimateInventoryValue($financialData, $assumptions);
        $currentRatio = $this->safeDivide($currentAssets, $currentLiabilities);
        $workingCapital = $currentAssets - $currentLiabilities;
        $debtRatio = $this->safeDivide($totalLiabilities, $totalAssets);
        $debtToEquity = $this->safeDivide($totalLiabilities, $equity);
        $interestCoverage = $this->safeDivide($operatingProfit, $financingCost);
        $grossMargin = $this->safeDivide($grossProfit, $revenue);
        $operatingMargin = $this->safeDivide($operatingProfit, $revenue);
        $netMargin = $this->safeDivide($netIncome, $revenue);
        $receivableDays = $this->numeric($assumptions['collection_days'] ?? 0);
        $payableDays = $this->numeric($assumptions['payment_days'] ?? 0);
        $inventoryDays = $this->numeric($assumptions['inventory_days'] ?? 0);
        $operatingCycle = $inventoryDays + $receivableDays;
        $cashConversionCycle = $operatingCycle - $payableDays;
        $contributionMarginRatio = 1 - $this->numeric($assumptions['variable_cost_rate'] ?? 0) / 100;
        $breakEvenRevenue = $contributionMarginRatio > 0
            ? $this->numeric($assumptions['fixed_costs'] ?? 0) / $contributionMarginRatio
            : null;
        $monthlyProjectedCashFlow = $this->projectedMonthlyCashFlow($assumptions);
        $externalFinancingRequirement = max(
            0,
            $this->numeric($assumptions['minimum_cash_threshold'] ?? 0)
            + $this->numeric($assumptions['capex_plan'] ?? 0)
            - ($operatingCashFlow + $this->numeric($assumptions['debt_amount'] ?? 0))
        );
        $npvPreview = $this->computeNpvPreview($assumptions);
        $irrPreview = $this->computeIrrPreview($assumptions);

        $metrics = [
            $this->buildMetric('current_ratio', $this->round($currentRatio), 'financial data', 'Current ratio', 'Liquidity', 'Current assets / current liabilities', 'ratio'),
            $this->buildMetric('working_capital', $this->round($workingCapital), 'financial data', 'Working capital', 'Liquidity', 'Current assets - current liabilities', 'currency'),
            $this->buildMetric('receivable_days', $this->round($receivableDays), 'assumptions or policy baseline', 'Receivable days', 'Activity', 'Average accounts receivable / revenue * 365', 'days'),
            $this->buildMetric('payable_days', $this->round($payableDays), 'assumptions or policy baseline', 'Payable days', 'Activity', 'Average accounts payable / cost of sales * 365', 'days'),
            $this->buildMetric('cash_conversion_cycle', $this->round($cashConversionCycle), 'financial data + assumptions', 'Cash conversion cycle', 'Activity', 'Operating cycle - payable days', 'days'),
            $this->buildMetric('debt_ratio', $debtRatio === null ? null : $this->round($debtRatio * 100), 'financial data', 'Debt ratio', 'Leverage', 'Total liabilities / total assets', 'percentage'),
            $this->buildMetric('debt_to_equity', $this->round($debtToEquity), 'financial data', 'Debt-to-equity ratio', 'Leverage', 'Total liabilities / equity', 'ratio'),
            $this->buildMetric('interest_coverage', $this->round($interestCoverage), 'financial data', 'Interest coverage', 'Leverage', 'EBIT / interest expense', 'ratio'),
            $this->buildMetric('gross_margin', $grossMargin === null ? null : $this->round($grossMargin * 100), 'financial data', 'Gross margin', 'Profitability', 'Gross profit / revenue', 'percentage'),
            $this->buildMetric('operating_margin', $operatingMargin === null ? null : $this->round($operatingMargin * 100), 'financial data', 'Operating margin', 'Profitability', 'Operating profit / revenue', 'percentage'),
            $this->buildMetric('net_margin', $netMargin === null ? null : $this->round($netMargin * 100), 'financial data', 'Net margin', 'Profitability', 'Net income / revenue', 'percentage'),
            $this->buildMetric('break_even_revenue', $breakEvenRevenue === null ? null : $this->round($breakEvenRevenue), 'assumptions', 'Break-even revenue', 'Feasibility', 'Fixed costs / contribution margin ratio', 'currency'),
            $this->buildMetric('external_financing_requirement', $this->round($externalFinancingRequirement), 'financial data + assumptions', 'External financing requirement', 'Feasibility', 'Funding need beyond internal support', 'currency'),
            $this->buildMetric('npv_preview', $npvPreview, 'assumptions preview', 'NPV preview', 'Feasibility', 'Discounted future cash flows minus initial investment', 'currency'),
            $this->buildMetric('irr_preview', $irrPreview, 'assumptions preview', 'IRR preview', 'Feasibility', 'Rate that makes preview NPV equal zero', 'percentage'),
        ];

        $metricsMap = [];
        foreach ($metrics as $metric) {
            $metricsMap[$metric['key']] = $metric;
        }

        return [
            'assumptions_snapshot' => [
                'base_sales' => $this->numeric($assumptions['base_sales'] ?? 0),
                'forecast_horizon' => $assumptions['forecast_horizon'] ?? '12-months',
            ],
            'totals' => [
                'total_assets' => $this->round($totalAssets),
                'total_liabilities' => $this->round($totalLiabilities),
                'equity' => $this->round($equity),
                'gross_profit' => $this->round($grossProfit),
                'operating_profit' => $this->round($operatingProfit),
                'inventory_estimate' => $this->round($inventoryEstimate),
                'monthly_projected_cash_flow' => $this->round($monthlyProjectedCashFlow),
            ],
            'metrics' => $metrics,
            'metrics_map' => $metricsMap,
            'readiness' => [
                'has_financial_data' => $totalAssets > 0 || $revenue > 0 || $totalLiabilities > 0,
                'has_assumptions' => count($assumptions) > 0,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $model
     * @return array<int, array<string, mixed>>
     */
    private function generateRuleFindings(array $model): array
    {
        $metrics = $model['metrics_map'] ?? [];
        $findings = [];

        $currentRatio = $metrics['current_ratio']['value'] ?? null;
        $workingCapital = $metrics['working_capital']['value'] ?? null;
        $cashCycle = $metrics['cash_conversion_cycle']['value'] ?? null;
        $debtRatio = $metrics['debt_ratio']['value'] ?? null;
        $interestCoverage = $metrics['interest_coverage']['value'] ?? null;
        $grossMargin = $metrics['gross_margin']['value'] ?? null;
        $operatingMargin = $metrics['operating_margin']['value'] ?? null;
        $breakEvenRevenue = $metrics['break_even_revenue']['value'] ?? null;
        $npvPreview = $metrics['npv_preview']['value'] ?? null;
        $externalFinancingRequirement = $metrics['external_financing_requirement']['value'] ?? null;

        if ($workingCapital !== null && $workingCapital < 0) {
            $findings[] = $this->finding(
                'negative-working-capital',
                'critical',
                'working capital',
                'Operating liquidity buffer is exhausted',
                sprintf('Working capital is %.2f, which means current liabilities exceed current assets.', $workingCapital),
                'The operating cycle currently has no short-term liquidity cushion.',
                'Activate cash preservation plan and short-term funding review.',
                'working capital',
                'working capital'
            );
        }

        if ($currentRatio !== null && $currentRatio < 1) {
            $findings[] = $this->finding(
                'liquidity-deterioration',
                'high',
                'liquidity',
                'Short-term coverage is below minimum comfort',
                sprintf('Current ratio is %.2f, below the neutral coverage threshold of 1.00.', $currentRatio),
                'Short-term obligations may pressure treasury unless collections or working capital improve.',
                'Review collections, inventory policy, and near-term obligations.',
                'current ratio',
                'working capital'
            );
        }

        if ($cashCycle !== null && $cashCycle > 45) {
            $findings[] = $this->finding(
                'slow-collections',
                'medium',
                'working capital',
                'Cash conversion cycle is stretching',
                sprintf('Cash conversion cycle preview is %.2f days.', $cashCycle),
                'Cash is taking longer to return from operations, increasing liquidity pressure.',
                'Tighten credit approval and follow-up collections.',
                'cash conversion cycle',
                'working capital'
            );
        }

        if ($debtRatio !== null && $debtRatio > 60 && ($interestCoverage === null || $interestCoverage < 2)) {
            $coverageText = $interestCoverage === null ? 'not available' : number_format((float) $interestCoverage, 2, '.', '');
            $findings[] = $this->finding(
                'leverage-pressure',
                'high',
                'leverage',
                'Debt burden is high relative to coverage',
                sprintf('Debt ratio is %.2f%% and interest coverage is %s.', $debtRatio, $coverageText),
                'The capital structure may be amplifying risk faster than operations can absorb it.',
                'Evaluate debt restructuring, refinancing, or operating margin improvement plan.',
                'interest coverage',
                'financing'
            );
        }

        if ($grossMargin !== null && $grossMargin < 25) {
            $findings[] = $this->finding(
                'gross-margin-pressure',
                'high',
                'profitability',
                'Direct cost pressure is eroding contribution',
                sprintf('Gross margin stands at %.2f%%.', $grossMargin),
                'Direct production or sourcing costs are consuming too much of each sale.',
                'Review pricing, sourcing, productivity, or product mix.',
                'gross margin',
                'operating'
            );
        }

        if ($operatingMargin !== null && $operatingMargin < 10) {
            $findings[] = $this->finding(
                'operating-overhead-pressure',
                'medium',
                'profitability',
                'Operating overhead is compressing earnings',
                sprintf('Operating margin is %.2f%%.', $operatingMargin),
                'The business is not preserving enough operating profit after overhead structure.',
                'Review administrative and selling expense structure.',
                'operating margin',
                'operating'
            );
        }

        if ($externalFinancingRequirement !== null && $externalFinancingRequirement > 0) {
            $findings[] = $this->finding(
                'funding-gap',
                'high',
                'feasibility',
                'Preview funding gap remains uncovered',
                sprintf('Estimated external financing requirement is %.2f.', $externalFinancingRequirement),
                'The current plan still requires additional liquidity support to stay above the defined cash floor.',
                'Secure funding upfront and define liquidity covenants or milestone gates.',
                'external financing requirement',
                'financing'
            );
        }

        if ($breakEvenRevenue !== null && $breakEvenRevenue > 0) {
            $baseSales = $this->numeric($model['assumptions_snapshot']['base_sales'] ?? 0);

            if ($baseSales > 0 && $breakEvenRevenue > $baseSales * 0.95) {
                $findings[] = $this->finding(
                    'break-even-pressure',
                    'medium',
                    'feasibility',
                    'Break-even level leaves limited execution margin',
                    sprintf('Break-even revenue preview is %.2f against base monthly sales of %.2f.', $breakEvenRevenue, $baseSales),
                    'The operating model may require strong commercial execution to avoid losses.',
                    'Revise scale, pricing, mix, or fixed cost structure.',
                    'break-even revenue',
                    'growth'
                );
            }
        }

        if ($npvPreview !== null && $npvPreview < 0) {
            $findings[] = $this->finding(
                'negative-npv',
                'high',
                'feasibility',
                'Preview valuation is destroying value',
                sprintf('NPV preview is %.2f under the current assumption set.', $npvPreview),
                'The projected returns do not yet compensate for the investment and discount rate used.',
                'Reject, redesign, or require stronger commercial and cost assumptions.',
                'NPV preview',
                'growth'
            );
        }

        return $findings;
    }

    /**
     * @param array<int, array<string, mixed>> $findings
     * @return array<string, array<int, array<string, mixed>>>
     */
    private function groupedRecommendations(array $findings): array
    {
        $groups = [];

        foreach ($findings as $finding) {
            $key = (string) ($finding['action_type'] ?? 'monitoring');
            if (!isset($groups[$key])) {
                $groups[$key] = [];
            }

            $groups[$key][] = $finding;
        }

        return $groups;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildMetric(
        string $key,
        $value,
        string $source,
        string $label,
        string $group,
        string $formula,
        string $unit
    ): array {
        return [
            'key' => $key,
            'label' => $label,
            'group' => $group,
            'formula' => $formula,
            'unit' => $unit,
            'value' => $value,
            'source' => $source,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function finding(
        string $ruleId,
        string $severity,
        string $dimension,
        string $title,
        string $evidence,
        string $businessInterpretation,
        string $recommendation,
        string $metricToMonitor,
        string $actionType
    ): array {
        return [
            'rule_id' => $ruleId,
            'severity' => $severity,
            'dimension' => $dimension,
            'title' => $title,
            'evidence' => $evidence,
            'business_interpretation' => $businessInterpretation,
            'recommendation' => $recommendation,
            'metric_to_monitor' => $metricToMonitor,
            'action_type' => $actionType,
        ];
    }

    /**
     * @param array<string, mixed> $financialData
     * @param array<string, mixed> $assumptions
     */
    private function estimateInventoryValue(array $financialData, array $assumptions)
    {
        $costOfSales = $this->numeric($financialData['cost_of_sales'] ?? 0);
        $inventoryDays = $this->numeric($assumptions['inventory_days'] ?? 0);

        return $this->round(($costOfSales / 365) * $inventoryDays);
    }

    /**
     * @param array<string, mixed> $assumptions
     */
    private function projectedMonthlyCashFlow(array $assumptions)
    {
        $monthlySales = $this->numeric($assumptions['base_sales'] ?? 0) * (1 + $this->numeric($assumptions['growth_rate'] ?? 0) / 100);
        $variableCosts = $monthlySales * ($this->numeric($assumptions['variable_cost_rate'] ?? 0) / 100);
        $fixedCosts = $this->numeric($assumptions['fixed_costs'] ?? 0);
        $financingCharge = $this->numeric($assumptions['debt_amount'] ?? 0) * ($this->numeric($assumptions['interest_rate'] ?? 0) / 100) / 12;
        $beforeTax = $monthlySales - $variableCosts - $fixedCosts - $financingCharge;
        $taxRate = $this->numeric($assumptions['tax_rate'] ?? 0) / 100;

        return $this->round($beforeTax * (1 - $taxRate));
    }

    /**
     * @param array<string, mixed> $assumptions
     */
    private function computeNpvPreview(array $assumptions)
    {
        $months = $this->monthsFromHorizon((string) ($assumptions['forecast_horizon'] ?? '12-months'));
        $monthlyFlow = $this->projectedMonthlyCashFlow($assumptions);
        $monthlyRate = $this->numeric($assumptions['discount_rate'] ?? 0) / 100 / 12;
        $initialInvestment = $this->numeric($assumptions['capex_plan'] ?? 0);

        $npv = -$initialInvestment;

        for ($month = 1; $month <= $months; $month++) {
            $npv += $monthlyFlow / pow(1 + $monthlyRate, $month);
        }

        return $this->round($npv);
    }

    /**
     * @param array<string, mixed> $assumptions
     */
    private function computeIrrPreview(array $assumptions)
    {
        $months = $this->monthsFromHorizon((string) ($assumptions['forecast_horizon'] ?? '12-months'));
        $monthlyFlow = $this->projectedMonthlyCashFlow($assumptions);
        $initialInvestment = $this->numeric($assumptions['capex_plan'] ?? 0);

        if ($initialInvestment <= 0 || $monthlyFlow <= 0) {
            return null;
        }

        $low = 0.0;
        $high = 1.0;

        for ($step = 0; $step < 60; $step++) {
            $mid = ($low + $high) / 2;
            $npv = -$initialInvestment;

            for ($month = 1; $month <= $months; $month++) {
                $npv += $monthlyFlow / pow(1 + $mid, $month);
            }

            if (abs($npv) < 0.0001) {
                return $this->round($mid * 12 * 100);
            }

            if ($npv > 0) {
                $low = $mid;
            } else {
                $high = $mid;
            }
        }

        return $this->round((($low + $high) / 2) * 12 * 100);
    }

    private function monthsFromHorizon(string $value): int
    {
        if ($value === '24-months') {
            return 24;
        }

        if ($value === '36-months') {
            return 36;
        }

        return 12;
    }

    /**
     * @param mixed $value
     */
    private function numeric($value): float
    {
        return is_numeric($value) ? (float) $value : 0.0;
    }

    /**
     * @param mixed $value
     * @return float|null
     */
    private function round($value, int $digits = 2)
    {
        if (!is_numeric($value)) {
            return null;
        }

        return round((float) $value, $digits);
    }

    /**
     * @param mixed $numerator
     * @param mixed $denominator
     * @return float|null
     */
    private function safeDivide($numerator, $denominator)
    {
        $numericDenominator = $this->numeric($denominator);

        if (abs($numericDenominator) < 0.000001) {
            return null;
        }

        return $this->numeric($numerator) / $numericDenominator;
    }
}
