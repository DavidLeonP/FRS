const TOKEN_STORAGE_KEY = 'basicAuthToken';
const USER_STORAGE_KEY = 'sessionUser';
const CURRENT_CASE_STORAGE_KEY = 'currentAnalysisCaseId';
const CURRENT_SCENARIO_STORAGE_KEY = 'currentScenarioId';

let authToken = sessionStorage.getItem(TOKEN_STORAGE_KEY) || '';

function configuredApiBaseUrl() {
  const meta = document.querySelector('meta[name="app-api-base-url"]');
  const configuredValue = meta?.getAttribute('content')?.trim() || '../api/';
  const url = new URL(configuredValue, window.location.href);

  return url.toString().replace(/\/?$/, '/');
}

function buildEndpointUrl(relativePath, query = {}) {
  const url = new URL(relativePath.replace(/^\/+/, ''), configuredApiBaseUrl());

  Object.entries(query).forEach(([key, value]) => {
    if (value !== undefined && value !== null && value !== '') {
      url.searchParams.set(key, String(value));
    }
  });

  return url.toString();
}

function resolveLegacyRoute(path, method) {
  const normalizedPath = path.split('?')[0];
  const queryString = path.includes('?') ? path.split('?')[1] : '';
  const directQuery = Object.fromEntries(new URLSearchParams(queryString).entries());

  if (/^https?:\/\//i.test(path)) {
    return path;
  }

  if (normalizedPath.endsWith('.php')) {
    const relativePath = normalizedPath.startsWith('/api/')
      ? normalizedPath.slice('/api/'.length)
      : normalizedPath.replace(/^\/+/, '');

    return buildEndpointUrl(relativePath, directQuery);
  }

  if (normalizedPath === '/api/v1/health') {
    return buildEndpointUrl('system/health.php');
  }

  if (normalizedPath === '/api/v1/auth/me') {
    return buildEndpointUrl('auth/me.php');
  }

  if (normalizedPath === '/api/v1/analysis-cases') {
    return buildEndpointUrl('analysis-cases/get_all.php');
  }

  if (normalizedPath === '/api/v1/account-catalog') {
    return buildEndpointUrl(`account-catalog/${method === 'POST' ? 'upsert' : 'get_all'}.php`);
  }

  let match = normalizedPath.match(/^\/api\/v1\/analysis-cases\/(\d+)\/periods$/);
  if (match) {
    return buildEndpointUrl('periods/get_all.php', { analysis_case_id: match[1] });
  }

  match = normalizedPath.match(/^\/api\/v1\/analysis-cases\/(\d+)\/periods\/ensure$/);
  if (match) {
    return buildEndpointUrl('periods/ensure.php', { analysis_case_id: match[1] });
  }

  match = normalizedPath.match(/^\/api\/v1\/periods\/(\d+)\/close$/);
  if (match) {
    return buildEndpointUrl('periods/close.php', { period_id: match[1] });
  }

  match = normalizedPath.match(/^\/api\/v1\/periods\/(\d+)\/reopen$/);
  if (match) {
    return buildEndpointUrl('periods/reopen.php', { period_id: match[1] });
  }

  match = normalizedPath.match(/^\/api\/v1\/analysis-cases\/(\d+)\/journal-entries$/);
  if (match) {
    return buildEndpointUrl(`journal-entries/${method === 'POST' ? 'upsert' : 'get_all'}.php`, {
      analysis_case_id: match[1],
    });
  }

  match = normalizedPath.match(/^\/api\/v1\/journal-entries\/(\d+)$/);
  if (match) {
    return buildEndpointUrl('journal-entries/get_by_id.php', { entry_id: match[1] });
  }

  match = normalizedPath.match(/^\/api\/v1\/journal-entries\/(\d+)\/approve$/);
  if (match) {
    return buildEndpointUrl('journal-entries/approve.php', { entry_id: match[1] });
  }

  match = normalizedPath.match(/^\/api\/v1\/journal-entries\/(\d+)\/post$/);
  if (match) {
    return buildEndpointUrl('journal-entries/post.php', { entry_id: match[1] });
  }

  match = normalizedPath.match(/^\/api\/v1\/journal-entries\/(\d+)\/cancel$/);
  if (match) {
    return buildEndpointUrl('journal-entries/cancel.php', { entry_id: match[1] });
  }

  match = normalizedPath.match(/^\/api\/v1\/journal-entries\/(\d+)\/reverse$/);
  if (match) {
    return buildEndpointUrl('journal-entries/reverse.php', { entry_id: match[1] });
  }

  match = normalizedPath.match(/^\/api\/v1\/analysis-cases\/(\d+)\/journal-book$/);
  if (match) {
    return buildEndpointUrl('journal-entries/journal_book.php', { analysis_case_id: match[1] });
  }

  match = normalizedPath.match(/^\/api\/v1\/analysis-cases\/(\d+)\/trial-balance$/);
  if (match) {
    return buildEndpointUrl('journal-entries/trial_balance.php', { analysis_case_id: match[1] });
  }

  match = normalizedPath.match(/^\/api\/v1\/analysis-cases\/(\d+)\/movements$/);
  if (match) {
    return buildEndpointUrl(`movements/${method === 'POST' ? 'upsert' : 'get_all'}.php`, {
      analysis_case_id: match[1],
    });
  }

  match = normalizedPath.match(/^\/api\/v1\/movements\/(\d+)\/approve$/);
  if (match) {
    return buildEndpointUrl('movements/approve.php', { movement_id: match[1] });
  }

  match = normalizedPath.match(/^\/api\/v1\/movements\/(\d+)\/post$/);
  if (match) {
    return buildEndpointUrl('movements/post.php', { movement_id: match[1] });
  }

  match = normalizedPath.match(/^\/api\/v1\/movements\/(\d+)\/cancel$/);
  if (match) {
    return buildEndpointUrl('movements/cancel.php', { movement_id: match[1] });
  }

  match = normalizedPath.match(/^\/api\/v1\/movements\/(\d+)\/reverse$/);
  if (match) {
    return buildEndpointUrl('movements/reverse.php', { movement_id: match[1] });
  }

  throw new Error(`Unsupported API route: ${path}`);
}

