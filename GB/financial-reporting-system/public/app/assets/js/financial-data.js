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
  getCurrentAnalysisCaseId,
  getFinancialData,
  goToAppPage,
  upsertFinancialData,
} from './api-client.js';

const STORAGE_KEY = 'frs.financialDataDraft';
const form = document.getElementById('financial-data-form');
const statusElement = document.getElementById('financial-data-status');
const clearButton = document.querySelector('[data-clear-draft]');

function currentCaseIdOrRedirect() {
  const analysisCaseId = getCurrentAnalysisCaseId();

  if (!analysisCaseId) {
    setShellStatus(statusElement, 'Create the setup first so the financial data can be attached to an analysis case.', 'status-error');
    goToAppPage('setup.html');
    return null;
  }

  return analysisCaseId;
}

function persistDraft() {
  saveDraft(STORAGE_KEY, collectFormValues(form));
  setShellStatus(statusElement, 'Financial data draft autosaved locally.', 'status');
}

function fileName(inputId) {
  const input = document.getElementById(inputId);
  return input?.files?.[0]?.name || '';
}

async function preloadFinancialData() {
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
    const response = await getFinancialData(analysisCaseId);
    const data = response.data || {};

    if (Object.keys(data).length > 0) {
      applyFormValues(form, {
        'financial-base': data.financial_base || 'statements',
        periodicity: data.periodicity || 'yearly',
        'historical-periods': data.historical_periods || 3,
        'cutoff-date': data.cutoff_date || '',
        'primary-period-label': data.primary_period_label || '',
        'comparison-period-label': data.comparison_period_label || '',
        'source-notes': data.source_notes || '',
        'current-assets': data.current_assets || 0,
        'non-current-assets': data.non_current_assets || 0,
        'current-liabilities': data.current_liabilities || 0,
        'non-current-liabilities': data.non_current_liabilities || 0,
        equity: data.equity || 0,
        revenue: data.revenue || 0,
        'cost-of-sales': data.cost_of_sales || 0,
        'operating-expenses': data.operating_expenses || 0,
        'financing-cost': data.financing_cost || 0,
        'net-income': data.net_income || 0,
        'operating-cash-flow': data.operating_cash_flow || 0,
        'financing-cash-flow': data.financing_cash_flow || 0,
        'validated-balance-equation': Boolean(Number(data.validated_balance_equation || 0)),
        'validated-subtotals': Boolean(Number(data.validated_subtotals || 0)),
        'validated-duplicates': Boolean(Number(data.validated_duplicates || 0)),
        'validated-negative-values': Boolean(Number(data.validated_negative_values || 0)),
        'validated-mapping-ready': Boolean(Number(data.validated_mapping_ready || 0)),
        'validated-reconciliation-needed': Boolean(Number(data.validated_reconciliation_needed || 0)),
      });

      const savedFiles = [
        data.balance_sheet_file_name,
        data.income_statement_file_name,
        data.cash_flow_file_name,
        data.notes_support_file_name,
      ].filter(Boolean);
      const fileSuffix = savedFiles.length > 0 ? ` Saved file refs: ${savedFiles.join(', ')}` : '';
      setShellStatus(statusElement, `Loaded financial data for analysis case #${analysisCaseId}.${fileSuffix}`, 'status-success');
    }
  } catch (error) {
    setShellStatus(statusElement, `Could not load financial data: ${error.message}`, 'status-error');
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

  const payload = {
    financial_base: document.getElementById('financial-base').value,
    periodicity: document.getElementById('periodicity').value,
    historical_periods: Number(document.getElementById('historical-periods').value || 0),
    cutoff_date: document.getElementById('cutoff-date').value,
    primary_period_label: document.getElementById('primary-period-label').value.trim(),
    comparison_period_label: document.getElementById('comparison-period-label').value.trim(),
    source_notes: document.getElementById('source-notes').value.trim(),
    balance_sheet_file_name: fileName('file-balance-sheet'),
    income_statement_file_name: fileName('file-income-statement'),
    cash_flow_file_name: fileName('file-cash-flow'),
    notes_support_file_name: fileName('file-notes-support'),
    current_assets: Number(document.getElementById('current-assets').value || 0),
    non_current_assets: Number(document.getElementById('non-current-assets').value || 0),
    current_liabilities: Number(document.getElementById('current-liabilities').value || 0),
    non_current_liabilities: Number(document.getElementById('non-current-liabilities').value || 0),
    equity: Number(document.getElementById('equity').value || 0),
    revenue: Number(document.getElementById('revenue').value || 0),
    cost_of_sales: Number(document.getElementById('cost-of-sales').value || 0),
    operating_expenses: Number(document.getElementById('operating-expenses').value || 0),
    financing_cost: Number(document.getElementById('financing-cost').value || 0),
    net_income: Number(document.getElementById('net-income').value || 0),
    operating_cash_flow: Number(document.getElementById('operating-cash-flow').value || 0),
    financing_cash_flow: Number(document.getElementById('financing-cash-flow').value || 0),
    validated_balance_equation: document.getElementById('validated-balance-equation').checked,
    validated_subtotals: document.getElementById('validated-subtotals').checked,
    validated_duplicates: document.getElementById('validated-duplicates').checked,
    validated_negative_values: document.getElementById('validated-negative-values').checked,
    validated_mapping_ready: document.getElementById('validated-mapping-ready').checked,
    validated_reconciliation_needed: document.getElementById('validated-reconciliation-needed').checked,
  };

  saveDraft(STORAGE_KEY, collectFormValues(form));
  setShellStatus(statusElement, 'Saving financial data to API...', 'status');

  try {
    await upsertFinancialData(analysisCaseId, payload);
    clearDraft(STORAGE_KEY);
    setShellStatus(statusElement, `Financial data saved successfully for analysis case #${analysisCaseId}.`, 'status-success');
  } catch (error) {
    setShellStatus(statusElement, `Financial data save failed: ${error.message}`, 'status-error');
  }
});

clearButton.addEventListener('click', () => {
  form.reset();
  clearDraft(STORAGE_KEY);
  setShellStatus(statusElement, 'Local financial data draft cleared.', 'status');
});

preloadFinancialData();
