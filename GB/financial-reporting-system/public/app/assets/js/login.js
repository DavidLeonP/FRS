import {
  clearSession,
  getCurrentUser,
  goToAppPage,
  hasBasicCredentials,
  hydrateAuthenticatedUser,
  setBasicCredentials,
} from './api-client.js';

const loginForm = document.getElementById('login-form');
const authStatus = document.getElementById('auth-status');

function setStatus(message, statusClass = '') {
  authStatus.textContent = message;
  authStatus.className = `status ${statusClass}`.trim();
}

async function redirectIfSessionIsAlreadyValid() {
  if (!hasBasicCredentials()) {
    const cachedUser = getCurrentUser();

    if (cachedUser) {
      clearSession();
    }

    return;
  }

  try {
    await hydrateAuthenticatedUser();
    goToAppPage('dashboard.html');
  } catch (error) {
    clearSession();
  }
}

loginForm.addEventListener('submit', async (event) => {
  event.preventDefault();

  const username = document.getElementById('username').value.trim();
  const password = document.getElementById('password').value;

  setStatus('Validating credentials...');

  try {
    setBasicCredentials(username, password);
    const payload = await hydrateAuthenticatedUser();
    setStatus(`Welcome ${payload.data.user.full_name}. Redirecting...`, 'status-success');
    window.setTimeout(() => goToAppPage('dashboard.html'), 250);
  } catch (error) {
    clearSession();
    setStatus(`Authentication failed: ${error.message}`, 'status-error');
  }
});

redirectIfSessionIsAlreadyValid();
