import { bindLogout, ensureAuthenticatedPage, setShellStatus } from './app-shell.js';
import {
  getAnalysisCases,
  getCurrentAnalysisCaseId,
  getRecentReports,
  getReportVersions,
  goToAppPage,
  setCurrentAnalysisCaseId,
} from './api-client.js';

const casesContainer = document.getElementById('portfolio-cases');
const reportsContainer = document.getElementById('recent-reports');
const statusElement = document.getElementById('portfolio-status');

function caseCard(caseRow, reportCount, isActive) {
  const article = document.createElement('article');
  article.className = 'info-panel compact-panel';
  article.innerHTML = `
    <h3>${caseRow.title || caseRow.organization_name || `Analysis case #${caseRow.id}`}</h3>
    <p>${caseRow.organization_name || 'No organization name'} | ${caseRow.mode || 'company'} | ${reportCount} archived reports</p>
    <div class="page-nav-inline">
      <button class="button button-secondary" data-open-case="${caseRow.id}">${isActive ? 'Active case' : 'Set active'}</button>
      <button class="button button-secondary" data-open-analysis="${caseRow.id}">Analysis</button>
      <button class="button button-secondary" data-open-report="${caseRow.id}">Report</button>
    </div>
  `;
  return article;
}

function reportCard(report) {
  const article = document.createElement('article');
  article.className = 'info-panel compact-panel';
  article.innerHTML = `
    <h3>${report.version_label || 'Generated version'}</h3>
    <p>${report.organization_name || report.title || `Case #${report.analysis_case_id}`}</p>
    <ul class="muted-list">
      <li>Status: ${report.status || 'generated'}</li>
      <li>Type: ${report.report_type || 'executive_financial_report'}</li>
      <li>Storage: ${report.storage_reference || 'n/a'}</li>
    </ul>
  `;
  return article;
}

async function loadPortfolio() {
  const user = await ensureAuthenticatedPage({ userSelectors: ['[data-current-user]'] });
  if (!user) {
    return;
  }

  bindLogout();
  setShellStatus(statusElement, 'Loading cases and recent reports...', 'status');

  try {
    const [casesPayload, recentReportsPayload] = await Promise.all([
      getAnalysisCases(),
      getRecentReports(8),
    ]);
    const analysisCases = casesPayload.data || [];
    const activeCaseId = getCurrentAnalysisCaseId();

    casesContainer.innerHTML = '';
    const reportCounts = await Promise.all(
      analysisCases.map(async (analysisCase) => {
        try {
          const payload = await getReportVersions(analysisCase.id);
          return { caseId: analysisCase.id, count: (payload.data || []).length };
        } catch (error) {
          return { caseId: analysisCase.id, count: 0 };
        }
      }),
    );
    const countsByCaseId = new Map(reportCounts.map((item) => [item.caseId, item.count]));

    analysisCases.forEach((analysisCase) => {
      const card = caseCard(analysisCase, countsByCaseId.get(analysisCase.id) || 0, analysisCase.id === activeCaseId);
      const button = card.querySelector('[data-open-case]');
      button?.addEventListener('click', () => {
        setCurrentAnalysisCaseId(analysisCase.id);
        goToAppPage('analysis.html');
      });
      const analysisButton = card.querySelector('[data-open-analysis]');
      analysisButton?.addEventListener('click', () => {
        setCurrentAnalysisCaseId(analysisCase.id);
        goToAppPage('analysis.html');
      });
      const reportButton = card.querySelector('[data-open-report]');
      reportButton?.addEventListener('click', () => {
        setCurrentAnalysisCaseId(analysisCase.id);
        goToAppPage('report-builder.html');
      });
      casesContainer.appendChild(card);
    });

    reportsContainer.innerHTML = '';
    (recentReportsPayload.data || []).forEach((report) => {
      reportsContainer.appendChild(reportCard(report));
    });

    if (analysisCases.length === 0) {
      casesContainer.innerHTML = '<p>No analysis cases exist yet. Start from setup to create the first one.</p>';
    }

    if ((recentReportsPayload.data || []).length === 0) {
      reportsContainer.innerHTML = '<p>No report versions have been generated yet.</p>';
    }

    setShellStatus(statusElement, 'Portfolio loaded successfully.', 'status-success');
  } catch (error) {
    setShellStatus(statusElement, `Portfolio load failed: ${error.message}`, 'status-error');
  }
}

loadPortfolio();
