# Technical Architecture

## 1. Objective
This document translates the functional design into an implementable technical solution with these fixed constraints:
- presentation layer built in HTML;
- communication layer based on REST APIs;
- backend services implemented in PHP;
- authentication based on HTTP Basic Authentication.

## 2. Reference technology stack
### Frontend
- HTML5
- CSS3
- Vanilla JavaScript
- optional lightweight CSS utility library if desired, but no dependency is required by the design

### Backend
- PHP 8.2+
- Composer for autoloading and package management
- PDO for database access
- MySQL or MariaDB as primary relational database
- Apache or Nginx with PHP-FPM

### Output and reporting
- JSON over REST for operational communication
- PDF generation through a PHP library such as Dompdf
- XLSX export through a PHP library such as PhpSpreadsheet

## 3. High-level architecture
```mermaid
flowchart TD
    browser[HTMLClientBrowser] --> web[WebServer]
    web --> ui[StaticHTML_JS_CSS]
    browser -->|"HTTPS + BasicAuth"| api[PHPRESTAPI]
    api --> app[ApplicationServices]
    app --> domain[DomainAndRules]
    domain --> db[(MySQL_MariaDB)]
    app --> reports[ReportGeneration]
    reports --> storage[FileStorage]
```

## 4. Architectural style
The recommended implementation style is:
- static or server-delivered HTML frontend;
- REST API backend in PHP;
- layered backend architecture;
- database-centered transactional consistency;
- report generation as an application service.

Backend layers:
1. `HTTP layer`: controllers, request parsing, response formatting, auth middleware.
2. `Application layer`: use cases and orchestration.
3. `Domain layer`: posting rules, financial calculations, validations, recommendation rules.
4. `Infrastructure layer`: database repositories, PDF/XLSX generation, file storage.

## 5. Deployment topology
### Recommended topology for v1
- one web server for static frontend and API;
- one relational database server;
- local or attached file storage for report files and movement attachments;
- one cron or CLI worker for heavy report generation tasks if needed.

### Logical separation
- `/app/` serves frontend HTML assets
- `/api/` serves REST services
- `/storage/` keeps generated reports and uploaded evidence outside the public web root

## 6. Main technical components
### 6.1 HTML client
Responsibilities:
- render forms, lists, dashboards, and report views;
- call REST endpoints with `fetch`;
- manage client-side validation;
- show drill-down views from metrics to movements;
- export or trigger report generation.

The HTML client should stay thin. Financial rules and posting logic must remain on the PHP side.

### 6.2 API gateway layer
Responsibilities:
- route requests;
- enforce Basic Authentication;
- validate request format;
- translate exceptions into standard JSON responses;
- apply authorization by module and operation.

### 6.3 Transaction services
Responsibilities:
- register movements;
- validate posting rules;
- approve, post, reverse, and reconcile transactions;
- derive balances from movement history.

### 6.4 Financial analysis services
Responsibilities:
- build statements from balances or imported data;
- run vertical and horizontal analysis;
- calculate ratios and cycles;
- generate findings and recommendations.

### 6.5 Planning and valuation services
Responsibilities:
- manage scenarios and assumptions;
- generate pro forma statements;
- calculate break-even, financing need, NPV, and IRR;
- compare scenarios and prepare decision output.

### 6.6 Reporting services
Responsibilities:
- build report datasets;
- render HTML report templates;
- export PDF and XLSX;
- persist report versions and traceability metadata.

## 7. Data flow summary
```mermaid
flowchart LR
    movement[MovementInput] --> posting[PostingService]
    posting --> ledger[LedgerBalances]
    ledger --> statements[StatementBuilder]
    statements --> analytics[AnalysisEngine]
    analytics --> report[ReportService]
    ledger --> planning[ScenarioSeeder]
    planning --> valuation[ValuationEngine]
    valuation --> report
```

## 8. Technical rules
- All API responses must be JSON except file downloads.
- All authenticated calls must travel through HTTPS only.
- Basic Auth credentials must never be logged in plaintext.
- The frontend must not implement accounting logic locally.
- Posted movements are immutable; corrections must use reversal or adjustment APIs.
- Reports must store the dataset version and generation timestamp.

## 9. Recommended implementation decision
For this solution, the most practical v1 is:
- HTML + vanilla JavaScript frontend;
- PHP monolith with modular service boundaries;
- MySQL relational database;
- single deployable application with separated folders for frontend and API.

This keeps implementation simple while preserving a path to modularization later.
