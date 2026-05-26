import {
  clearSession,
  getCurrentUser,
  goToAppPage,
  hasBasicCredentials,
  hydrateAuthenticatedUser,
} from './api-client.js';

export function setShellStatus(element, message, statusClass = '') {
  if (!element) {
    return;
  }

  element.textContent = message;
  element.className = `status ${statusClass}`.trim();
}

export async function ensureAuthenticatedPage({ userSelectors = [] } = {}) {
  if (!hasBasicCredentials()) {
    clearSession();
    goToAppPage('login.html');
    return null;
  }

  try {
    const payload = await hydrateAuthenticatedUser();
    const user = payload?.data?.user || getCurrentUser();

    if (user) {
      userSelectors.forEach((selector) => {
        document.querySelectorAll(selector).forEach((element) => {
          element.textContent = user.full_name || user.username || 'Authenticated user';
        });
      });
    }

    return user;
  } catch (error) {
    clearSession();
    goToAppPage('login.html');
    return null;
  }
}

export function bindLogout(buttonSelector = '#logout-button') {
  const button = document.querySelector(buttonSelector);

  if (!button) {
    return;
  }

  button.addEventListener('click', () => {
    clearSession();
    goToAppPage('login.html');
  });
}

export function loadDraft(key, fallback = {}) {
  const raw = localStorage.getItem(key);

  if (!raw) {
    return fallback;
  }

  try {
    return JSON.parse(raw);
  } catch (error) {
    return fallback;
  }
}

export function saveDraft(key, data) {
  localStorage.setItem(key, JSON.stringify(data));
}

export function clearDraft(key) {
  localStorage.removeItem(key);
}

export function collectFormValues(form) {
  const values = {};

  form.querySelectorAll('input, select, textarea').forEach((field) => {
    if (!field.id || field.type === 'file') {
      return;
    }

    if (field.type === 'checkbox') {
      values[field.id] = field.checked;
      return;
    }

    if (field.type === 'radio') {
      if (field.checked) {
        values[field.name || field.id] = field.value;
      }
      return;
    }

    values[field.id] = field.value;
  });

  return values;
}

export function applyFormValues(form, values) {
  form.querySelectorAll('input, select, textarea').forEach((field) => {
    if (!field.id || field.type === 'file') {
      return;
    }

    const value = values[field.id];

    if (value === undefined) {
      return;
    }

    if (field.type === 'checkbox') {
      field.checked = Boolean(value);
      return;
    }

    field.value = value;
  });
}

export function wireDraftForm({
  formSelector,
  statusSelector,
  storageKey,
  saveMessage = 'Draft saved locally.',
  clearMessage = 'Draft cleared.',
  userSelectors = ['[data-current-user]'],
  clearButtonSelector = '[data-clear-draft]',
}) {
  const form = document.querySelector(formSelector);
  const status = document.querySelector(statusSelector);
  const clearButton = document.querySelector(clearButtonSelector);

  if (!form) {
    return;
  }

  const savedValues = loadDraft(storageKey, {});
  applyFormValues(form, savedValues);

  const persist = () => {
    saveDraft(storageKey, collectFormValues(form));
    setShellStatus(status, saveMessage, 'status-success');
  };

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    persist();
  });

  form.addEventListener('input', () => {
    window.clearTimeout(form.__draftTimer);
    form.__draftTimer = window.setTimeout(() => {
      saveDraft(storageKey, collectFormValues(form));
      setShellStatus(status, 'Draft autosaved locally.', 'status');
    }, 250);
  });

  if (clearButton) {
    clearButton.addEventListener('click', () => {
      form.reset();
      clearDraft(storageKey);
      setShellStatus(status, clearMessage, 'status');
    });
  }

  ensureAuthenticatedPage({ userSelectors });
  bindLogout();
}
