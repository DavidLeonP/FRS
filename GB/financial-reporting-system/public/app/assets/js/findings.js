import { bindLogout, ensureAuthenticatedPage, setShellStatus } from './app-shell.js';
import { RULE_REFERENCE } from './analysis-reference.js';
import {
  getAnalysisCase,
  getAnalyticsFindings,
  getCurrentAnalysisCaseId,
  getCurrentScenarioId,
  goToAppPage,
} from './api-client.js';

const statusElement = document.getElementById('findings-status');
const caseTitle = document.getElementById('findings-case-title');
const findingsList = document.getElementById('findings-list');
const recommendationGroups = document.getElementById('recommendation-groups');
const ruleReferenceList = document.getElementById('rule-reference-list');

function renderFindings(findings) {
  if (findings.length === 0) {
    findingsList.innerHTML = '<p class="helper-text">No findings were triggered with the current data snapshot.</p>';
    return;
  }

  findingsList.innerHTML = findings
    .map(
      (finding) => `
        <article class="finding-card severity-${finding.severity}">
          <div class="finding-header">
            <span class="finding-severity severity-pill severity-${finding.severity}">${finding.severity}</span>
            <span class="finding-dimension">${finding.dimension}</span>
          </div>
          <h4>${finding.title}</h4>
          <p><strong>Evidence:</strong> ${finding.evidence}</p>
          <p><strong>Interpretation:</strong> ${finding.business_interpretation}</p>
          <p><strong>Recommendation:</strong> ${finding.recommendation}</p>
          <p><strong>Monitor:</strong> ${finding.metric_to_monitor}</p>
        </article>
      `
    )
    .join('');
}

function renderRecommendationGroups(groups) {
  const entries = Object.entries(groups || {});

  if (entries.length === 0) {
    recommendationGroups.innerHTML = '<p class="helper-text">Recommendation groups will appear once findings are triggered.</p>';
    return;
  }

  recommendationGroups.innerHTML = entries
    .map(
      ([group, groupFindings]) => `
        <section class="recommendation-group-card">
          <h4>${group}</h4>
          <ul class="muted-list">
            ${groupFindings.map((finding) => `<li>${finding.recommendation}</li>`).join('')}
          </ul>
        </section>
      `
    )
    .join('');
}

function renderRuleReference() {
  ruleReferenceList.innerHTML = RULE_REFERENCE.map(
    (rule) => `
      <article class="rule-card">
        <h4>${rule.rule_id}</h4>
        <p><strong>Dimension:</strong> ${rule.dimension}</p>
        <p><strong>Trigger:</strong> ${rule.trigger}</p>
        <p><strong>Recommendation:</strong> ${rule.recommendation}</p>
      </article>
    `
  ).join('');
}

async function loadFindingsWorkspace() {
  const user = await ensureAuthenticatedPage({ userSelectors: ['[data-current-user]'] });

  if (!user) {
    return;
  }

  bindLogout();

  const analysisCaseId = getCurrentAnalysisCaseId();

  if (!analysisCaseId) {
    setShellStatus(statusElement, 'Create the setup first so findings can run on an active case.', 'status-error');
    goToAppPage('setup.html');
    return;
  }

  setShellStatus(statusElement, 'Running findings engine...', 'status');

  try {
    const scenarioId = getCurrentScenarioId();
    const [analysisCaseResponse, findingsResponse] = await Promise.all([
      getAnalysisCase(analysisCaseId),
      getAnalyticsFindings(analysisCaseId, scenarioId),
    ]);

    const analysisCase = analysisCaseResponse.data || {};
    const payload = findingsResponse.data || {};
    const assumptions = payload.assumptions || {};
    const model = payload.model || { readiness: {} };
    const findings = payload.findings || [];
    const recommendationGroupsData = payload.recommendation_groups || {};
    const scenarioLabel = assumptions.__scenario_name || payload.scenario?.name || 'legacy case assumptions';

    caseTitle.textContent = `${analysisCase.title || 'Current analysis case'} | ${analysisCase.organization_name || ''} | ${scenarioLabel}`;
    renderFindings(findings);
    renderRecommendationGroups(recommendationGroupsData);
    renderRuleReference();

    if (!model.readiness?.has_financial_data) {
      setShellStatus(statusElement, 'Financial data is incomplete. Findings shown here are not yet decision-grade.', 'status-error');
      return;
    }

    if (!model.readiness?.has_assumptions) {
      setShellStatus(statusElement, 'Findings use historical data now; feasibility findings will improve after assumptions are saved.', 'status');
      return;
    }

    setShellStatus(statusElement, `${findings.length} findings generated successfully.`, 'status-success');
  } catch (error) {
    setShellStatus(statusElement, `Could not load findings workspace: ${error.message}`, 'status-error');
  }
}

loadFindingsWorkspace();
