import { bindLogout, ensureAuthenticatedPage, setShellStatus } from './app-shell.js';
import {
  approveJournalEntryRequest,
  cancelJournalEntryRequest,
  createJournalEntry,
  getAccountCatalog,
  getAnalysisCase,
  getCurrentAnalysisCaseId,
  getJournalBook,
  getJournalEntries,
  getJournalEntry,
  goToAppPage,
  postJournalEntryRequest,
  reverseJournalEntryRequest,
} from './api-client.js';

const statusElement = document.getElementById('journal-page-status');
const caseTitle = document.getElementById('journal-case-title');
const analysisCaseIdInput = document.getElementById('dedicated-analysis-case-id');
const referenceInput = document.getElementById('dedicated-entry-reference');
const documentNumberInput = document.getElementById('dedicated-entry-document-number');
const descriptionInput = document.getElementById('dedicated-entry-description');
const documentDateInput = document.getElementById('dedicated-entry-document-date');
const postingDateInput = document.getElementById('dedicated-entry-posting-date');
const linesBody = document.getElementById('dedicated-journal-lines-body');
const totalsElement = document.getElementById('dedicated-journal-totals');
const queueTableBody = document.getElementById('dedicated-queue-table-body');
const historyTableBody = document.getElementById('dedicated-history-table-body');
const journalBookBody = document.getElementById('dedicated-journal-book-body');
const debugOutput = document.getElementById('dedicated-journal-debug-output');
const journalForm = document.getElementById('dedicated-journal-form');
const addLineButton = document.getElementById('dedicated-add-line-button');
const resetButton = document.getElementById('dedicated-reset-journal-button');

let accountCatalog = [];
let journalEntries = [];

const today = new Date().toISOString().slice(0, 10);
documentDateInput.value = today;
postingDateInput.value = today;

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

function badgeClass(status) {
  if (status === 'approved') {
    return 'badge badge-approved';
  }

  if (status === 'posted') {
    return 'badge badge-posted';
  }

  if (status === 'cancelled') {
    return 'badge badge-cancelled';
  }

  if (status === 'reversed') {
    return 'badge badge-reversed';
  }

  return 'badge badge-draft';
}

function accountOptionsMarkup(selectedCode = '') {
  if (accountCatalog.length === 0) {
    return '<option value="">Load accounts first</option>';
  }

  return accountCatalog
    .map(
      (account) => `
        <option value="${escapeHtml(account.code)}" ${account.code === selectedCode ? 'selected' : ''}>
          ${escapeHtml(account.code)} - ${escapeHtml(account.name)}
        </option>
      `
    )
    .join('');
}

function updateTotals() {
  let totalDebit = 0;
  let totalCredit = 0;

  linesBody.querySelectorAll('.journal-line').forEach((row) => {
    totalDebit += Number(row.querySelector('.line-debit').value || 0);
    totalCredit += Number(row.querySelector('.line-credit').value || 0);
  });

  const difference = totalDebit - totalCredit;
  const statusText = Math.abs(difference) < 0.0001 ? 'Balanced' : 'Unbalanced';
  totalsElement.textContent =
    `Debit: ${formatMoney(totalDebit)} | Credit: ${formatMoney(totalCredit)} | Difference: ${formatMoney(difference)} | ${statusText}`;
}

function createLineRow(line = {}) {
  const row = document.createElement('tr');
  row.className = 'journal-line';
  row.innerHTML = `
    <td>
      <select class="line-account inline-input">
        ${accountOptionsMarkup(line.normalized_account_code || '')}
      </select>
    </td>
    <td><input class="line-debit inline-input" type="number" min="0" step="0.01" value="${escapeHtml(line.debit_amount || '0.00')}" /></td>
    <td><input class="line-credit inline-input" type="number" min="0" step="0.01" value="${escapeHtml(line.credit_amount || '0.00')}" /></td>
    <td><input class="line-notes inline-input" type="text" value="${escapeHtml(line.notes || '')}" /></td>
    <td><button type="button" class="button button-secondary line-remove-button">Remove</button></td>
  `;

  row.querySelectorAll('input, select').forEach((element) => {
    element.addEventListener('input', updateTotals);
    element.addEventListener('change', updateTotals);
  });

  row.querySelector('.line-remove-button').addEventListener('click', () => {
    row.remove();
    updateTotals();
  });

  return row;
}

function addLine(line = {}) {
  linesBody.appendChild(createLineRow(line));
  updateTotals();
}

