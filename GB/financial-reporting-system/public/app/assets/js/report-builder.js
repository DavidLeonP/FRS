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
  getCurrentScenarioId,
  generateReport,
  getReportPreview,
  getReportDraft,
  getReportVersions,
  goToAppPage,
  upsertReportDraft,
} from './api-client.js';

const STORAGE_KEY = 'frs.reportBuilderDraft';
const form = document.getElementById('report-builder-form');
const statusElement = document.getElementById('report-builder-status');
const clearButton = document.querySelector('[data-clear-draft]');
const previewButton = document.getElementById('report-preview-button');
const generateButton = document.getElementById('report-generate-button');
const previewOutput = document.getElementById('report-preview-output');
const versionsList = document.getElementById('report-versions-list');

function currentCaseIdOrRedirect() {
  const analysisCaseId = getCurrentAnalysisCaseId();

  if (!analysisCaseId) {
    setShellStatus(statusElement, 'Create the setup first so the report draft can be attached to an analysis case.', 'status-error');
    goToAppPage('setup.html');
    return null;
  }

  return analysisCaseId;
}

function persistDraft() {
  saveDraft(STORAGE_KEY, collectFormValues(form));
  setShellStatus(statusElement, 'Report draft autosaved locally.', 'status');
}

function buildPayload() {
  return {
    report_title: document.getElementById('report-title').value.trim(),
    report_entity_name: document.getElementById('report-entity-name').value.trim(),
    report_periods: document.getElementById('report-periods').value.trim(),
    final_recommendation: document.getElementById('final-recommendation').value,
    overall_conclusion: document.getElementById('overall-conclusion').value.trim(),
    positive_finding_1: document.getElementById('positive-finding-1').value.trim(),
    positive_finding_2: document.getElementById('positive-finding-2').value.trim(),
    positive_finding_3: document.getElementById('positive-finding-3').value.trim(),
    risk_finding_1: document.getElementById('risk-finding-1').value.trim(),
    risk_finding_2: document.getElementById('risk-finding-2').value.trim(),
    risk_finding_3: document.getElementById('risk-finding-3').value.trim(),
    validation_warnings: document.getElementById('validation-warnings').value.trim(),
    analyst_commentary: document.getElementById('analyst-commentary').value.trim(),
    include_formulas_annex: document.getElementById('include-formulas-annex').checked,
    include_scenario_annex: document.getElementById('include-scenario-annex').checked,
    include_account_mapping_annex: document.getElementById('include-account-mapping-annex').checked,
    include_movement_summary_annex: document.getElementById('include-movement-summary-annex').checked,
    workflow_draft_generated: document.getElementById('workflow-draft-generated').checked,
    workflow_reviewed: document.getElementById('workflow-reviewed').checked,
    workflow_management_adjusted: document.getElementById('workflow-management-adjusted').checked,
    workflow_approved: document.getElementById('workflow-approved').checked,
  };
}

