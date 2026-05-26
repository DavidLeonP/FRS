import {
  approveJournalEntryRequest,
  approveMovementRequest,
  cancelJournalEntryRequest,
  cancelMovementRequest,
  checkHealth,
  clearSession,
  closePeriod,
  createAccount,
  createJournalEntry,
  createMovement,
  ensurePeriodForDate,
  getCurrentUser,
  getCurrentAnalysisCaseId,
  getAccountCatalog,
  getAnalysisCases,
  getJournalBook,
  getJournalEntries,
  getJournalEntry,
  getMovements,
  getPeriods,
  getTrialBalance,
  goToAppPage,
  hasBasicCredentials,
  hydrateAuthenticatedUser,
  postJournalEntryRequest,
  postMovementRequest,
  reopenPeriod,
  reverseJournalEntryRequest,
  reverseMovementRequest,
  setBasicCredentials,
  setCurrentAnalysisCaseId,
} from './api-client.js';

const loginForm = document.getElementById('login-form');
const accountForm = document.getElementById('account-form');
const journalForm = document.getElementById('journal-form');

const healthButton = document.getElementById('health-button');
const profileButton = document.getElementById('profile-button');
const casesButton = document.getElementById('cases-button');
const loadPeriodsButton = document.getElementById('load-periods-button');
const ensurePeriodButton = document.getElementById('ensure-period-button');
const loadAccountsButton = document.getElementById('load-accounts-button');
const addLineButton = document.getElementById('add-line-button');
const loadJournalEntriesButton = document.getElementById('load-journal-entries-button');
const loadJournalBookButton = document.getElementById('load-journal-book-button');
const loadTrialBalanceButton = document.getElementById('load-trial-balance-button');
const movementForm = document.getElementById('movement-form');
const loadMovementsButton = document.getElementById('load-movements-button');
const logoutButton = document.getElementById('logout-button');

const authStatus = document.getElementById('auth-status');
const systemOutput = document.getElementById('system-output');
const debugOutput = document.getElementById('debug-output');
const journalTotals = document.getElementById('journal-totals');

const periodsTableBody = document.getElementById('periods-table-body');
const accountsTableBody = document.getElementById('accounts-table-body');
const journalLinesBody = document.getElementById('journal-lines-body');
const journalEntriesTableBody = document.getElementById('journal-entries-table-body');
const journalBookTableBody = document.getElementById('journal-book-table-body');
const trialBalanceTableBody = document.getElementById('trial-balance-table-body');
const movementsTableBody = document.getElementById('movements-table-body');

const documentDateInput = document.getElementById('entry-document-date');
const postingDateInput = document.getElementById('entry-posting-date');
const movementDocumentDateInput = document.getElementById('movement-document-date');
const movementPostingDateInput = document.getElementById('movement-posting-date');
const movementDebitAccountSelect = document.getElementById('movement-debit-account');
const movementCreditAccountSelect = document.getElementById('movement-credit-account');
const analysisCaseIdInput = document.getElementById('analysis-case-id');

let accountCatalog = [];
let analysisCases = [];

const today = new Date().toISOString().slice(0, 10);
const storedAnalysisCaseId = getCurrentAnalysisCaseId();

if (storedAnalysisCaseId) {
  analysisCaseIdInput.value = String(storedAnalysisCaseId);
}

documentDateInput.value = today;
postingDateInput.value = today;
movementDocumentDateInput.value = today;
movementPostingDateInput.value = today;

function setOutput(element, data) {
  element.textContent = typeof data === 'string' ? data : JSON.stringify(data, null, 2);
}

function debug(data) {
  setOutput(debugOutput, data);
}

function currentAnalysisCaseId() {
  const inputValue = Number(analysisCaseIdInput.value || 0);

  if (Number.isFinite(inputValue) && inputValue > 0) {
    return inputValue;
  }

  return getCurrentAnalysisCaseId() || 1;
}