function collectLines() {
  return Array.from(linesBody.querySelectorAll('.journal-line')).map((row) => ({
    normalized_account_code: row.querySelector('.line-account').value,
    debit_amount: formatMoney(row.querySelector('.line-debit').value),
    credit_amount: formatMoney(row.querySelector('.line-credit').value),
    notes: row.querySelector('.line-notes').value.trim(),
  }));
}

function resetJournalForm() {
  referenceInput.value = 'AJ-0001';
  documentNumberInput.value = 'DOC-001';
  descriptionInput.value = 'Manual adjustment entry';
  documentDateInput.value = today;
  postingDateInput.value = today;
  linesBody.innerHTML = '';
  addLine({ normalized_account_code: '110101', debit_amount: '0.00', credit_amount: '0.00' });
  addLine({ normalized_account_code: '310101', debit_amount: '0.00', credit_amount: '0.00' });
  setOutput('');
}

function renderQueue(entries) {
  const queueEntries = entries.filter((entry) => entry.status === 'draft' || entry.status === 'approved');

  if (queueEntries.length === 0) {
    queueTableBody.innerHTML = '<tr><td colspan="7">No draft or approved entries pending action.</td></tr>';
    return;
  }

  queueTableBody.innerHTML = queueEntries
    .map((entry) => {
      const actions = [
        `<button type="button" class="button button-secondary entry-action-button" data-action="view" data-entry-id="${entry.id}">View</button>`,
      ];

      if (entry.status === 'draft') {
        actions.push(`<button type="button" class="button entry-action-button" data-action="approve" data-entry-id="${entry.id}">Approve</button>`);
        actions.push(`<button type="button" class="button button-secondary entry-action-button" data-action="cancel" data-entry-id="${entry.id}">Cancel</button>`);
      }

      if (entry.status === 'approved') {
        actions.push(`<button type="button" class="button entry-action-button" data-action="post" data-entry-id="${entry.id}">Post</button>`);
        actions.push(`<button type="button" class="button button-secondary entry-action-button" data-action="cancel" data-entry-id="${entry.id}">Cancel</button>`);
      }

      return `
        <tr>
          <td>${entry.id}</td>
          <td><span class="${badgeClass(entry.status)}">${escapeHtml(entry.status)}</span></td>
          <td>${escapeHtml(entry.document_number || '')}</td>
          <td>${escapeHtml(entry.description || '')}</td>
          <td>${formatMoney(entry.total_debit)}</td>
          <td>${formatMoney(entry.total_credit)}</td>
          <td>${actions.join(' ')}</td>
        </tr>
      `;
    })
    .join('');
}

function renderHistory(entries) {
  const historyEntries = entries.filter((entry) => entry.status === 'posted' || entry.status === 'cancelled' || entry.status === 'reversed');

  if (historyEntries.length === 0) {
    historyTableBody.innerHTML = '<tr><td colspan="7">No posted or closed journal history found.</td></tr>';
    return;
  }

  historyTableBody.innerHTML = historyEntries
    .map((entry) => {
      const actions = [
        `<button type="button" class="button button-secondary entry-action-button" data-action="view" data-entry-id="${entry.id}">View</button>`,
      ];

      if (entry.status === 'posted') {
        actions.push(`<button type="button" class="button button-secondary entry-action-button" data-action="reverse" data-entry-id="${entry.id}">Reverse</button>`);
      }

      return `
        <tr>
          <td>${entry.id}</td>
          <td><span class="${badgeClass(entry.status)}">${escapeHtml(entry.status)}</span></td>
          <td>${escapeHtml(entry.document_number || '')}</td>
          <td>${escapeHtml(entry.description || '')}</td>
          <td>${formatMoney(entry.total_debit)}</td>
          <td>${formatMoney(entry.total_credit)}</td>
          <td>${actions.join(' ')}</td>
        </tr>
      `;
    })
    .join('');
}

function renderJournalBook(entries) {
  if (!entries || entries.length === 0) {
    journalBookBody.innerHTML = '<tr><td colspan="6">No posted journal book entries found.</td></tr>';
    return;
  }

  journalBookBody.innerHTML = entries
    .map(
      (entry) => `
        <tr>
          <td>${entry.id}</td>
          <td>${escapeHtml(entry.posting_date)}</td>
          <td>${escapeHtml(entry.document_number || '')}</td>
          <td>${escapeHtml(entry.description || '')}</td>
          <td>${formatMoney(entry.total_debit)}</td>
          <td>${formatMoney(entry.total_credit)}</td>
        </tr>
      `
    )
    .join('');
}

async function loadAccounts() {
  const payload = await getAccountCatalog();
  accountCatalog = payload.data || [];
}

