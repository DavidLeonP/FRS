import { INDICATOR_DEFINITIONS } from './analysis-reference.js';

function numeric(value) {
  const parsed = Number(value || 0);
  return Number.isFinite(parsed) ? parsed : 0;
}

function safeDivide(numerator, denominator) {
  if (!Number.isFinite(denominator) || Math.abs(denominator) < 0.000001) {
    return null;
  }

  return numerator / denominator;
}

function round(value, digits = 2) {
  if (!Number.isFinite(value)) {
    return null;
  }

  const factor = 10 ** digits;
  return Math.round(value * factor) / factor;
}

function monthsFromHorizon(value) {
  if (value === '24-months') {
    return 24;
  }

  if (value === '36-months') {
    return 36;
  }

  return 12;
}

function estimateInventoryValue(financialData, assumptions) {
  const costOfSales = numeric(financialData.cost_of_sales);
  const inventoryDays = numeric(assumptions.inventory_days);

  return round((costOfSales / 365) * inventoryDays);
}

function buildMetric(key, value, source = 'saved data') {
  const definition = INDICATOR_DEFINITIONS.find((item) => item.key === key);

  return {
    key,
    label: definition?.label || key,
    group: definition?.group || 'General',
    formula: definition?.formula || '',
    interpretation: definition?.interpretation || '',
    unit: definition?.unit || 'number',
    value,
    source,
  };
}

function projectedMonthlyCashFlow(assumptions) {
  const monthlySales = numeric(assumptions.base_sales) * (1 + numeric(assumptions.growth_rate) / 100);
  const variableCosts = monthlySales * (numeric(assumptions.variable_cost_rate) / 100);
  const fixedCosts = numeric(assumptions.fixed_costs);
  const financingCharge = numeric(assumptions.debt_amount) * (numeric(assumptions.interest_rate) / 100) / 12;
  const beforeTax = monthlySales - variableCosts - fixedCosts - financingCharge;
  const taxRate = numeric(assumptions.tax_rate) / 100;

  return round(beforeTax * (1 - taxRate));
}

function computeNpvPreview(assumptions) {
  const months = monthsFromHorizon(assumptions.forecast_horizon || '12-months');
  const monthlyFlow = projectedMonthlyCashFlow(assumptions);
  const monthlyRate = numeric(assumptions.discount_rate) / 100 / 12;
  const initialInvestment = numeric(assumptions.capex_plan);

  let npv = -initialInvestment;

  for (let month = 1; month <= months; month += 1) {
    npv += monthlyFlow / ((1 + monthlyRate) ** month);
  }

  return round(npv);
}

function computeIrrPreview(assumptions) {
  const months = monthsFromHorizon(assumptions.forecast_horizon || '12-months');
  const monthlyFlow = projectedMonthlyCashFlow(assumptions);
  const initialInvestment = numeric(assumptions.capex_plan);

  if (initialInvestment <= 0 || monthlyFlow <= 0) {
    return null;
  }

  let low = 0;
  let high = 1;

  for (let step = 0; step < 60; step += 1) {
    const mid = (low + high) / 2;
    let npv = -initialInvestment;

    for (let month = 1; month <= months; month += 1) {
      npv += monthlyFlow / ((1 + mid) ** month);
    }

    if (Math.abs(npv) < 0.0001) {
      return round(mid * 12 * 100);
    }

    if (npv > 0) {
      low = mid;
    } else {
      high = mid;
    }
  }

  return round(((low + high) / 2) * 12 * 100);
}