function parseResponsePayload(text) {
  if (!text) {
    return {};
  }

  try {
    return JSON.parse(text);
  } catch (error) {
    return { raw: text };
  }
}

function normalizePayload(payload, response) {
  const hasExplicitStatus = typeof payload?.status === 'string';
  const hasExplicitSuccess = typeof payload?.success === 'boolean';
  const success = hasExplicitSuccess
    ? payload.success
    : hasExplicitStatus
      ? payload.status === 'OK'
      : response.ok;
  const message =
    payload?.mensaje ||
    payload?.message ||
    payload?.error?.message ||
    (success ? 'Request completed successfully.' : `Request failed with status ${response.status}`);

  return {
    success,
    status: success ? 'OK' : 'ERROR',
    mensaje: message,
    data: payload?.data ?? payload?.payload ?? null,
    error: payload?.error || null,
    raw: payload,
  };
}

export function setBasicCredentials(username, password) {
  authToken = btoa(`${username}:${password}`);
  sessionStorage.setItem(TOKEN_STORAGE_KEY, authToken);
}

export function clearBasicCredentials() {
  authToken = '';
  sessionStorage.removeItem(TOKEN_STORAGE_KEY);
}

export function hasBasicCredentials() {
  return authToken !== '';
}

export function setCurrentUser(user) {
  sessionStorage.setItem(USER_STORAGE_KEY, JSON.stringify(user || null));
}

export function getCurrentUser() {
  const raw = sessionStorage.getItem(USER_STORAGE_KEY);

  if (!raw) {
    return null;
  }

  try {
    return JSON.parse(raw);
  } catch (error) {
    return null;
  }
}

