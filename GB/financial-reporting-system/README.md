# Financial Reporting System

Financial reporting, accounting control, and feasibility analysis platform with a static HTML client and a file-based PHP API backed by PDO + MySQL/MariaDB.

The system is designed to run on shared hosting and cPanel-friendly environments while still covering the full business flow:
- company or project setup;
- financial data capture;
- statement ingestion and account mapping;
- journal entries and native movements;
- reconciliation;
- scenarios and assumptions;
- analytics and findings;
- executive report generation and archival;
- portfolio follow-up.

## Stack
- HTML5
- CSS3
- Vanilla JavaScript
- PHP 7.2+
- PDO
- MySQL or MariaDB
- File-based HTTP API
- HTTP Basic Authentication

## Runtime architecture
The business logic remains in `backend/src/`, while the public HTTP layer follows a hosting-friendly file-per-operation model:

- one PHP file per API operation under `public/api/...`
- a shared bootstrap/runtime in `backend/api_runtime.php`
- no dependency on a single central router for normal operation
- normalized JSON contracts as `success`, `status`, `mensaje`, `data`
- lazy PDO and service initialization only where needed
- PHP 7.2-compatible implementation for shared hosting environments

This architecture is intended to reduce deployment friction on cPanel and similar hosts.

## Current functional scope

### Functional workspaces
- `Login`
- `Dashboard`
- `Portfolio`
- `Company or Project Setup`
- `Financial Data Workspace`
- `Statements & Mapping`
- `Scenario Builder`
- `Assumptions Workspace`
- `Analysis Workspace`
- `Findings Workspace`
- `Journal Entries`
- `Accounting Workspace`
- `Reconciliation`
- `Report Workspace`

### Operational controls
- chart of accounts
- analysis case management
- reporting periods with ensure, close, and reopen
- draft journal entries with approval, posting, cancellation, and reversal
- native movements with approval, posting, cancellation, and reversal
- journal book and trial balance
- period blocking for posting and reversal
- reconciliation summary for cash, customers, suppliers, inventory, and pending exceptions

### Analytics and reporting
- scenario-based assumptions
- summary metrics served from backend PHP
- rule-based findings served from backend PHP
- scenario comparison
- report draft persistence
- report preview generation
- archived report version generation
- persisted metric results, findings, and recommendations

## Project structure
- `public/app/`: HTML client and static assets
- `public/app/docs/`: published HTML documentation available with the app
- `public/api/`: file-based API endpoints
- `backend/api_runtime.php`: common API bootstrap, auth, CORS, PDO, and JSON helpers
- `backend/src/`: services, repositories, and domain logic
- `backend/config/`: app, auth, and database configuration
- `database/schema.sql`: relational schema
- `docs/guia-funcional-usuario/`: user-facing functional documentation in Markdown

## Functional documentation
User documentation is included in two formats:

### Editable Markdown source
- `docs/guia-funcional-usuario/README.md`
- `docs/guia-funcional-usuario/01-paso-a-paso-del-sistema.md`
- `docs/guia-funcional-usuario/02-diagramas-de-uso.md`
- `docs/guia-funcional-usuario/03-matriz-de-modulos.md`

### Published HTML guide
- `public/app/docs/guia-funcional-usuario/index.html`

If deployed under `/gb`, the published guide is typically available at:
- `/gb/app/docs/guia-funcional-usuario/index.html`

## Main API endpoints
Examples of the current public surface:

### System and auth
- `GET /api/system/health.php`
- `GET /api/auth/me.php`

### Analysis cases
- `GET /api/analysis-cases/get_all.php`
- `GET /api/analysis-cases/get_by_id.php?analysis_case_id=1`
- `POST /api/analysis-cases/upsert.php`

### Financial data and assumptions
- `GET /api/financial-data/get_by_case.php?analysis_case_id=1`
- `POST /api/financial-data/upsert.php?analysis_case_id=1`
- `GET /api/assumptions/get_by_case.php?analysis_case_id=1`
- `POST /api/assumptions/upsert.php?analysis_case_id=1`

### Scenarios
- `GET /api/scenarios/get_by_case.php?analysis_case_id=1`
- `GET /api/scenarios/get_by_id.php?scenario_id=1`
- `POST /api/scenarios/upsert.php?analysis_case_id=1`
- `POST /api/scenarios/ensure_baseline.php?analysis_case_id=1`
- `GET /api/scenarios/assumptions_get.php?scenario_id=1`
- `POST /api/scenarios/assumptions_upsert.php?scenario_id=1`

### Statements and mapping
- `GET /api/statements/get_by_period.php?period_id=1`
- `GET /api/statements/get_by_id.php?statement_id=1`
- `POST /api/statements/import.php?period_id=1`
- `POST /api/statements/map.php?statement_id=1`

### Accounting control
- `GET /api/account-catalog/get_all.php`
- `POST /api/account-catalog/upsert.php`
- `GET /api/periods/get_all.php?analysis_case_id=1`
- `POST /api/periods/ensure.php?analysis_case_id=1`
- `POST /api/periods/close.php?period_id=1`
- `POST /api/periods/reopen.php?period_id=1`

### Journal entries
- `GET /api/journal-entries/get_all.php?analysis_case_id=1`
- `GET /api/journal-entries/get_by_id.php?entry_id=1`
- `POST /api/journal-entries/upsert.php?analysis_case_id=1`
- `POST /api/journal-entries/approve.php?entry_id=1`
- `POST /api/journal-entries/post.php?entry_id=1`
- `POST /api/journal-entries/cancel.php?entry_id=1`
- `POST /api/journal-entries/reverse.php?entry_id=1`
- `GET /api/journal-entries/journal_book.php?analysis_case_id=1`
- `GET /api/journal-entries/trial_balance.php?analysis_case_id=1`

