import { bindLogout, ensureAuthenticatedPage, setShellStatus } from './app-shell.js';
import { INDICATOR_DEFINITIONS } from './analysis-reference.js';
import {
  getAnalysisCase,
  getAnalyticsSummary,
  getCurrentAnalysisCaseId,
  getCurrentScenarioId,
  goToAppPage,
} from './api-client.js';

const statusElement = document.getElementById('analysis-status');
const caseTitle = document.getElementById('analysis-case-title');
const summaryGrid = document.getElementById('analysis-summary-grid');
const groupsContainer = document.getElementById('analysis-groups');
const sourceSummary = document.getElementById('analysis-source-summary');
const dictionaryBody = document.getElementById('indicator-dictionary-body');

function formatValue(metric) {
  if (metric.value === null || metric.value === undefined) {
    return 'n/a';
  }

  if (metric.unit === 'currency') {
    return Number(metric.value).toLocaleString(undefined, {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    });
  }

  if (metric.unit === 'percentage') {
    return `${Number(metric.value).toFixed(2)}%`;
  }

  if (metric.unit === 'days') {
    return `${Number(metric.value).toFixed(2)} days`;
  }

  if (metric.unit === 'ratio') {
    return Number(metric.value).toFixed(2);
  }

  return String(metric.value);
}

function renderSummary(model) {
  const highlightKeys = ['current_ratio', 'working_capital', 'debt_ratio', 'operating_margin', 'break_even_revenue', 'npv_preview'];
  const metrics = model.metrics.filter((metric) => highlightKeys.includes(metric.key));

  summaryGrid.innerHTML = metrics
    .map(
      (metric) => `
        <article class="metric-card">
          <h3>${metric.label}</h3>
          <div class="metric-value">${formatValue(metric)}</div>
          <div class="metric-subtitle">${metric.group}</div>
        </article>
      `
    )
    .join('');
}

function renderGroups(model) {
  const grouped = model.metrics.reduce((accumulator, metric) => {
    if (!accumulator[metric.group]) {
      accumulator[metric.group] = [];
    }

    accumulator[metric.group].push(metric);
    return accumulator;
  }, {});

  groupsContainer.innerHTML = Object.entries(grouped)
    .map(
      ([group, metrics]) => `
        <section class="metric-section">
          <h4>${group}</h4>
          <div class="metric-list">
            ${metrics
              .map(
                (metric) => `
                  <article class="metric-row-card">
                    <div>
                      <strong>${metric.label}</strong>
                      <p>${metric.formula}</p>
                    </div>
                    <div class="metric-row-value">
                      <div>${formatValue(metric)}</div>
                      <small>${metric.source}</small>
                    </div>
                  </article>
                `
              )
              .join('')}
          </div>
        </section>
      `
    )
    .join('');
}

function renderSourceSummary(analysisCase, financialData, assumptions, model) {
  const scenarioLabel = assumptions.__scenario_name || 'legacy case assumptions';
  const sourceItems = [
    ['Mode', analysisCase.mode || 'n/a'],
    ['Entity', analysisCase.organization_name || 'n/a'],
    ['Financial basis', financialData.financial_base || 'not saved'],
    ['Periodicity', financialData.periodicity || 'not saved'],
    ['Historical periods', financialData.historical_periods || 'n/a'],
    ['Scenario', scenarioLabel],
    ['Forecast horizon', assumptions.forecast_horizon || 'not saved'],
    ['Projected monthly cash flow', model.totals?.monthly_projected_cash_flow === null || model.totals?.monthly_projected_cash_flow === undefined ? 'n/a' : Number(model.totals.monthly_projected_cash_flow).toFixed(2)],
    ['Inventory estimate', model.totals?.inventory_estimate === null || model.totals?.inventory_estimate === undefined ? 'n/a' : Number(model.totals.inventory_estimate).toFixed(2)],
  ];

  sourceSummary.innerHTML = sourceItems
    .map(
      ([label, value]) => `
        <div class="summary-pair">
          <strong>${label}</strong>
          <span>${value}</span>
        </div>
      `
    )
    .join('');
}

function renderDictionary() {
  dictionaryBody.innerHTML = INDICATOR_DEFINITIONS.map(
    (item) => `
      <tr>
        <td>${item.label}</td>
        <td>${item.group}</td>
        <td>${item.formula}</td>
        <td>${item.interpretation}</td>
      </tr>
    `
  ).join('');
}

async function loadAnalysisWorkspace() {
  const user = await ensureAuthenticatedPage({ userSelectors: ['[data-current-user]'] });

  if (!user) {
    return;
  }

  bindLogout();

  const analysisCaseId = getCurrentAnalysisCaseId();

  if (!analysisCaseId) {
    setShellStatus(statusElement, 'Create the setup first so analysis can run on an active case.', 'status-error');
    goToAppPage('setup.html');
    return;
  }

  setShellStatus(statusElement, 'Loading analysis model...', 'status');

  try {
    const scenarioId = getCurrentScenarioId();
    const [analysisCaseResponse, analyticsResponse] = await Promise.all([
      getAnalysisCase(analysisCaseId),
      getAnalyticsSummary(analysisCaseId, scenarioId),
    ]);
    const analysisCase = analysisCaseResponse.data || {};
    const analytics = analyticsResponse.data || {};
    const financialData = analytics.financial_data || {};
    const assumptions = analytics.assumptions || {};
    const model = analytics.model || { metrics: [], totals: {}, readiness: {} };
    const scenarioLabel = assumptions.__scenario_name || analytics.scenario?.name || 'legacy case assumptions';

    caseTitle.textContent = `${analysisCase.title || 'Current analysis case'} | ${analysisCase.organization_name || ''} | ${scenarioLabel}`;
    renderSummary(model);
    renderGroups(model);
    renderSourceSummary(analysisCase, financialData, assumptions, model);
    renderDictionary();

    if (!model.readiness?.has_financial_data) {
      setShellStatus(statusElement, 'Financial data is still incomplete. The analysis workspace shows structural previews only.', 'status-error');
      return;
    }

    if (!model.readiness?.has_assumptions) {
      setShellStatus(statusElement, 'Historical indicators are available, but feasibility metrics will improve once assumptions are saved.', 'status');
      return;
    }

    setShellStatus(statusElement, 'Analysis workspace loaded successfully.', 'status-success');
  } catch (error) {
    setShellStatus(statusElement, `Could not load analysis workspace: ${error.message}`, 'status-error');
  }
}

loadAnalysisWorkspace();
