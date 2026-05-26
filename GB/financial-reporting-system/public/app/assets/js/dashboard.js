import {
  checkHealth,
  clearSession,
  getAccountCatalog,
  getAnalysisCases,
  getCurrentUser,
  goToAppPage,
  hasBasicCredentials,
  hydrateAuthenticatedUser,
} from './api-client.js';

const logoutButton = document.getElementById('logout-button');
const dashboardStatus = document.getElementById('dashboard-status');
const welcomeUser = document.getElementById('welcome-user');
const healthValue = document.getElementById('health-value');
const healthCaption = document.getElementById('health-caption');
const casesValue = document.getElementById('cases-value');
const casesCaption = document.getElementById('cases-caption');
const accountsValue = document.getElementById('accounts-value');
const accountsCaption = document.getElementById('accounts-caption');
const environmentValue = document.getElementById('environment-value');
const environmentCaption = document.getElementById('environment-caption');

function setDashboardStatus(message, statusClass = '') {
  dashboardStatus.textContent = message;
  dashboardStatus.className = `status ${statusClass}`.trim();
}

async function requireSession() {
  if (!hasBasicCredentials()) {
    clearSession();
    goToAppPage('login.html');
    return null;
  }

  try {
    const payload = await hydrateAuthenticatedUser();
    return payload.data.user;
  } catch (error) {
    clearSession();
    goToAppPage('login.html');
    return null;
  }
}

async function loadDashboard() {
  const user = await requireSession();

  if (!user) {
    return;
  }

  welcomeUser.textContent = user.full_name || user.username;

  setDashboardStatus('Loading dashboard...', 'status');

  try {
    const [healthPayload, casesPayload, accountsPayload] = await Promise.all([
      checkHealth(),
      getAnalysisCases(),
      getAccountCatalog(),
    ]);

    const cachedUser = getCurrentUser();
    welcomeUser.textContent = cachedUser?.full_name || user.full_name || user.username;

    healthValue.textContent = healthPayload.data?.status || 'unknown';
    healthCaption.textContent = `Last check at ${healthPayload.data?.timestamp || 'n/a'}`;

    environmentValue.textContent = healthPayload.data?.environment || 'unknown';
    environmentCaption.textContent = healthPayload.data?.application || 'Financial Reporting System';

    casesValue.textContent = String((casesPayload.data || []).length);
    casesCaption.textContent = 'Analysis cases available to start the accounting flow.';

    accountsValue.textContent = String((accountsPayload.data || []).length);
    accountsCaption.textContent = 'Accounts ready for journal entries and movements.';

    setDashboardStatus('Dashboard loaded successfully.', 'status-success');
  } catch (error) {
    setDashboardStatus(`Dashboard load failed: ${error.message}`, 'status-error');
  }
}

logoutButton.addEventListener('click', () => {
  clearSession();
  goToAppPage('login.html');
});

loadDashboard();