export function calculateAnalysisModel(financialData = {}, assumptions = {}) {
  const currentAssets = numeric(financialData.current_assets);
  const nonCurrentAssets = numeric(financialData.non_current_assets);
  const currentLiabilities = numeric(financialData.current_liabilities);
  const nonCurrentLiabilities = numeric(financialData.non_current_liabilities);
  const equity = numeric(financialData.equity);
  const revenue = numeric(financialData.revenue);
  const costOfSales = numeric(financialData.cost_of_sales);
  const operatingExpenses = numeric(financialData.operating_expenses);
  const financingCost = numeric(financialData.financing_cost);
  const netIncome = numeric(financialData.net_income);
  const operatingCashFlow = numeric(financialData.operating_cash_flow);

  const totalAssets = currentAssets + nonCurrentAssets;
  const totalLiabilities = currentLiabilities + nonCurrentLiabilities;
  const grossProfit = revenue - costOfSales;
  const operatingProfit = grossProfit - operatingExpenses;
  const inventoryEstimate = estimateInventoryValue(financialData, assumptions);
  const currentRatio = safeDivide(currentAssets, currentLiabilities);
  const workingCapital = currentAssets - currentLiabilities;
  const debtRatio = safeDivide(totalLiabilities, totalAssets);
  const debtToEquity = safeDivide(totalLiabilities, equity);
  const interestCoverage = safeDivide(operatingProfit, financingCost);
  const grossMargin = safeDivide(grossProfit, revenue);
  const operatingMargin = safeDivide(operatingProfit, revenue);
  const netMargin = safeDivide(netIncome, revenue);
  const receivableDays = numeric(assumptions.collection_days);
  const payableDays = numeric(assumptions.payment_days);
  const inventoryDays = numeric(assumptions.inventory_days);
  const operatingCycle = inventoryDays + receivableDays;
  const cashConversionCycle = operatingCycle - payableDays;
  const contributionMarginRatio = 1 - numeric(assumptions.variable_cost_rate) / 100;
  const breakEvenRevenue = contributionMarginRatio > 0
    ? numeric(assumptions.fixed_costs) / contributionMarginRatio
    : null;
  const monthlyProjectedCashFlow = projectedMonthlyCashFlow(assumptions);
  const externalFinancingRequirement = Math.max(
    0,
    numeric(assumptions.minimum_cash_threshold) + numeric(assumptions.capex_plan) - (operatingCashFlow + numeric(assumptions.debt_amount))
  );
  const npvPreview = computeNpvPreview(assumptions);
  const irrPreview = computeIrrPreview(assumptions);

  const metrics = [
    buildMetric('current_ratio', round(currentRatio), 'financial data'),
    buildMetric('working_capital', round(workingCapital), 'financial data'),
    buildMetric('receivable_days', round(receivableDays), 'assumptions or policy baseline'),
    buildMetric('payable_days', round(payableDays), 'assumptions or policy baseline'),
    buildMetric('cash_conversion_cycle', round(cashConversionCycle), 'financial data + assumptions'),
    buildMetric('debt_ratio', debtRatio === null ? null : round(debtRatio * 100), 'financial data'),
    buildMetric('debt_to_equity', round(debtToEquity), 'financial data'),
    buildMetric('interest_coverage', round(interestCoverage), 'financial data'),
    buildMetric('gross_margin', grossMargin === null ? null : round(grossMargin * 100), 'financial data'),
    buildMetric('operating_margin', operatingMargin === null ? null : round(operatingMargin * 100), 'financial data'),
    buildMetric('net_margin', netMargin === null ? null : round(netMargin * 100), 'financial data'),
    buildMetric('break_even_revenue', breakEvenRevenue === null ? null : round(breakEvenRevenue), 'assumptions'),
    buildMetric('external_financing_requirement', round(externalFinancingRequirement), 'financial data + assumptions'),
    buildMetric('npv_preview', npvPreview, 'assumptions preview'),
    buildMetric('irr_preview', irrPreview, 'assumptions preview'),
  ];

  return {
    assumptionsSnapshot: {
      baseSales: numeric(assumptions.base_sales),
      forecastHorizon: assumptions.forecast_horizon || '12-months',
    },
    totals: {
      totalAssets: round(totalAssets),
      totalLiabilities: round(totalLiabilities),
      equity: round(equity),
      grossProfit: round(grossProfit),
      operatingProfit: round(operatingProfit),
      inventoryEstimate: round(inventoryEstimate),
      monthlyProjectedCashFlow: round(monthlyProjectedCashFlow),
    },
    metrics,
    metricsMap: metrics.reduce((accumulator, metric) => {
      accumulator[metric.key] = metric;
      return accumulator;
    }, {}),
    readiness: {
      hasFinancialData: totalAssets > 0 || revenue > 0 || totalLiabilities > 0,
      hasAssumptions: Object.keys(assumptions).length > 0,
    },
  };
}

