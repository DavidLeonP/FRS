import { bindLogout, ensureAuthenticatedPage, setShellStatus } from './app-shell.js';
import {
  createStatement,
  ensurePeriodForDate,
  getAccountCatalog,
  getAnalysisCase,
  getCurrentAnalysisCaseId,
  getPeriods,
  getStatement,
  getStatementsByPeriod,
  goToAppPage,
  mapStatement,
} from './api-client.js';

const statusElement = document.getElementById('statements-status');
const caseTitle = document.getElementById('statements-case-title');
const periodSelect = document.getElementById('statement-period-select');
const periodDateInput = document.getElementById('statement-period-date');
const ensurePeriodButton = document.getElementById('ensure-statement-period-button');
const statementTypeSelect = document.getElementById('statement-type');
const sourceTypeSelect = document.getElementById('statement-source-type');
const sourceReferenceInput = document.getElementById('statement-source-reference');
const linesBody = document.getElementById('statement-lines-body');
const addLineButton = document.getElementById('add-statement-line-button');
const resetFormButton = document.getElementById('reset-statement-form-button');
const saveStatementButton = document.getElementById('save-statement-button');
const statementsTableBody = document.getElementById('statements-table-body');
const mappingLinesBody = document.getElementById('mapping-lines-body');
const saveMappingButton = document.getElementById('save-mapping-button');
const debugOutput = document.getElementById('statements-debug-output');

let analysisCaseId = null;
let accountCatalog = [];
let statements = [];
let selectedStatement = null;

const today = new Date().toISOString().slice(0, 10);
periodDateInput.value = today;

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

function formatMoney(value) {
  return Number(value || 0).toFixed(2);
}

function accountOptionsMarkup(selectedCode = '') {
  const options = ['<option value="">Unmapped</option>'];

  accountCatalog.forEach((account) => {
    options.push(`
      <option value="${escapeHtml(account.code)}" ${account.code === selectedCode ? 'selected' : ''}>
        ${escapeHtml(account.code)} - ${escapeHtml(account.name)}
      </option>
    `);
  });

  return options.join('');
}

function statementBadgeClass(status) {
  if (status === 'mapped') {
    return 'badge badge-approved';
  }

  if (status === 'validated') {
    return 'badge badge-posted';
  }

  return 'badge badge-draft';
}

function createStatementLineRow(line = {}) {
  const row = document.createElement('tr');
  row.className = 'statement-line-row';
  row.innerHTML = `
    <td><input class="statement-raw-code inline-input" type="text" value="${escapeHtml(line.raw_account_code || '')}" /></td>
    <td><input class="statement-raw-name inline-input" type="text" value="${escapeHtml(line.raw_account_name || '')}" /></td>
    <td><input class="statement-group inline-input" type="text" value="${escapeHtml(line.account_group || '')}" /></td>
    <td><input class="statement-amount inline-input" type="number" step="0.01" value="${escapeHtml(line.amount || '0.00')}" /></td>
    <td>
      <select class="statement-sign inline-input">
        <option value="positive" ${line.sign_convention === 'positive' ? 'selected' : ''}>positive</option>
        <option value="negative" ${line.sign_convention === 'negative' ? 'selected' : ''}>negative</option>
      </select>
    </td>
    <td>
      <select class="statement-mapped-account inline-input">
        ${accountOptionsMarkup(line.normalized_account_code || '')}
      </select>
    </td>
    <td><input class="statement-notes inline-input" type="text" value="${escapeHtml(line.notes || '')}" /></td>
    <td><button type="button" class="button button-secondary remove-statement-line-button">Remove</button></td>
  `;

  row.querySelector('.remove-statement-line-button').addEventListener('click', () => {
    row.remove();
  });

  return row;
}

function resetStatementForm() {
  statementTypeSelect.value = 'balance_sheet';
  sourceTypeSelect.value = 'manual';
  sourceReferenceInput.value = '';
  linesBody.innerHTML = '';
  addStatementLine({
    raw_account_name: 'Caja y bancos',
    account_group: 'current_assets',
    amount: '0.00',
    sign_convention: 'positive',
  });
  addStatementLine({
    raw_account_name: 'Cuentas por pagar',
    account_group: 'current_liabilities',
    amount: '0.00',
    sign_convention: 'positive',
  });
}

