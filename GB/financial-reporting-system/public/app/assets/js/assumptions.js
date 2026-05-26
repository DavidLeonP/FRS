import {
  applyFormValues,
  bindLogout,
  clearDraft,
  collectFormValues,
  ensureAuthenticatedPage,
  loadDraft,
  saveDraft,
  setShellStatus,
} from './app-shell.js';
import {
  getAssumptions,
  getCurrentAnalysisCaseId,
  getCurrentScenarioId,
  getScenario,
  getScenarioAssumptions,
  goToAppPage,
  upsertAssumptions,
  upsertScenarioAssumptions,
} from './api-client.js';

const STORAGE_KEY = 'frs.assumptionsDraft';
const form = document.getElementById('assumptions-form');
const statusElement = document.getElementById('assumptions-status');
const clearButton = document.querySelector('[data-clear-draft]');

function currentCaseIdOrRedirect() {
  const analysisCaseId = getCurrentAnalysisCaseId();

  if (!analysisCaseId) {
    setShellStatus(statusElement, 'Create the setup first so assumptions can be attached to an analysis case.', 'status-error');
    goToAppPage('setup.html');
    return null;
  }

  return analysisCaseId;
}

function persistDraft() {
  saveDraft(STORAGE_KEY, collectFormValues(form));
  setShellStatus(statusElement, 'Assumptions draft autosaved locally.', 'status');
}

async function preloadAssumptions() {
  const user = await ensureAuthenticatedPage({ userSelectors: ['[data-current-user]'] });

  if (!user) {
    return;
  }

  bindLogout();

  const analysisCaseId = currentCaseIdOrRedirect();

  if (!analysisCaseId) {
    return;
  }

  try {
    const scenarioId = getCurrentScenarioId();
    let response;
    let loadedFrom = `analysis case #${analysisCaseId}`;

    if (scenarioId) {
      response = await getScenarioAssumptions(scenarioId);
      const scenarioResponse = await getScenario(scenarioId);
      loadedFrom = `scenario "${scenarioResponse.data?.name || scenarioId}"`;
    } else {
      response = await getAssumptions(analysisCaseId);
    }

    const data = response.data || {};

    if (Object.keys(data).length > 0) {
      applyFormValues(form, {
        'forecast-horizon': data.forecast_horizon || '12-months',
        'base-sales': data.base_sales || 0,
        'growth-rate': data.growth_rate || 0,
        'variable-cost-rate': data.variable_cost_rate || 0,
        'fixed-costs': data.fixed_costs || 0,
        'collection-days': data.collection_days || 30,
        'payment-days': data.payment_days || 30,
        'inventory-days': data.inventory_days || 0,
        'capex-plan': data.capex_plan || 0,
        'debt-amount': data.debt_amount || 0,
        'interest-rate': data.interest_rate || 0,
        'debt-term-months': data.debt_term_months || 0,
        'tax-rate': data.tax_rate || 0,
        'dividend-policy': data.dividend_policy || 0,
        'minimum-cash-threshold': data.minimum_cash_threshold || 0,
        'discount-rate': data.discount_rate || 0,
        'sales-notes': data.sales_notes || '',
        'financing-notes': data.financing_notes || '',
        'benchmark-notes': data.benchmark_notes || '',
        'scenario-conservative': Boolean(Number(data.scenario_conservative || 0)),
        'scenario-base': Boolean(Number(data.scenario_base || 0)),
        'scenario-optimistic': Boolean(Number(data.scenario_optimistic || 0)),
        'seed-from-history': Boolean(Number(data.seed_from_history || 0)),
      });

      setShellStatus(statusElement, `Loaded assumptions for ${loadedFrom}.`, 'status-success');
    }
  } catch (error) {
    setShellStatus(statusElement, `Could not load assumptions: ${error.message}`, 'status-error');
  }

  const localDraft = loadDraft(STORAGE_KEY, {});
  applyFormValues(form, localDraft);
}

form.addEventListener('input', () => {
  window.clearTimeout(form.__draftTimer);
  form.__draftTimer = window.setTimeout(persistDraft, 250);
});

form.addEventListener('change', () => {
  window.clearTimeout(form.__draftTimer);
  form.__draftTimer = window.setTimeout(persistDraft, 100);
});

form.addEventListener('submit', async (event) => {
  event.preventDefault();

  const analysisCaseId = currentCaseIdOrRedirect();

  if (!analysisCaseId) {
    return;
  }

  const scenarioId = getCurrentScenarioId();

  const payload = {
    forecast_horizon: document.getElementById('forecast-horizon').value,
    base_sales: Number(document.getElementById('base-sales').value || 0),
    growth_rate: Number(document.getElementById('growth-rate').value || 0),
    variable_cost_rate: Number(document.getElementById('variable-cost-rate').value || 0),
    fixed_costs: Number(document.getElementById('fixed-costs').value || 0),
    collection_days: Number(document.getElementById('collection-days').value || 0),
    payment_days: Number(document.getElementById('payment-days').value || 0),
    inventory_days: Number(document.getElementById('inventory-days').value || 0),
    capex_plan: Number(document.getElementById('capex-plan').value || 0),
    debt_amount: Number(document.getElementById('debt-amount').value || 0),
    interest_rate: Number(document.getElementById('interest-rate').value || 0),
    debt_term_months: Number(document.getElementById('debt-term-months').value || 0),
    tax_rate: Number(document.getElementById('tax-rate').value || 0),
    dividend_policy: Number(document.getElementById('dividend-policy').value || 0),
    minimum_cash_threshold: Number(document.getElementById('minimum-cash-threshold').value || 0),
    discount_rate: Number(document.getElementById('discount-rate').value || 0),
    sales_notes: document.getElementById('sales-notes').value.trim(),
    financing_notes: document.getElementById('financing-notes').value.trim(),
    benchmark_notes: document.getElementById('benchmark-notes').value.trim(),
    scenario_conservative: document.getElementById('scenario-conservative').checked,
    scenario_base: document.getElementById('scenario-base').checked,
    scenario_optimistic: document.getElementById('scenario-optimistic').checked,
    seed_from_history: document.getElementById('seed-from-history').checked,
  };

  saveDraft(STORAGE_KEY, collectFormValues(form));
  setShellStatus(statusElement, 'Saving assumptions to API...', 'status');

  try {
    if (scenarioId) {
      await upsertScenarioAssumptions(scenarioId, payload);
    } else {
      await upsertAssumptions(analysisCaseId, payload);
    }
    clearDraft(STORAGE_KEY);
    setShellStatus(
      statusElement,
      scenarioId
        ? `Assumptions saved successfully for active scenario #${scenarioId}.`
        : `Assumptions saved successfully for analysis case #${analysisCaseId}.`,
      'status-success'
    );
  } catch (error) {
    setShellStatus(statusElement, `Assumptions save failed: ${error.message}`, 'status-error');
  }
});

clearButton.addEventListener('click', () => {
  form.reset();
  clearDraft(STORAGE_KEY);
  setShellStatus(statusElement, 'Local assumptions draft cleared.', 'status');
});

preloadAssumptions();