export function generateRuleFindings(model) {
  const metrics = model.metricsMap || {};
  const findings = [];

  const currentRatio = metrics.current_ratio?.value;
  const workingCapital = metrics.working_capital?.value;
  const cashCycle = metrics.cash_conversion_cycle?.value;
  const debtRatio = metrics.debt_ratio?.value;
  const interestCoverage = metrics.interest_coverage?.value;
  const grossMargin = metrics.gross_margin?.value;
  const operatingMargin = metrics.operating_margin?.value;
  const breakEvenRevenue = metrics.break_even_revenue?.value;
  const npvPreview = metrics.npv_preview?.value;
  const externalFinancingRequirement = metrics.external_financing_requirement?.value;

  if (workingCapital !== null && workingCapital < 0) {
    findings.push({
      ruleId: 'negative-working-capital',
      severity: 'critical',
      dimension: 'working capital',
      title: 'Operating liquidity buffer is exhausted',
      evidence: `Working capital is ${workingCapital.toFixed(2)}, which means current liabilities exceed current assets.`,
      businessInterpretation: 'The operating cycle currently has no short-term liquidity cushion.',
      recommendation: 'Activate cash preservation plan and short-term funding review.',
      metricToMonitor: 'working capital',
      actionType: 'working capital',
    });
  }

  if (currentRatio !== null && currentRatio < 1) {
    findings.push({
      ruleId: 'liquidity-deterioration',
      severity: 'high',
      dimension: 'liquidity',
      title: 'Short-term coverage is below minimum comfort',
      evidence: `Current ratio is ${currentRatio.toFixed(2)}, below the neutral coverage threshold of 1.00.`,
      businessInterpretation: 'Short-term obligations may pressure treasury unless collections or working capital improve.',
      recommendation: 'Review collections, inventory policy, and near-term obligations.',
      metricToMonitor: 'current ratio',
      actionType: 'working capital',
    });
  }

  if (cashCycle !== null && cashCycle > 45) {
    findings.push({
      ruleId: 'slow-collections',
      severity: 'medium',
      dimension: 'working capital',
      title: 'Cash conversion cycle is stretching',
      evidence: `Cash conversion cycle preview is ${cashCycle.toFixed(2)} days.`,
      businessInterpretation: 'Cash is taking longer to return from operations, increasing liquidity pressure.',
      recommendation: 'Tighten credit approval and follow-up collections.',
      metricToMonitor: 'cash conversion cycle',
      actionType: 'working capital',
    });
  }

  if (debtRatio !== null && debtRatio > 60 && (interestCoverage === null || interestCoverage < 2)) {
    findings.push({
      ruleId: 'leverage-pressure',
      severity: 'high',
      dimension: 'leverage',
      title: 'Debt burden is high relative to coverage',
      evidence: `Debt ratio is ${debtRatio.toFixed(2)}% and interest coverage is ${interestCoverage === null ? 'not available' : interestCoverage.toFixed(2)}.`,
      businessInterpretation: 'The capital structure may be amplifying risk faster than operations can absorb it.',
      recommendation: 'Evaluate debt restructuring, refinancing, or operating margin improvement plan.',
      metricToMonitor: 'interest coverage',
      actionType: 'financing',
    });
  }

  if (grossMargin !== null && grossMargin < 25) {
    findings.push({
      ruleId: 'gross-margin-pressure',
      severity: 'high',
      dimension: 'profitability',
      title: 'Direct cost pressure is eroding contribution',
      evidence: `Gross margin stands at ${grossMargin.toFixed(2)}%.`,
      businessInterpretation: 'Direct production or sourcing costs are consuming too much of each sale.',
      recommendation: 'Review pricing, sourcing, productivity, or product mix.',
      metricToMonitor: 'gross margin',
      actionType: 'operating',
    });
  }

  if (operatingMargin !== null && operatingMargin < 10) {
    findings.push({
      ruleId: 'operating-overhead-pressure',
      severity: 'medium',
      dimension: 'profitability',
      title: 'Operating overhead is compressing earnings',
      evidence: `Operating margin is ${operatingMargin.toFixed(2)}%.`,
      businessInterpretation: 'The business is not preserving enough operating profit after overhead structure.',
      recommendation: 'Review administrative and selling expense structure.',
      metricToMonitor: 'operating margin',
      actionType: 'operating',
    });
  }

  if (externalFinancingRequirement !== null && externalFinancingRequirement > 0) {
    findings.push({
      ruleId: 'funding-gap',
      severity: 'high',
      dimension: 'feasibility',
      title: 'Preview funding gap remains uncovered',
      evidence: `Estimated external financing requirement is ${externalFinancingRequirement.toFixed(2)}.`,
      businessInterpretation: 'The current plan still requires additional liquidity support to stay above the defined cash floor.',
      recommendation: 'Secure funding upfront and define liquidity covenants or milestone gates.',
      metricToMonitor: 'external financing requirement',
      actionType: 'financing',
    });
  }

  if (breakEvenRevenue !== null && breakEvenRevenue > 0) {
    const baseSales = numeric(model.assumptionsSnapshot?.baseSales);

    if (baseSales > 0 && breakEvenRevenue > baseSales * 0.95) {
      findings.push({
        ruleId: 'break-even-pressure',
        severity: 'medium',
        dimension: 'feasibility',
        title: 'Break-even level leaves limited execution margin',
        evidence: `Break-even revenue preview is ${breakEvenRevenue.toFixed(2)} against base monthly sales of ${baseSales.toFixed(2)}.`,
        businessInterpretation: 'The operating model may require strong commercial execution to avoid losses.',
        recommendation: 'Revise scale, pricing, mix, or fixed cost structure.',
        metricToMonitor: 'break-even revenue',
        actionType: 'growth',
      });
    }
  }

  if (npvPreview !== null && npvPreview < 0) {
    findings.push({
      ruleId: 'negative-npv',
      severity: 'high',
      dimension: 'feasibility',
      title: 'Preview valuation is destroying value',
      evidence: `NPV preview is ${npvPreview.toFixed(2)} under the current assumption set.`,
      businessInterpretation: 'The projected returns do not yet compensate for the investment and discount rate used.',
      recommendation: 'Reject, redesign, or require stronger commercial and cost assumptions.',
      metricToMonitor: 'NPV preview',
      actionType: 'growth',
    });
  }

  return findings;
}

export function groupedRecommendations(findings) {
  return findings.reduce((accumulator, finding) => {
    const key = finding.actionType || 'monitoring';
    if (!accumulator[key]) {
      accumulator[key] = [];
    }

    accumulator[key].push(finding);
    return accumulator;
  }, {});
}
