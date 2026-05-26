import { bindLogout, ensureAuthenticatedPage, setShellStatus } from './app-shell.js';
import {
  createScenario,
  ensureBaselineScenario,
  getAnalysisCase,
  getCurrentAnalysisCaseId,
  getCurrentScenarioId,
  getScenarioComparison,
  getScenario,
  getScenarios,
  goToAppPage,
  setCurrentScenarioId,
} from './api-client.js';

const statusElement = document.getElementById('scenarios-status');
const caseTitle = document.getElementById('scenarios-case-title');
const activeScenarioSummary = document.getElementById('active-scenario-summary');
const tableBody = document.getElementById('scenarios-table-body');
const cloneSourceSelect = document.getElementById('scenario-clone-source');
const scenarioForm = document.getElementById('scenario-form');
const debugOutput = document.getElementById('scenarios-debug-output');

let analysisCaseId = null;
let scenarios = [];

function setOutput(data) {
  debugOutput.textContent = typeof data === 'string' ? data : JSON.stringify(data, null, 2);
}

function escapeHtml(value) {
  return String(value ?? '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#39;');
}

function renderCloneOptions() {
  cloneSourceSelect.innerHTML = '<option value="">Start from legacy/base assumptions</option>' +
    scenarios.map((scenario) => `<option value="${scenario.id}">${escapeHtml(scenario.name)}</option>`).join('');
}

function renderActiveScenario() {
  const activeScenarioId = getCurrentScenarioId();
  const scenario = scenarios.find((item) => Number(item.id) === Number(activeScenarioId));

  if (!scenario) {
    activeScenarioSummary.innerHTML = '<span>No active scenario selected yet.</span>';
    return;
  }

  activeScenarioSummary.innerHTML = `
    <div class="summary-pair">
      <strong>Name</strong>
      <span>${escapeHtml(scenario.name)}</span>
    </div>
    <div class="summary-pair">
      <strong>Type</strong>
      <span>${escapeHtml(scenario.scenario_type)}</span>
    </div>
    <div class="summary-pair">
      <strong>Horizon</strong>
      <span>${scenario.time_horizon_months} months</span>
    </div>
  `;
}

function renderScenariosTable() {
  if (scenarios.length === 0) {
    tableBody.innerHTML = '<tr><td colspan="9">No scenarios found.</td></tr>';
    return;
  }

  const activeScenarioId = getCurrentScenarioId();
  tableBody.innerHTML = scenarios
    .map(
      (scenario) => `
        <tr>
          <td>${scenario.id}</td>
          <td>${escapeHtml(scenario.name)}</td>
          <td>${escapeHtml(scenario.scenario_type)}</td>
          <td>${scenario.time_horizon_months} months</td>
          <td>${Number(scenario.is_baseline) === 1 ? 'yes' : 'no'}</td>
          <td>${formatMetric(scenario.metrics?.operating_margin, 'percentage')}</td>
          <td>${formatMetric(scenario.metrics?.npv_preview, 'currency')}</td>
          <td>${scenario.critical_findings}</td>
          <td>
            <button type="button" class="button ${Number(activeScenarioId) === Number(scenario.id) ? 'button-secondary' : ''} scenario-action-button" data-scenario-id="${scenario.id}">
              ${Number(activeScenarioId) === Number(scenario.id) ? 'Active' : 'Use scenario'}
            </button>
          </td>
        </tr>
      `
    )
    .join('');
}

function formatMetric(value, type) {
  if (value === null || value === undefined) {
    return 'n/a';
  }

  if (type === 'percentage') {
    return `${Number(value).toFixed(2)}%`;
  }

  if (type === 'currency') {
    return Number(value).toLocaleString(undefined, {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    });
  }

  return String(value);
}

async function refreshScenarios() {
  const [payload, comparisonPayload] = await Promise.all([
    getScenarios(analysisCaseId),
    getScenarioComparison(analysisCaseId),
  ]);
  const baseScenarios = payload.data || [];
  const comparisonMap = new Map((comparisonPayload.data?.scenarios || []).map((item) => [Number(item.scenario_id), item]));
  scenarios = baseScenarios.map((scenario) => ({
    ...scenario,
    ...(comparisonMap.get(Number(scenario.id)) || {}),
  }));

  if (!getCurrentScenarioId() && scenarios.length > 0) {
    const baseline = scenarios.find((item) => Number(item.is_baseline) === 1) || scenarios[0];
    setCurrentScenarioId(baseline.id);
  }

  renderCloneOptions();
  renderScenariosTable();
  renderActiveScenario();
  setOutput(comparisonPayload);
}

async function bootstrapScenariosWorkspace() {
  const user = await ensureAuthenticatedPage({ userSelectors: ['[data-current-user]'] });

  if (!user) {
    return;
  }

  bindLogout();

  analysisCaseId = getCurrentAnalysisCaseId();

  if (!analysisCaseId) {
    setShellStatus(statusElement, 'Create the setup first so scenarios can be attached to an active analysis case.', 'status-error');
    goToAppPage('setup.html');
    return;
  }

  setShellStatus(statusElement, 'Loading scenarios workspace...', 'status');

  try {
    const [analysisCasePayload] = await Promise.all([
      getAnalysisCase(analysisCaseId),
      ensureBaselineScenario(analysisCaseId),
    ]);

    caseTitle.textContent = `${analysisCasePayload.data?.title || 'Current analysis case'} | ${analysisCasePayload.data?.organization_name || ''}`;
    await refreshScenarios();
    setShellStatus(statusElement, 'Scenario builder loaded successfully.', 'status-success');
  } catch (error) {
    setShellStatus(statusElement, `Could not load scenarios workspace: ${error.message}`, 'status-error');
    setOutput(error.message);
  }
}

scenarioForm.addEventListener('submit', async (event) => {
  event.preventDefault();

  const payload = {
    name: document.getElementById('scenario-name').value.trim(),
    scenario_type: document.getElementById('scenario-type').value,
    time_horizon_months: Number(document.getElementById('scenario-horizon-months').value || 0),
    clone_from_scenario_id: Number(document.getElementById('scenario-clone-source').value || 0) || undefined,
  };

  try {
    setShellStatus(statusElement, 'Creating scenario...', 'status');
    const response = await createScenario(analysisCaseId, payload);
    setCurrentScenarioId(response.data?.id || null);
    scenarioForm.reset();
    document.getElementById('scenario-type').value = 'base';
    document.getElementById('scenario-horizon-months').value = '12';
    await refreshScenarios();
    setShellStatus(statusElement, 'Scenario created successfully.', 'status-success');
  } catch (error) {
    setShellStatus(statusElement, `Scenario creation failed: ${error.message}`, 'status-error');
    setOutput(error.message);
  }
});

tableBody.addEventListener('click', async (event) => {
  const button = event.target.closest('.scenario-action-button');

  if (!button) {
    return;
  }

  const scenarioId = Number(button.dataset.scenarioId);

  try {
    const response = await getScenario(scenarioId);
    setCurrentScenarioId(scenarioId);
    renderScenariosTable();
    renderActiveScenario();
    setShellStatus(statusElement, `Scenario #${scenarioId} is now active.`, 'status-success');
    setOutput(response);
  } catch (error) {
    setShellStatus(statusElement, error.message, 'status-error');
    setOutput(error.message);
  }
});

bootstrapScenariosWorkspace();