async function loadEntries() {
  const analysisCaseId = Number(analysisCaseIdInput.value || 0);
  const [entriesPayload, bookPayload] = await Promise.all([
    getJournalEntries(analysisCaseId),
    getJournalBook(analysisCaseId),
  ]);

  journalEntries = entriesPayload.data || [];
  renderQueue(journalEntries);
  renderHistory(journalEntries);
  renderJournalBook(bookPayload.data || []);
}

async function viewEntry(entryId) {
  const payload = await getJournalEntry(entryId);
  setOutput(payload);
}

async function approveEntry(entryId) {
  const payload = await approveJournalEntryRequest(entryId);
  setOutput(payload);
  await loadEntries();
}

async function postEntry(entryId) {
  const payload = await postJournalEntryRequest(entryId);
  setOutput(payload);
  await loadEntries();
}

async function cancelEntry(entryId) {
  const reason = window.prompt('Cancellation reason:', 'Cancelled before posting') || '';
  const payload = await cancelJournalEntryRequest(entryId, { reason });
  setOutput(payload);
  await loadEntries();
}

async function reverseEntry(entryId) {
  const reversalDate = window.prompt('Reversal posting date (YYYY-MM-DD):', today) || '';
  const reason = window.prompt('Reversal reason:', 'Reversal of posted entry') || '';
  const payload = await reverseJournalEntryRequest(entryId, {
    reversal_date: reversalDate,
    reason,
  });
  setOutput(payload);
  await loadEntries();
}

async function bootstrapJournalWorkspace() {
  const user = await ensureAuthenticatedPage({ userSelectors: ['[data-current-user]'] });

  if (!user) {
    return;
  }

  bindLogout();

  const analysisCaseId = getCurrentAnalysisCaseId();

  if (!analysisCaseId) {
    setShellStatus(statusElement, 'Create the setup first so journal entries can be attached to an active analysis case.', 'status-error');
    goToAppPage('setup.html');
    return;
  }

  analysisCaseIdInput.value = String(analysisCaseId);
  setShellStatus(statusElement, 'Loading journal entry workspace...', 'status');

  try {
    const [analysisCasePayload] = await Promise.all([
      getAnalysisCase(analysisCaseId),
      loadAccounts(),
    ]);

    const analysisCase = analysisCasePayload.data || {};
    caseTitle.textContent = `${analysisCase.title || 'Current analysis case'} | ${analysisCase.organization_name || ''}`;

    resetJournalForm();
    await loadEntries();
    setShellStatus(statusElement, 'Journal entry workspace loaded successfully.', 'status-success');
  } catch (error) {
    setShellStatus(statusElement, `Could not load journal entry workspace: ${error.message}`, 'status-error');
  }
}

journalForm.addEventListener('submit', async (event) => {
  event.preventDefault();

  const lines = collectLines();

  if (lines.length < 2) {
    setShellStatus(statusElement, 'A journal entry requires at least two lines.', 'status-error');
    return;
  }

  const payload = {
    reference: referenceInput.value.trim(),
    document_number: documentNumberInput.value.trim(),
    description: descriptionInput.value.trim(),
    document_date: documentDateInput.value,
    posting_date: postingDateInput.value,
    currency: 'USD',
    lines,
  };

  try {
    setShellStatus(statusElement, 'Creating draft journal entry...', 'status');
    const response = await createJournalEntry(Number(analysisCaseIdInput.value), payload);
    setOutput(response);
    resetJournalForm();
    await loadEntries();
    setShellStatus(statusElement, 'Draft journal entry created successfully.', 'status-success');
  } catch (error) {
    setShellStatus(statusElement, `Journal entry creation failed: ${error.message}`, 'status-error');
    setOutput(error.message);
  }
});

addLineButton.addEventListener('click', () => addLine());
resetButton.addEventListener('click', () => resetJournalForm());

[queueTableBody, historyTableBody].forEach((tableBody) => {
  tableBody.addEventListener('click', async (event) => {
    const button = event.target.closest('.entry-action-button');

    if (!button) {
      return;
    }

    const entryId = Number(button.dataset.entryId);
    const action = button.dataset.action;

    try {
      if (action === 'view') {
        await viewEntry(entryId);
        return;
      }

      if (action === 'approve') {
        await approveEntry(entryId);
        return;
      }

      if (action === 'post') {
        await postEntry(entryId);
        return;
      }

      if (action === 'cancel') {
        await cancelEntry(entryId);
        return;
      }

      if (action === 'reverse') {
        await reverseEntry(entryId);
      }
    } catch (error) {
      setShellStatus(statusElement, error.message, 'status-error');
      setOutput(error.message);
    }
  });
});

bootstrapJournalWorkspace();
