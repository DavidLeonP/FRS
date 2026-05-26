import { bindLogout, ensureAuthenticatedPage, setShellStatus } from './app-shell.js';
import { getCurrentAnalysisCaseId, getReconciliationSummary, goToAppPage } from './api-client.js';

const cardsContainer = document.getElementById('reconciliation-cards');
const exceptionsContainer = document.getElementById('reconciliation-exceptions');
const statusElement = document.getElementById('reconciliation-status');

function metricCard(title, items) {
  const article = document.createElement('article');
  article.className = 'stat-card';
  article.innerHTML = `
    <h3>${title}</h3>
    <div class="stacked-grid">
      ${items
        .map(
          (item) => `
            <div class="metric-row">
              <strong>${item.label}</strong>
              <span>${item.value}</span>
            </div>
          `,
        )
        .join('')}
    </div>
  `;
  return article;
}

async function loadReconciliation() {
  const user = await ensureAuthenticatedPage({ userSelectors: ['[data-current-user]'] });
  if (!user) {
    return;
  }

  bindLogout();

  const analysisCaseId = getCurrentAnalysisCaseId();
  if (!analysisCaseId) {
    setShellStatus(statusElement, 'Create or select an analysis case before opening reconciliation.', 'status-error');
    goToAppPage('setup.html');
    return;
  }

  setShellStatus(statusElement, 'Loading reconciliation summary...', 'status');

  try {
    const payload = await getReconciliationSummary(analysisCaseId);
    const summary = payload.data || {};

    cardsContainer.innerHTML = '';
    cardsContainer.appendChild(
      metricCard('Cash', [
        { label: 'Posted movements', value: summary.cash?.posted_movements ?? 0 },
        { label: 'Pending movements', value: summary.cash?.pending_movements ?? 0 },
        { label: 'Book balance', value: summary.cash?.balance ?? 0 },
      ]),
    );
    cardsContainer.appendChild(
      metricCard('Customers', [
        { label: 'Posted movements', value: summary.customers?.posted_movements ?? 0 },
        { label: 'Open balance', value: summary.customers?.open_balance ?? 0 },
      ]),
    );
    cardsContainer.appendChild(
      metricCard('Suppliers', [
        { label: 'Posted movements', value: summary.suppliers?.posted_movements ?? 0 },
        { label: 'Open balance', value: summary.suppliers?.open_balance ?? 0 },
      ]),
    );
    cardsContainer.appendChild(
      metricCard('Inventory', [
        { label: 'Posted movements', value: summary.inventory?.posted_movements ?? 0 },
        { label: 'Book balance', value: summary.inventory?.book_balance ?? 0 },
      ]),
    );

    exceptionsContainer.innerHTML = `
      <article class="info-panel compact-panel">
        <h3>Pending transactions</h3>
        <p>${summary.exceptions?.pending_movements ?? 0} movements are still draft or approved and should be reviewed before closing the report.</p>
      </article>
      <article class="info-panel compact-panel">
        <h3>Reversals registered</h3>
        <p>${summary.exceptions?.reversed_movements ?? 0} movements have been reversed and remain visible for audit traceability.</p>
      </article>
    `;

    setShellStatus(statusElement, `Reconciliation summary loaded for analysis case #${analysisCaseId}.`, 'status-success');
  } catch (error) {
    setShellStatus(statusElement, `Reconciliation load failed: ${error.message}`, 'status-error');
  }
}

loadReconciliation();