export function clearCurrentUser() {
  sessionStorage.removeItem(USER_STORAGE_KEY);
}

export function setCurrentAnalysisCaseId(analysisCaseId) {
  if (!analysisCaseId) {
    sessionStorage.removeItem(CURRENT_CASE_STORAGE_KEY);
    return;
  }

  sessionStorage.setItem(CURRENT_CASE_STORAGE_KEY, String(analysisCaseId));
}

export function getCurrentAnalysisCaseId() {
  const raw = sessionStorage.getItem(CURRENT_CASE_STORAGE_KEY);

  if (!raw) {
    return null;
  }

  const value = Number(raw);

  return Number.isFinite(value) && value > 0 ? value : null;
}

export function clearCurrentAnalysisCaseId() {
  sessionStorage.removeItem(CURRENT_CASE_STORAGE_KEY);
}

export function setCurrentScenarioId(scenarioId) {
  if (!scenarioId) {
    sessionStorage.removeItem(CURRENT_SCENARIO_STORAGE_KEY);
    return;
  }

  sessionStorage.setItem(CURRENT_SCENARIO_STORAGE_KEY, String(scenarioId));
}

export function getCurrentScenarioId() {
  const raw = sessionStorage.getItem(CURRENT_SCENARIO_STORAGE_KEY);

  if (!raw) {
    return null;
  }

  const value = Number(raw);

  return Number.isFinite(value) && value > 0 ? value : null;
}

export function clearCurrentScenarioId() {
  sessionStorage.removeItem(CURRENT_SCENARIO_STORAGE_KEY);
}

export function clearSession() {
  clearBasicCredentials();
  clearCurrentUser();
  clearCurrentAnalysisCaseId();
  clearCurrentScenarioId();
}

export function appPageUrl(pageName) {
  return new URL(pageName, window.location.href).toString();
}

export function goToAppPage(pageName) {
  window.location.assign(appPageUrl(pageName));
}

export async function apiRequest(path, options = {}) {
  const method = String(options.method || (options.body ? 'POST' : 'GET')).toUpperCase();
  const headers = {
    Accept: 'application/json',
    ...(options.body ? { 'Content-Type': 'application/json' } : {}),
    ...(authToken ? { Authorization: `Basic ${authToken}` } : {}),
    ...(options.headers || {}),
  };
  const url = resolveLegacyRoute(path, method);

  const response = await fetch(url, {
    ...options,
    method,
    headers,
    body: options.body ? JSON.stringify(options.body) : undefined,
  });

  const text = await response.text();
  const payload = parseResponsePayload(text);
  const normalized = normalizePayload(payload, response);

  if (!response.ok || !normalized.success) {
    const error = new Error(normalized.mensaje);
    error.response = normalized;
    throw error;
  }

  return normalized;
}

export function checkHealth() {
  return apiRequest('/api/system/health.php');
}

export function getAuthenticatedProfile() {
  return apiRequest('/api/auth/me.php');
}

export async function hydrateAuthenticatedUser() {
  const payload = await getAuthenticatedProfile();
  setCurrentUser(payload?.data?.user || null);
  return payload;
}

export function getAnalysisCases() {
  return apiRequest('/api/analysis-cases/get_all.php');
}

export function getAnalysisCase(analysisCaseId) {
  return apiRequest(`/api/analysis-cases/get_by_id.php?analysis_case_id=${analysisCaseId}`);
}

export function upsertAnalysisCase(payload) {
  return apiRequest('/api/analysis-cases/upsert.php', {
    method: 'POST',
    body: payload,
  });
}

export function getScenarios(analysisCaseId) {
  return apiRequest(`/api/scenarios/get_by_case.php?analysis_case_id=${analysisCaseId}`);
}

export function getScenario(scenarioId) {
  return apiRequest(`/api/scenarios/get_by_id.php?scenario_id=${scenarioId}`);
}