function addStatementLine(line = {}) {
  linesBody.appendChild(createStatementLineRow(line));
}

function collectStatementLines() {
  return Array.from(linesBody.querySelectorAll('.statement-line-row')).map((row) => ({
    raw_account_code: row.querySelector('.statement-raw-code').value.trim(),
    raw_account_name: row.querySelector('.statement-raw-name').value.trim(),
    account_group: row.querySelector('.statement-group').value.trim(),
    amount: Number(row.querySelector('.statement-amount').value || 0),
    sign_convention: row.querySelector('.statement-sign').value,
    normalized_account_code: row.querySelector('.statement-mapped-account').value,
    notes: row.querySelector('.statement-notes').value.trim(),
  }));
}

function renderPeriods(periods) {
  if (periods.length === 0) {
    periodSelect.innerHTML = '<option value="">Create a period first</option>';
    return;
  }

  periodSelect.innerHTML = periods
    .map((period) => `<option value="${period.id}">${escapeHtml(period.period_label)} (${escapeHtml(period.status)})</option>`)
    .join('');
}

function renderStatementsTable(entries) {
  if (entries.length === 0) {
    statementsTableBody.innerHTML = '<tr><td colspan="7">No statements found for the selected period.</td></tr>';
    return;
  }

  statementsTableBody.innerHTML = entries
    .map(
      (statement) => `
        <tr>
          <td>${statement.id}</td>
          <td>${escapeHtml(statement.statement_type)}</td>
          <td>${escapeHtml(statement.source_type)}</td>
          <td><span class="${statementBadgeClass(statement.validation_status)}">${escapeHtml(statement.validation_status)}</span></td>
          <td>${statement.line_count}</td>
          <td>${statement.mapped_lines}</td>
          <td>
            <button type="button" class="button button-secondary statement-action-button" data-action="view" data-statement-id="${statement.id}">View</button>
            <button type="button" class="button statement-action-button" data-action="map" data-statement-id="${statement.id}">Map</button>
          </td>
        </tr>
      `
    )
    .join('');
}

function renderMappingPanel(statement) {
  const lines = statement?.lines || [];

  if (lines.length === 0) {
    mappingLinesBody.innerHTML = '<tr><td colspan="5">Select a statement to map its lines.</td></tr>';
    return;
  }

  mappingLinesBody.innerHTML = lines
    .map(
      (line) => `
        <tr class="mapping-line-row" data-line-id="${line.id}">
          <td>${escapeHtml(line.raw_account_name)}</td>
          <td>${formatMoney(line.amount)}</td>
          <td><input class="mapping-group inline-input" type="text" value="${escapeHtml(line.account_group || '')}" /></td>
          <td>
            <select class="mapping-account inline-input">
              ${accountOptionsMarkup(line.normalized_account_code || '')}
            </select>
          </td>
          <td><input class="mapping-notes inline-input" type="text" value="${escapeHtml(line.notes || '')}" /></td>
        </tr>
      `
    )
    .join('');
}

async function loadPeriods() {
  const payload = await getPeriods(analysisCaseId);
  renderPeriods(payload.data || []);
}

async function loadStatementsForSelectedPeriod() {
  const periodId = Number(periodSelect.value || 0);

  if (periodId <= 0) {
    renderStatementsTable([]);
    return;
  }

  const payload = await getStatementsByPeriod(periodId);
  statements = payload.data || [];
  renderStatementsTable(statements);
}

async function ensurePeriodAndReload() {
  const payload = await ensurePeriodForDate(analysisCaseId, { date: periodDateInput.value });
  setOutput(payload);
  await loadPeriods();
  periodSelect.value = String(payload.data?.id || '');
  await loadStatementsForSelectedPeriod();
}

async function saveStatement() {
  const periodId = Number(periodSelect.value || 0);

  if (periodId <= 0) {
    setShellStatus(statusElement, 'Select or create a reporting period first.', 'status-error');
    return;
  }

  const lines = collectStatementLines();

  if (lines.length === 0) {
    setShellStatus(statusElement, 'Add at least one statement line.', 'status-error');
    return;
  }

  const payload = {
    statement_type: statementTypeSelect.value,
    source_type: sourceTypeSelect.value,
    source_reference: sourceReferenceInput.value.trim(),
    lines,
  };

  setShellStatus(statusElement, 'Saving statement...', 'status');
  const response = await createStatement(periodId, payload);
  setOutput(response);
  resetStatementForm();
  await loadStatementsForSelectedPeriod();
  setShellStatus(statusElement, 'Statement saved successfully.', 'status-success');
}