function renderVersions(versions) {
  if (!versionsList) {
    return;
  }

  if (!versions || versions.length === 0) {
    versionsList.innerHTML = '<p>No generated versions yet.</p>';
    return;
  }

  versionsList.innerHTML = versions
    .map(
      (version) => `
        <article class="info-panel compact-panel">
          <h3>${version.version_label || `Report #${version.id}`}</h3>
          <p>Status: ${version.status || 'generated'}</p>
          <p>Storage: ${version.storage_reference || 'n/a'}</p>
        </article>
      `,
    )
    .join('');
}

async function loadPreviewAndVersions(analysisCaseId) {
  const scenarioId = getCurrentScenarioId();

  try {
    const [previewResponse, versionsResponse] = await Promise.all([
      getReportPreview(analysisCaseId, scenarioId),
      getReportVersions(analysisCaseId),
    ]);

    previewOutput.textContent = JSON.stringify(previewResponse.data || {}, null, 2);
    renderVersions(versionsResponse.data || []);
  } catch (error) {
    previewOutput.textContent = `Preview unavailable: ${error.message}`;
  }
}

async function preloadReportDraft() {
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
    const [draftResponse, caseResponse] = await Promise.all([
      getReportDraft(analysisCaseId),
      getAnalysisCase(analysisCaseId),
    ]);
    const draft = draftResponse.data || {};
    const analysisCase = caseResponse.data || {};

    if (Object.keys(draft).length > 0) {
      applyFormValues(form, {
        'report-title': draft.report_title || '',
        'report-entity-name': draft.report_entity_name || analysisCase.organization_name || '',
        'report-periods': draft.report_periods || '',
        'final-recommendation': draft.final_recommendation || 'monitor',
        'overall-conclusion': draft.overall_conclusion || '',
        'positive-finding-1': draft.positive_finding_1 || '',
        'positive-finding-2': draft.positive_finding_2 || '',
        'positive-finding-3': draft.positive_finding_3 || '',
        'risk-finding-1': draft.risk_finding_1 || '',
        'risk-finding-2': draft.risk_finding_2 || '',
        'risk-finding-3': draft.risk_finding_3 || '',
        'validation-warnings': draft.validation_warnings || '',
        'analyst-commentary': draft.analyst_commentary || '',
        'include-formulas-annex': Boolean(Number(draft.include_formulas_annex || 0)),
        'include-scenario-annex': Boolean(Number(draft.include_scenario_annex || 0)),
        'include-account-mapping-annex': Boolean(Number(draft.include_account_mapping_annex || 0)),
        'include-movement-summary-annex': Boolean(Number(draft.include_movement_summary_annex || 0)),
        'workflow-draft-generated': Boolean(Number(draft.workflow_draft_generated || 0)),
        'workflow-reviewed': Boolean(Number(draft.workflow_reviewed || 0)),
        'workflow-management-adjusted': Boolean(Number(draft.workflow_management_adjusted || 0)),
        'workflow-approved': Boolean(Number(draft.workflow_approved || 0)),
      });

      setShellStatus(statusElement, `Loaded report draft for analysis case #${analysisCaseId}.`, 'status-success');
    } else {
      applyFormValues(form, {
        'report-entity-name': analysisCase.organization_name || '',
        'report-title': analysisCase.title || '',
      });
    }
  } catch (error) {
    setShellStatus(statusElement, `Could not load report draft: ${error.message}`, 'status-error');
  }

  const localDraft = loadDraft(STORAGE_KEY, {});
  applyFormValues(form, localDraft);
  await loadPreviewAndVersions(analysisCaseId);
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

  const payload = buildPayload();

  saveDraft(STORAGE_KEY, collectFormValues(form));
  setShellStatus(statusElement, 'Saving report draft to API...', 'status');

  try {
    await upsertReportDraft(analysisCaseId, payload);
    clearDraft(STORAGE_KEY);
    setShellStatus(statusElement, `Report draft saved successfully for analysis case #${analysisCaseId}.`, 'status-success');
  } catch (error) {
    setShellStatus(statusElement, `Report draft save failed: ${error.message}`, 'status-error');
  }
});

clearButton.addEventListener('click', () => {
  form.reset();
  clearDraft(STORAGE_KEY);
  setShellStatus(statusElement, 'Local report draft cleared.', 'status');
});

previewButton.addEventListener('click', async () => {
  const analysisCaseId = currentCaseIdOrRedirect();
  if (!analysisCaseId) {
    return;
  }

  setShellStatus(statusElement, 'Loading backend report preview...', 'status');

  try {
    await upsertReportDraft(analysisCaseId, buildPayload());
    await loadPreviewAndVersions(analysisCaseId);
    setShellStatus(statusElement, 'Backend report preview loaded successfully.', 'status-success');
  } catch (error) {
    setShellStatus(statusElement, `Report preview failed: ${error.message}`, 'status-error');
  }
});

generateButton.addEventListener('click', async () => {
  const analysisCaseId = currentCaseIdOrRedirect();
  if (!analysisCaseId) {
    return;
  }

  const scenarioId = getCurrentScenarioId();
  setShellStatus(statusElement, 'Generating archived report version...', 'status');

  try {
    await upsertReportDraft(analysisCaseId, buildPayload());
    const response = await generateReport(analysisCaseId, scenarioId);
    previewOutput.textContent = JSON.stringify(response.data?.dataset || {}, null, 2);
    await loadPreviewAndVersions(analysisCaseId);
    setShellStatus(statusElement, 'Report generated, metrics persisted, and version archived.', 'status-success');
  } catch (error) {
    setShellStatus(statusElement, `Report generation failed: ${error.message}`, 'status-error');
  }
});

preloadReportDraft();