### Movements
- `GET /api/movements/get_all.php?analysis_case_id=1`
- `POST /api/movements/upsert.php?analysis_case_id=1`
- `POST /api/movements/approve.php?movement_id=1`
- `POST /api/movements/post.php?movement_id=1`
- `POST /api/movements/cancel.php?movement_id=1`
- `POST /api/movements/reverse.php?movement_id=1`

### Analytics, findings, reconciliation, and reports
- `GET /api/analytics/summary.php?analysis_case_id=1`
- `GET /api/analytics/findings.php?analysis_case_id=1`
- `GET /api/analytics/scenario_comparison.php?analysis_case_id=1`
- `GET /api/reconciliation/summary.php?analysis_case_id=1`
- `GET /api/report-drafts/get_by_case.php?analysis_case_id=1`
- `POST /api/report-drafts/upsert.php?analysis_case_id=1`
- `GET /api/reports/preview.php?analysis_case_id=1`
- `POST /api/reports/generate.php?analysis_case_id=1`
- `GET /api/reports/get_by_case.php?analysis_case_id=1`
- `GET /api/reports/get_recent.php?limit=20`

The frontend still uses logical routes internally, but `public/app/assets/js/api-client.js` translates them into these file endpoints so the UI does not depend on the old router.

## Database setup
1. Create a MySQL or MariaDB database:

```sql
CREATE DATABASE financial_reporting CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

2. Import `database/schema.sql` manually in production, or enable automatic initialization temporarily.
3. Copy `.env.example` to `.env`.
4. Adjust database credentials.

Important:
- the application expects the database itself to already exist;
- in shared hosting, prefer manual schema import and keep `DB_AUTO_INITIALIZE=false`;
- for cPanel environments with local MariaDB, prefer `DB_HOST=localhost`;
- if your provider gives you a specific socket path, set `DB_SOCKET`;
- the application forces `utf8mb4` and does not rely on the server default charset.

## Recommended `.env`
```env
APP_ENV=production
APP_DEBUG=false
APP_NAME=Financial Reporting System
APP_URL=https://www.d3veloperstudio.com/gb
APP_TIMEZONE=America/New_York

BASIC_AUTH_REALM=Financial Reporting System API
BASIC_AUTH_BOOTSTRAP_USER=admin
BASIC_AUTH_BOOTSTRAP_PASSWORD=change_this_basic_auth_password

DB_HOST=localhost
DB_PORT=3306
DB_SOCKET=
DB_NAME=financial_reporting
DB_USER=your_database_user
DB_PASSWORD=your_database_password
DB_CHARSET=utf8mb4
DB_COLLATION=utf8mb4_unicode_ci
DB_AUTO_INITIALIZE=false
```

If you need the API to create missing tables during a controlled first run, set `DB_AUTO_INITIALIZE=true` temporarily and turn it off again after the schema exists.

## Deployment layouts

### Layout A. Self-contained inside `/gb`
```text
/public_html/gb/
  .env
  .htaccess
  backend/
  database/
  docs/
  index.php
  public/
    api/
    app/
```

### Layout B. Split public/private layout
```text
/public_html/
  .env
  backend/
  database/
  docs/
  gb/
    index.php
    api/
    app/
```

The root `.htaccess` exposes:
- `/gb/` -> root `index.php`
- `/gb/app/...` -> `public/app/...`
- `/gb/api/...` -> `public/api/...`

Unlike the previous runtime, the API no longer depends on `RewriteBase /gb/api/` plus a central front controller for every request.

## Local run
From the project root:

```bash
php -S 127.0.0.1:8080 public/router.php
```

Then open:
- App: `http://127.0.0.1:8080/app/`
- API index: `http://127.0.0.1:8080/api/`
- API health: `http://127.0.0.1:8080/api/system/health.php`
- User guide: `http://127.0.0.1:8080/app/docs/guia-funcional-usuario/index.html`

## Development credentials
Default bootstrap credentials:
- user: `admin`
- password: `admin123`

These are only for bootstrap testing and should be replaced by persisted users in a later stage.

## Recommended end-to-end flow
1. Configure `.env`.
2. Ensure the schema already exists, or enable `DB_AUTO_INITIALIZE=true` once.
3. Start the local server or upload the project to hosting.
4. Open `/app/`.
5. Login with the bootstrap credentials.
6. Check health and authenticated profile in `Dashboard`.
7. Create or update the case in `Company or Project Setup`.
8. Complete `Financial Data Workspace`.
9. Load statements and mappings if applicable.
10. Register journal entries and movements if the case uses native accounting activity.
11. Review `Reconciliation`.
12. Create scenarios and save assumptions.
13. Review `Analysis Workspace`.
14. Review `Findings Workspace`.
15. Complete `Report Workspace`, load preview, and generate an archived version.
16. Confirm the result in `Portfolio`.

## Main tables
- `organizations`
- `analysis_cases`
- `analysis_case_profiles`
- `analysis_case_financial_data`
- `analysis_case_assumptions`
- `analysis_case_report_drafts`
- `account_catalog`
- `reporting_periods`
- `journal_entries`
- `journal_entry_lines`
- `movements`
- `movement_lines`
- `statements`
- `statement_lines`
- `scenarios`
- `scenario_assumptions`
- `metric_results`
- `findings`
- `recommendations`
- `report_versions`

The API can bootstrap demo data only when automatic initialization is enabled.