async function viewStatement(statementId) {
  const payload = await getStatement(statementId);
  selectedStatement = payload.data || null;
  renderMappingPanel(selectedStatement);
  setOutput(payload);
}

async function saveMapping() {
  if (!selectedStatement?.id) {
    setShellStatus(statusElement, 'Select a saved statement first.', 'status-error');
    return;
  }

  const lines = Array.from(mappingLinesBody.querySelectorAll('.mapping-line-row')).map((row) => ({
    id: Number(row.dataset.lineId),
    account_group: row.querySelector('.mapping-group').value.trim(),
    normalized_account_code: row.querySelector('.mapping-account').value,
    notes: row.querySelector('.mapping-notes').value.trim(),
  }));

  setShellStatus(statusElement, 'Saving statement mapping...', 'status');
  const response = await mapStatement(selectedStatement.id, { lines });
  selectedStatement = response.data || null;
  renderMappingPanel(selectedStatement);
  setOutput(response);
  await loadStatementsForSelectedPeriod();
  setShellStatus(statusElement, 'Statement mapping saved successfully.', 'status-success');
}

async function bootstrapStatementsWorkspace() {
  const user = await ensureAuthenticatedPage({ userSelectors: ['[data-current-user]'] });

  if (!user) {
    return;
  }

  bindLogout();

  analysisCaseId = getCurrentAnalysisCaseId();

  if (!analysisCaseId) {
    setShellStatus(statusElement, 'Create the setup first so statements can be attached to an active analysis case.', 'status-error');
    goToAppPage('setup.html');
    return;
  }

  setShellStatus(statusElement, 'Loading statements workspace...', 'status');

  try {
    const [analysisCasePayload, accountsPayload] = await Promise.all([
      getAnalysisCase(analysisCaseId),
      getAccountCatalog(),
    ]);

    accountCatalog = accountsPayload.data || [];
    caseTitle.textContent = `${analysisCasePayload.data?.title || 'Current analysis case'} | ${analysisCasePayload.data?.organization_name || ''}`;

    resetStatementForm();
    await loadPeriods();
    await loadStatementsForSelectedPeriod();
    renderMappingPanel(null);

    setShellStatus(statusElement, 'Statements workspace loaded successfully.', 'status-success');
  } catch (error) {
    setShellStatus(statusElement, `Could not load statements workspace: ${error.message}`, 'status-error');
    setOutput(error.message);
  }
}

ensurePeriodButton.addEventListener('click', async () => {
  try {
    await ensurePeriodAndReload();
  } catch (error) {
    setShellStatus(statusElement, error.message, 'status-error');
    setOutput(error.message);
  }
});

periodSelect.addEventListener('change', async () => {
  try {
    await loadStatementsForSelectedPeriod();
  } catch (error) {
    setShellStatus(statusElement, error.message, 'status-error');
    setOutput(error.message);
  }
});

addLineButton.addEventListener('click', () => addStatementLine());
resetFormButton.addEventListener('click', () => resetStatementForm());

saveStatementButton.addEventListener('click', async () => {
  try {
    await saveStatement();
  } catch (error) {
    setShellStatus(statusElement, error.message, 'status-error');
    setOutput(error.message);
  }
});

statementsTableBody.addEventListener('click', async (event) => {
  const button = event.target.closest('.statement-action-button');

  if (!button) {
    return;
  }

  const statementId = Number(button.dataset.statementId);
  const action = button.dataset.action;

  try {
    await viewStatement(statementId);

    if (action === 'map') {
      setShellStatus(statusElement, `Statement #${statementId} loaded into the mapping panel.`, 'status-success');
    }
  } catch (error) {
    setShellStatus(statusElement, error.message, 'status-error');
    setOutput(error.message);
  }
});

saveMappingButton.addEventListener('click', async () => {
  try {
    await saveMapping();
  } catch (error) {
    setShellStatus(statusElement, error.message, 'status-error');
    setOutput(error.message);
  }
});

bootstrapStatementsWorkspace();