export function createScenario(analysisCaseId, payload) {
  return apiRequest(`/api/scenarios/upsert.php?analysis_case_id=${analysisCaseId}`, {
    method: 'POST',
    body: payload,
  });
}

export function ensureBaselineScenario(analysisCaseId) {
  return apiRequest(`/api/scenarios/ensure_baseline.php?analysis_case_id=${analysisCaseId}`, {
    method: 'POST',
  });
}

export function getAccountCatalog() {
  return apiRequest('/api/account-catalog/get_all.php');
}

export function createAccount(payload) {
  return apiRequest('/api/account-catalog/upsert.php', {
    method: 'POST',
    body: payload,
  });
}

export function getPeriods(analysisCaseId) {
  return apiRequest(`/api/periods/get_all.php?analysis_case_id=${analysisCaseId}`);
}

export function getFinancialData(analysisCaseId) {
  return apiRequest(`/api/financial-data/get_by_case.php?analysis_case_id=${analysisCaseId}`);
}

export function upsertFinancialData(analysisCaseId, payload) {
  return apiRequest(`/api/financial-data/upsert.php?analysis_case_id=${analysisCaseId}`, {
    method: 'POST',
    body: payload,
  });
}

export function getAssumptions(analysisCaseId) {
  return apiRequest(`/api/assumptions/get_by_case.php?analysis_case_id=${analysisCaseId}`);
}

export function upsertAssumptions(analysisCaseId, payload) {
  return apiRequest(`/api/assumptions/upsert.php?analysis_case_id=${analysisCaseId}`, {
    method: 'POST',
    body: payload,
  });
}

export function getScenarioAssumptions(scenarioId) {
  return apiRequest(`/api/scenarios/assumptions_get.php?scenario_id=${scenarioId}`);
}

export function upsertScenarioAssumptions(scenarioId, payload) {
  return apiRequest(`/api/scenarios/assumptions_upsert.php?scenario_id=${scenarioId}`, {
    method: 'POST',
    body: payload,
  });
}

export function getReportDraft(analysisCaseId) {
  return apiRequest(`/api/report-drafts/get_by_case.php?analysis_case_id=${analysisCaseId}`);
}

export function upsertReportDraft(analysisCaseId, payload) {
  return apiRequest(`/api/report-drafts/upsert.php?analysis_case_id=${analysisCaseId}`, {
    method: 'POST',
    body: payload,
  });
}

export function getReportPreview(analysisCaseId, scenarioId) {
  const suffix = scenarioId ? `&scenario_id=${scenarioId}` : '';
  return apiRequest(`/api/reports/preview.php?analysis_case_id=${analysisCaseId}${suffix}`);
}

export function generateReport(analysisCaseId, scenarioId) {
  const suffix = scenarioId ? `&scenario_id=${scenarioId}` : '';
  return apiRequest(`/api/reports/generate.php?analysis_case_id=${analysisCaseId}${suffix}`, {
    method: 'POST',
  });
}

export function getReportVersions(analysisCaseId) {
  return apiRequest(`/api/reports/get_by_case.php?analysis_case_id=${analysisCaseId}`);
}

export function getRecentReports(limit = 20) {
  return apiRequest(`/api/reports/get_recent.php?limit=${limit}`);
}

export function getReconciliationSummary(analysisCaseId) {
  return apiRequest(`/api/reconciliation/summary.php?analysis_case_id=${analysisCaseId}`);
}

export function getStatementsByPeriod(periodId) {
  return apiRequest(`/api/statements/get_by_period.php?period_id=${periodId}`);
}

export function createStatement(periodId, payload) {
  return apiRequest(`/api/statements/import.php?period_id=${periodId}`, {
    method: 'POST',
    body: payload,
  });
}

export function getStatement(statementId) {
  return apiRequest(`/api/statements/get_by_id.php?statement_id=${statementId}`);
}

export function mapStatement(statementId, payload) {
  return apiRequest(`/api/statements/map.php?statement_id=${statementId}`, {
    method: 'POST',
    body: payload,
  });
}

