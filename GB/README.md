# Financial Reporting System Design

This workspace contains the functional and technical design for a system that:
- registers financial and operating movements natively;
- generates:
- financial diagnostic reports for existing companies;
- feasibility reports for projects, expansions, or new business lines.

The design is based on the academic framework extracted from:
- `TALLER FINANZAS ESTRATEGICAS.pdf`
- `Guia didactica.pdf`

## Deliverables
- `01-functional-requirements.md`: business scope, users, inputs, outputs, and functional requirements.
- `02-modules-and-user-flows.md`: platform modules, workflows, screens, and operating logic.
- `03-report-template.md`: executive report structure and narrative rules.
- `04-indicator-dictionary.md`: formulas, definitions, and interpretation guidance.
- `05-data-model.md`: logical data model for companies, statements, scenarios, metrics, and reports.
- `06-recommendation-engine-rules.md`: decision rules for automated findings and recommendations.
- `07-mvp-roadmap.md`: implementation phases, dependencies, and suggested rollout sequence.
- `08-movement-registration-design.md`: transactional movement model, posting logic, and traceability to reports.
- `09-technical-architecture.md`: overall implementation architecture for HTML + REST API + PHP.
- `10-rest-api-design.md`: REST resources, authentication model, response contracts, and sequencing.
- `11-html-frontend-architecture.md`: HTML and JavaScript frontend structure and browser behavior.
- `12-php-services-architecture.md`: PHP layered architecture, request lifecycle, and service boundaries.
- `13-security-and-deployment.md`: HTTPS, Basic Auth controls, infrastructure, and deployment guidance.

## Design principles
- Explain financial meaning, not only calculations.
- Support native registration of transactions and their posting into the financial model.
- Separate historical facts from projected assumptions.
- Support decisions on investment, financing, and working capital.
- Preserve traceability for every figure, assumption, and conclusion.
- Generate consistent executive output with analyst review before publication.

## Core outcomes
The target system should let an analyst:
1. Load financial statements, register movements, or capture project assumptions.
2. Normalize, post, and validate the financial structure.
3. Calculate historical analysis, projected scenarios, and feasibility metrics.
4. Drill from reports back to the underlying movements and source evidence.
5. Produce an executive report with evidence-backed conclusions.
6. Export results to PDF, Excel, and dashboard views.