function syncCurrentAnalysisCase(cases) {
  if (!Array.isArray(cases) || cases.length === 0) {
    return;
  }

  const storedCaseId = getCurrentAnalysisCaseId();
  const currentValue = storedCaseId || currentAnalysisCaseId();
  const exists = cases.some((item) => Number(item.id) === Number(currentValue));

  if (!exists) {
    analysisCaseIdInput.value = String(cases[0].id);
    setCurrentAnalysisCaseId(cases[0].id);
    return;
  }

  analysisCaseIdInput.value = String(currentValue);
  setCurrentAnalysisCaseId(currentValue);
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

  if (status === 'closed' || status === 'cancelled') {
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
    element.addEventListener('input', updateJournalTotals);
    element.addEventListener('change', updateJournalTotals);
  });

  row.querySelector('.line-remove-button').addEventListener('click', () => {
    row.remove();
    updateJournalTotals();
  });

  return row;
}

function addJournalLine(line = {}) {
  journalLinesBody.appendChild(createLineRow(line));
  updateJournalTotals();
}

function collectJournalLines() {
  return Array.from(journalLinesBody.querySelectorAll('.journal-line')).map((row) => ({
    normalized_account_code: row.querySelector('.line-account').value,
    debit_amount: formatMoney(row.querySelector('.line-debit').value),
    credit_amount: formatMoney(row.querySelector('.line-credit').value),
    notes: row.querySelector('.line-notes').value.trim(),
  }));
}

function updateJournalTotals() {
  let totalDebit = 0;
  let totalCredit = 0;

  journalLinesBody.querySelectorAll('.journal-line').forEach((row) => {
    totalDebit += Number(row.querySelector('.line-debit').value || 0);
    totalCredit += Number(row.querySelector('.line-credit').value || 0);
  });

  const difference = totalDebit - totalCredit;
  const statusText = Math.abs(difference) < 0.0001 ? 'Balanced' : 'Unbalanced';

  journalTotals.textContent =
    `Debit: ${formatMoney(totalDebit)} | Credit: ${formatMoney(totalCredit)} | Difference: ${formatMoney(difference)} | ${statusText}`;
}

function refreshJournalAccountSelects() {
  journalLinesBody.querySelectorAll('.line-account').forEach((select) => {
    const selectedCode = select.value;
    select.innerHTML = accountOptionsMarkup(selectedCode);
  });

  const currentDebit = movementDebitAccountSelect.value;
  const currentCredit = movementCreditAccountSelect.value;
  movementDebitAccountSelect.innerHTML = accountOptionsMarkup(currentDebit || '110101');
  movementCreditAccountSelect.innerHTML = accountOptionsMarkup(currentCredit || '410101');
}

function renderAccounts(accounts) {
  if (accounts.length === 0) {
    accountsTableBody.innerHTML = '<tr><td colspan="4">No accounts found.</td></tr>';
    return;
  }

  accountsTableBody.innerHTML = accounts
    .map(
      (account) => `
        <tr>
          <td>${escapeHtml(account.code)}</td>
          <td>${escapeHtml(account.name)}</td>
          <td>${escapeHtml(account.account_type)}</td>
          <td>${escapeHtml(account.statement_section)}</td>
        </tr>
      `
    )
    .join('');
}

