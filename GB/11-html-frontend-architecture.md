# HTML Frontend Architecture

## 1. Objective
Define how the presentation layer will be implemented with HTML while consuming the PHP REST API.

## 2. Frontend style
The recommended frontend is a multi-view HTML application with vanilla JavaScript modules.

Why this approach:
- fits the requirement of being built in HTML;
- keeps deployment simple;
- avoids unnecessary framework complexity for v1;
- is enough for forms, lists, dashboards, and drill-down interactions.

## 3. Page structure
Recommended views:
- `login.html`
- `index.html`
- `organizations.html`
- `analysis-case.html`
- `movements.html`
- `reconciliation.html`
- `analytics.html`
- `scenarios.html`
- `reports.html`

These can also be implemented as partial views loaded into one shell page, but the technical design does not require a full SPA framework.

## 4. Suggested folder structure
```text
public/
  app/
    index.html
    login.html
    movements.html
    analytics.html
    reports.html
  assets/
    css/
      app.css
      layout.css
      forms.css
    js/
      app.js
      api-client.js
      auth.js
      router.js
      state.js
      views/
        dashboard-view.js
        movement-view.js
        analytics-view.js
        reports-view.js
      components/
        table.js
        modal.js
        form-builder.js
        alert.js
```

## 5. Frontend modules
### 5.1 `auth.js`
Responsibilities:
- trigger authentication flow;
- detect `401` responses;
- manage the UI reaction to credential failures;
- keep the app in an authenticated state for the browser session.

### 5.2 `api-client.js`
Responsibilities:
- centralize `fetch` calls;
- apply headers such as `Accept: application/json`;
- standardize success and error parsing;
- handle `401`, `403`, and validation errors in one place.

### 5.3 `state.js`
Responsibilities:
- keep selected organization, analysis case, period, and scenario in client memory;
- reduce repeated API calls for active context.

### 5.4 View modules
Responsibilities:
- render lists and forms;
- bind events to REST calls;
- update sections of the page after API responses.

## 6. UI behavior recommendations
- show a clear status badge for movement state: draft, approved, posted, reversed;
- separate readonly balances from editable draft transactions;
- support filterable tables for movements and findings;
- provide drill-down links from metrics to movement lists;
- keep report generation asynchronous from the user perspective if the backend takes time.

## 7. Basic Auth behavior in the browser
Two implementation options exist:

### Option A. Browser-native Basic Auth challenge
The server returns `401` with `WWW-Authenticate`, and the browser prompts for credentials.

Advantages:
- simple;
- credentials are automatically reused by the browser for the same realm.

Disadvantages:
- limited control over login and logout UX.

### Option B. Custom login form
The HTML login page collects username and password and sends requests using the `Authorization` header.

Advantages:
- better user experience;
- more control over error display.

Disadvantages:
- the application must handle credentials client-side very carefully.

Recommended v1:
- use browser-native Basic Auth for simplicity and security discipline;
- keep the frontend same-origin with the API.

## 8. Frontend request example
```javascript
async function getAnalysisRatios(caseId) {
  const response = await fetch(`/api/v1/analysis-cases/${caseId}/analytics/ratios`, {
    method: 'GET',
    headers: {
      'Accept': 'application/json'
    }
  });

  if (!response.ok) {
    throw new Error(`Request failed with status ${response.status}`);
  }

  return response.json();
}
```

## 9. UX limitations to accept in v1
- Basic Auth logout is not as user-friendly as token-based auth.
- Some browsers cache credentials for the realm until the tab or browser session ends.
- Large report tables should use pagination or lazy loading rather than rendering all rows at once in HTML.
