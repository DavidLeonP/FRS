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
  getAnalysisCase,
  getCurrentAnalysisCaseId,
  setCurrentAnalysisCaseId,
  upsertAnalysisCase,
} from './api-client.js';

const STORAGE_KEY = 'frs.setupDraft';
const form = document.getElementById('setup-form');
const statusElement = document.getElementById('setup-status');
const clearButton = document.querySelector('[data-clear-draft]');

function persistDraft() {
  saveDraft(STORAGE_KEY, collectFormValues(form));
  setShellStatus(statusElement, 'Setup draft autosaved locally.', 'status');
}

async function preloadSetup() {
  const user = await ensureAuthenticatedPage({ userSelectors: ['[data-current-user]'] });

  if (!user) {
    return;
  }

  bindLogout();

  const currentCaseId = getCurrentAnalysisCaseId();

  if (currentCaseId) {
    try {
      const payload = await getAnalysisCase(currentCaseId);
      const data = payload.data || {};

      applyFormValues(form, {
        'operating-mode': data.mode || 'company',
        'entity-name': data.organization_name || '',
        industry: data.industry || '',
        country: data.country || '',
        currency: data.currency || 'USD',
        'reporting-standard': data.reporting_standard || '',
        'scenario-owner': data.scenario_owner || '',
        'scenario-version': data.scenario_version || '',
        'horizon-months': data.horizon_months || 12,
        'benchmark-reference': data.benchmark_reference || '',
        'analysis-objective': data.objective || '',
        'scope-notes': data.scope_notes || '',
      });

      setShellStatus(statusElement, `Loaded analysis case #${data.id} for editing.`, 'status-success');
    } catch (error) {
      setShellStatus(statusElement, `Could not load the active case: ${error.message}`, 'status-error');
    }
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

  const currentCaseId = getCurrentAnalysisCaseId();
  const payload = {
    analysis_case_id: currentCaseId || undefined,
    operating_mode: document.getElementById('operating-mode').value,
    entity_name: document.getElementById('entity-name').value.trim(),
    industry: document.getElementById('industry').value.trim(),
    country: document.getElementById('country').value.trim(),
    currency: document.getElementById('currency').value,
    reporting_standard: document.getElementById('reporting-standard').value.trim(),
    scenario_owner: document.getElementById('scenario-owner').value.trim(),
    scenario_version: document.getElementById('scenario-version').value.trim(),
    horizon_months: Number(document.getElementById('horizon-months').value || 0),
    benchmark_reference: document.getElementById('benchmark-reference').value.trim(),
    analysis_objective: document.getElementById('analysis-objective').value.trim(),
    scope_notes: document.getElementById('scope-notes').value.trim(),
  };

  saveDraft(STORAGE_KEY, collectFormValues(form));
  setShellStatus(statusElement, 'Saving setup to API...', 'status');

  try {
    const response = await upsertAnalysisCase(payload);
    const savedCaseId = Number(response.data?.id || currentCaseId || 0);

    if (savedCaseId > 0) {
      setCurrentAnalysisCaseId(savedCaseId);
    }

    clearDraft(STORAGE_KEY);
    setShellStatus(statusElement, `Setup saved successfully in analysis case #${savedCaseId}.`, 'status-success');
  } catch (error) {
    setShellStatus(statusElement, `Setup save failed: ${error.message}`, 'status-error');
  }
});

clearButton.addEventListener('click', () => {
  form.reset();
  clearDraft(STORAGE_KEY);
  setShellStatus(statusElement, 'Local setup draft cleared.', 'status');
});

preloadSetup();