export function getAnalyticsSummary(analysisCaseId, scenarioId) {
  const suffix = scenarioId ? `&scenario_id=${scenarioId}` : '';
  return apiRequest(`/api/analytics/summary.php?analysis_case_id=${analysisCaseId}${suffix}`);
}

export function getAnalyticsFindings(analysisCaseId, scenarioId) {
  const suffix = scenarioId ? `&scenario_id=${scenarioId}` : '';
  return apiRequest(`/api/analytics/findings.php?analysis_case_id=${analysisCaseId}${suffix}`);
}

export function getScenarioComparison(analysisCaseId) {
  return apiRequest(`/api/analytics/scenario_comparison.php?analysis_case_id=${analysisCaseId}`);
}

export function ensurePeriodForDate(analysisCaseId, payload) {
  return apiRequest(`/api/periods/ensure.php?analysis_case_id=${analysisCaseId}`, {
    method: 'POST',
    body: payload,
  });
}

export function closePeriod(periodId) {
  return apiRequest(`/api/periods/close.php?period_id=${periodId}`, { method: 'POST' });
}

export function reopenPeriod(periodId) {
  return apiRequest(`/api/periods/reopen.php?period_id=${periodId}`, { method: 'POST' });
}

export function getJournalEntries(analysisCaseId) {
  return apiRequest(`/api/journal-entries/get_all.php?analysis_case_id=${analysisCaseId}`);
}

export function getJournalEntry(entryId) {
  return apiRequest(`/api/journal-entries/get_by_id.php?entry_id=${entryId}`);
}

export function createJournalEntry(analysisCaseId, payload) {
  return apiRequest(`/api/journal-entries/upsert.php?analysis_case_id=${analysisCaseId}`, {
    method: 'POST',
    body: payload,
  });
}

export function approveJournalEntryRequest(entryId) {
  return apiRequest(`/api/journal-entries/approve.php?entry_id=${entryId}`, { method: 'POST' });
}

export function postJournalEntryRequest(entryId) {
  return apiRequest(`/api/journal-entries/post.php?entry_id=${entryId}`, { method: 'POST' });
}

export function cancelJournalEntryRequest(entryId, payload) {
  return apiRequest(`/api/journal-entries/cancel.php?entry_id=${entryId}`, {
    method: 'POST',
    body: payload,
  });
}

export function reverseJournalEntryRequest(entryId, payload) {
  return apiRequest(`/api/journal-entries/reverse.php?entry_id=${entryId}`, {
    method: 'POST',
    body: payload,
  });
}

export function getJournalBook(analysisCaseId) {
  return apiRequest(`/api/journal-entries/journal_book.php?analysis_case_id=${analysisCaseId}`);
}

export function getTrialBalance(analysisCaseId) {
  return apiRequest(`/api/journal-entries/trial_balance.php?analysis_case_id=${analysisCaseId}`);
}

export function getMovements(analysisCaseId) {
  return apiRequest(`/api/movements/get_all.php?analysis_case_id=${analysisCaseId}`);
}

export function createMovement(analysisCaseId, payload) {
  return apiRequest(`/api/movements/upsert.php?analysis_case_id=${analysisCaseId}`, {
    method: 'POST',
    body: payload,
  });
}

export function approveMovementRequest(movementId) {
  return apiRequest(`/api/movements/approve.php?movement_id=${movementId}`, { method: 'POST' });
}

export function postMovementRequest(movementId) {
  return apiRequest(`/api/movements/post.php?movement_id=${movementId}`, { method: 'POST' });
}

export function cancelMovementRequest(movementId, payload) {
  return apiRequest(`/api/movements/cancel.php?movement_id=${movementId}`, {
    method: 'POST',
    body: payload,
  });
}

export function reverseMovementRequest(movementId, payload) {
  return apiRequest(`/api/movements/reverse.php?movement_id=${movementId}`, {
    method: 'POST',
    body: payload,
  });
}