function renderJournalEntries(entries) {
  if (entries.length === 0) {
    journalEntriesTableBody.innerHTML = '<tr><td colspan="7">No journal entries found.</td></tr>';
    return;
  }

  journalEntriesTableBody.innerHTML = entries
    .map((entry) => {
      const actions = [
        `<button type="button" class="button button-secondary entry-action-button" data-action="view" data-entry-id="${entry.id}">View</button>`,
      ];

      if (entry.status === 'draft') {
        actions.push(
          `<button type="button" class="button entry-action-button" data-action="approve" data-entry-id="${entry.id}">Approve</button>`
        );
      }

      if (entry.status === 'approved') {
        actions.push(
          `<button type="button" class="button entry-action-button" data-action="post" data-entry-id="${entry.id}">Post</button>`
        );
      }

      if (entry.status === 'draft' || entry.status === 'approved') {
        actions.push(
          `<button type="button" class="button button-secondary entry-action-button" data-action="cancel" data-entry-id="${entry.id}">Cancel</button>`
        );
      }

      if (entry.status === 'posted') {
        actions.push(
          `<button type="button" class="button button-secondary entry-action-button" data-action="reverse" data-entry-id="${entry.id}">Reverse</button>`
        );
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

function renderPeriods(periods) {
  if (periods.length === 0) {
    periodsTableBody.innerHTML = '<tr><td colspan="5">No periods found.</td></tr>';
    return;
  }

  periodsTableBody.innerHTML = periods
    .map((period) => {
      const actions = [];

      if (period.status === 'open') {
        actions.push(`<button type="button" class="button period-action-button" data-action="close" data-period-id="${period.id}">Close</button>`);
      }

      if (period.status === 'closed') {
        actions.push(`<button type="button" class="button button-secondary period-action-button" data-action="reopen" data-period-id="${period.id}">Reopen</button>`);
      }

      return `
        <tr>
          <td>${escapeHtml(period.period_label)}</td>
          <td>${escapeHtml(period.start_date)}</td>
          <td>${escapeHtml(period.end_date)}</td>
          <td><span class="${badgeClass(period.status)}">${escapeHtml(period.status)}</span></td>
          <td>${actions.join(' ')}</td>
        </tr>
      `;
    })
    .join('');
}

function renderMovements(movements) {
  if (movements.length === 0) {
    movementsTableBody.innerHTML = '<tr><td colspan="6">No movements found.</td></tr>';
    return;
  }

  movementsTableBody.innerHTML = movements
    .map((movement) => {
      const actions = [];

      if (movement.movement_status === 'draft') {
        actions.push(`<button type="button" class="button movement-action-button" data-action="approve" data-movement-id="${movement.id}">Approve</button>`);
        actions.push(`<button type="button" class="button button-secondary movement-action-button" data-action="cancel" data-movement-id="${movement.id}">Cancel</button>`);
      }

      if (movement.movement_status === 'approved') {
        actions.push(`<button type="button" class="button movement-action-button" data-action="post" data-movement-id="${movement.id}">Post</button>`);
        actions.push(`<button type="button" class="button button-secondary movement-action-button" data-action="cancel" data-movement-id="${movement.id}">Cancel</button>`);
      }

      if (movement.movement_status === 'posted') {
        actions.push(`<button type="button" class="button button-secondary movement-action-button" data-action="reverse" data-movement-id="${movement.id}">Reverse</button>`);
      }

      actions.push(`<button type="button" class="button button-secondary movement-action-button" data-action="view" data-movement-id="${movement.id}">View</button>`);

      return `
        <tr>
          <td>${movement.id}</td>
          <td><span class="${badgeClass(movement.movement_status)}">${escapeHtml(movement.movement_status)}</span></td>
          <td>${escapeHtml(movement.movement_type)}</td>
          <td>${escapeHtml(movement.document_number)}</td>
          <td>${escapeHtml(movement.posting_date)}</td>
          <td>${actions.join(' ')}</td>
        </tr>
      `;
    })
    .join('');
}

function renderJournalBook(entries) {
  if (entries.length === 0) {
    journalBookTableBody.innerHTML = '<tr><td colspan="6">No posted journal entries found.</td></tr>';
    return;
  }

  journalBookTableBody.innerHTML = entries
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

function renderTrialBalance(rows) {
  if (rows.length === 0) {
    trialBalanceTableBody.innerHTML = '<tr><td colspan="6">No posted balances found.</td></tr>';
    return;
  }

  trialBalanceTableBody.innerHTML = rows
    .map(
      (row) => `
        <tr>
          <td>${escapeHtml(row.code)}</td>
          <td>${escapeHtml(row.name)}</td>
          <td>${escapeHtml(row.account_type)}</td>
          <td>${formatMoney(row.total_debit)}</td>
          <td>${formatMoney(row.total_credit)}</td>
          <td>${formatMoney(row.balance)}</td>
        </tr>
      `
    )
    .join('');
}

async function loadAccounts() {
  const payload = await getAccountCatalog();
  accountCatalog = payload.data || [];
  renderAccounts(accountCatalog);
  refreshJournalAccountSelects();
  debug(payload);
}

async function loadJournalEntries() {
  const payload = await getJournalEntries(currentAnalysisCaseId());
  renderJournalEntries(payload.data || []);
  debug(payload);
}

async function loadPeriods() {
  const payload = await getPeriods(currentAnalysisCaseId());
  renderPeriods(payload.data || []);
  debug(payload);
}

async function ensurePeriod() {
  const payload = await ensurePeriodForDate(currentAnalysisCaseId(), {
    date: document.getElementById('entry-posting-date').value,
  });
  debug(payload);
  await loadPeriods();
}

async function loadJournalBook() {
  const payload = await getJournalBook(currentAnalysisCaseId());
  renderJournalBook(payload.data || []);
  debug(payload);
}

async function loadTrialBalance() {
  const payload = await getTrialBalance(currentAnalysisCaseId());
  renderTrialBalance(payload.data || []);
  debug(payload);
}

async function loadMovements() {
  const payload = await getMovements(currentAnalysisCaseId());
  renderMovements(payload.data || []);
  debug(payload);
}

async function loadCases() {
  const payload = await getAnalysisCases();
  analysisCases = payload.data || [];
  syncCurrentAnalysisCase(analysisCases);
  setOutput(systemOutput, payload);
  debug(payload);
}

async function loadProfile() {
  const payload = await hydrateAuthenticatedUser();
  authStatus.textContent = `Authenticated as ${payload.data.user.full_name} (${payload.data.user.username}).`;
  setOutput(systemOutput, payload);
}

async function viewJournalEntry(entryId) {
  const payload = await getJournalEntry(entryId);
  debug(payload);
}

async function approveJournalEntry(entryId) {
  const payload = await approveJournalEntryRequest(entryId);
  debug(payload);
  await loadJournalEntries();
}

async function postJournalEntry(entryId) {
  const payload = await postJournalEntryRequest(entryId);
  debug(payload);
  await Promise.all([loadJournalEntries(), loadJournalBook(), loadTrialBalance()]);
}

async function cancelJournalEntry(entryId) {
  const reason = window.prompt('Cancellation reason:', 'Cancelled before posting') || '';
  const payload = await cancelJournalEntryRequest(entryId, { reason });
  debug(payload);
  await loadJournalEntries();
}

async function reverseJournalEntry(entryId) {
  const reversalDate = window.prompt('Reversal posting date (YYYY-MM-DD):', today) || '';
  const reason = window.prompt('Reversal reason:', 'Reversal of posted entry') || '';
  const payload = await reverseJournalEntryRequest(entryId, { reversal_date: reversalDate, reason });
  debug(payload);
  await Promise.all([loadJournalEntries(), loadJournalBook(), loadTrialBalance()]);
}

async function approveMovement(movementId) {
  const payload = await approveMovementRequest(movementId);
  debug(payload);
  await loadMovements();
}

async function postMovement(movementId) {
  const payload = await postMovementRequest(movementId);
  debug(payload);
  await loadMovements();
}

async function cancelMovement(movementId) {
  const reason = window.prompt('Cancellation reason:', 'Cancelled before posting') || '';
  const payload = await cancelMovementRequest(movementId, { reason });
  debug(payload);
  await loadMovements();
}

async function reverseMovement(movementId) {
  const reversalDate = window.prompt('Reversal posting date (YYYY-MM-DD):', today) || '';
  const reason = window.prompt('Reversal reason:', 'Reversal of posted movement') || '';
  const payload = await reverseMovementRequest(movementId, { reversal_date: reversalDate, reason });
  debug(payload);
  await loadMovements();
}

loginForm.addEventListener('submit', async (event) => {
  event.preventDefault();

  const username = document.getElementById('username').value;
  const password = document.getElementById('password').value;

  setBasicCredentials(username, password);

  try {
    await loadProfile();
    await Promise.all([loadAccounts(), loadJournalEntries(), loadJournalBook(), loadTrialBalance(), loadPeriods(), loadMovements()]);
  } catch (error) {
    clearSession();
    authStatus.textContent = `Authentication failed: ${error.message}`;
    debug(error.message);
  }
});

healthButton.addEventListener('click', async () => {
  try {
    const payload = await checkHealth();
    setOutput(systemOutput, payload);
  } catch (error) {
    setOutput(systemOutput, error.message);
  }
});

profileButton.addEventListener('click', async () => {
  try {
    await loadProfile();
  } catch (error) {
    setOutput(systemOutput, error.message);
  }
});

casesButton.addEventListener('click', async () => {
  try {
    await loadCases();
  } catch (error) {
    setOutput(systemOutput, error.message);
  }
});

loadAccountsButton.addEventListener('click', async () => {
  try {
    await loadAccounts();
  } catch (error) {
    debug(error.message);
  }
});

loadPeriodsButton.addEventListener('click', async () => {
  try {
    await loadPeriods();
  } catch (error) {
    debug(error.message);
  }
});

ensurePeriodButton.addEventListener('click', async () => {
  try {
    await ensurePeriod();
  } catch (error) {
    debug(error.message);
  }
});

accountForm.addEventListener('submit', async (event) => {
  event.preventDefault();

  const payload = {
    code: document.getElementById('account-code').value.trim(),
    name: document.getElementById('account-name').value.trim(),
    account_type: document.getElementById('account-type').value,
    statement_section: document.getElementById('account-statement-section').value,
    allows_posting: true,
  };

  try {
    const response = await createAccount(payload);
    debug(response);
    await loadAccounts();
    accountForm.reset();
  } catch (error) {
    debug(error.message);
  }
});

addLineButton.addEventListener('click', () => addJournalLine());

journalForm.addEventListener('submit', async (event) => {
  event.preventDefault();

  const lines = collectJournalLines();

  if (lines.length < 2) {
    debug('A journal entry requires at least two lines.');
    return;
  }

  const payload = {
    reference: document.getElementById('entry-reference').value.trim(),
    document_number: document.getElementById('entry-document-number').value.trim(),
    description: document.getElementById('entry-description').value.trim(),
    document_date: document.getElementById('entry-document-date').value,
    posting_date: document.getElementById('entry-posting-date').value,
    currency: 'USD',
    lines,
  };

  try {
    const response = await createJournalEntry(currentAnalysisCaseId(), payload);
    debug(response);
    await loadJournalEntries();
  } catch (error) {
    debug(error.message);
  }
});

loadJournalEntriesButton.addEventListener('click', async () => {
  try {
    await loadJournalEntries();
  } catch (error) {
    debug(error.message);
  }
});

loadJournalBookButton.addEventListener('click', async () => {
  try {
    await loadJournalBook();
  } catch (error) {
    debug(error.message);
  }
});

loadTrialBalanceButton.addEventListener('click', async () => {
  try {
    await loadTrialBalance();
  } catch (error) {
    debug(error.message);
  }
});

movementForm.addEventListener('submit', async (event) => {
  event.preventDefault();

  const amount = Number(document.getElementById('movement-amount').value || 0);
  const payload = {
    movement_type: document.getElementById('movement-type').value,
    document_number: document.getElementById('movement-document-number').value.trim(),
    counterparty_name: document.getElementById('movement-counterparty-name').value.trim(),
    document_date: document.getElementById('movement-document-date').value,
    posting_date: document.getElementById('movement-posting-date').value,
    currency: 'USD',
    lines: [
      {
        normalized_account_code: movementDebitAccountSelect.value,
        debit_amount: formatMoney(amount),
        credit_amount: '0.00',
        notes: '',
      },
      {
        normalized_account_code: movementCreditAccountSelect.value,
        debit_amount: '0.00',
        credit_amount: formatMoney(amount),
        notes: '',
      },
    ],
  };

  try {
    const response = await createMovement(currentAnalysisCaseId(), payload);
    debug(response);
    await loadMovements();
  } catch (error) {
    debug(error.message);
  }
});

loadMovementsButton.addEventListener('click', async () => {
  try {
    await loadMovements();
  } catch (error) {
    debug(error.message);
  }
});

journalEntriesTableBody.addEventListener('click', async (event) => {
  const button = event.target.closest('.entry-action-button');

  if (!button) {
    return;
  }

  const entryId = Number(button.dataset.entryId);
  const action = button.dataset.action;

  try {
    if (action === 'view') {
      await viewJournalEntry(entryId);
      return;
    }

    if (action === 'approve') {
      await approveJournalEntry(entryId);
      return;
    }

    if (action === 'post') {
      await postJournalEntry(entryId);
      return;
    }

    if (action === 'cancel') {
      await cancelJournalEntry(entryId);
      return;
    }

    if (action === 'reverse') {
      await reverseJournalEntry(entryId);
    }
  } catch (error) {
    debug(error.message);
  }
});

periodsTableBody.addEventListener('click', async (event) => {
  const button = event.target.closest('.period-action-button');

  if (!button) {
    return;
  }

  const periodId = Number(button.dataset.periodId);
  const action = button.dataset.action;

  try {
    if (action === 'close') {
      await closePeriod(periodId);
    }

    if (action === 'reopen') {
      await reopenPeriod(periodId);
    }

    await loadPeriods();
  } catch (error) {
    debug(error.message);
  }
});

movementsTableBody.addEventListener('click', async (event) => {
  const button = event.target.closest('.movement-action-button');

  if (!button) {
    return;
  }

  const movementId = Number(button.dataset.movementId);
  const action = button.dataset.action;

  try {
    if (action === 'view') {
      const payload = await getMovements(currentAnalysisCaseId());
      const movement = (payload.data || []).find((item) => Number(item.id) === movementId);
      debug(movement || 'Movement not found.');
      return;
    }

    if (action === 'approve') {
      await approveMovement(movementId);
      return;
    }

    if (action === 'post') {
      await postMovement(movementId);
      return;
    }

    if (action === 'cancel') {
      await cancelMovement(movementId);
      return;
    }

    if (action === 'reverse') {
      await reverseMovement(movementId);
    }
  } catch (error) {
    debug(error.message);
  }
});

logoutButton.addEventListener('click', () => {
  clearSession();
  authStatus.textContent = 'Logged out locally. Browser session cleared.';
  setOutput(systemOutput, '');
  setOutput(debugOutput, '');
  goToAppPage('login.html');
});

addJournalLine({ normalized_account_code: '110101', debit_amount: '0.00', credit_amount: '0.00' });
addJournalLine({ normalized_account_code: '310101', debit_amount: '0.00', credit_amount: '0.00' });
updateJournalTotals();

analysisCaseIdInput.addEventListener('input', () => {
  const value = Number(analysisCaseIdInput.value || 0);

  if (Number.isFinite(value) && value > 0) {
    setCurrentAnalysisCaseId(value);
  }
});

(async () => {
  if (!hasBasicCredentials()) {
    goToAppPage('login.html');
    return;
  }

  const cachedUser = getCurrentUser();

  if (cachedUser) {
    authStatus.textContent = `Authenticated as ${cachedUser.full_name} (${cachedUser.username}).`;
  }

  try {
    await loadProfile();
    await loadCases();
    await Promise.all([loadAccounts(), loadJournalEntries(), loadJournalBook(), loadTrialBalance(), loadPeriods(), loadMovements()]);
  } catch (error) {
    clearSession();
    authStatus.textContent = 'Not authenticated.';
    goToAppPage('login.html');
  }
})();
