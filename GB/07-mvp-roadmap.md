# MVP Roadmap

## 1. Suggested delivery sequence
### Phase 1. Financial foundation
Deliver:
- master account catalog;
- company and project setup;
- movement registry and posting engine;
- statement ingestion;
- account mapping;
- validation engine;
- historical analysis calculations.

Success criteria:
- analysts can load historical statements, post core movements, and generate structural analysis and ratios.

### Phase 2. Reporting foundation
Deliver:
- findings engine v1;
- report composer;
- analyst review workflow;
- PDF and Excel exports;
- versioned report archive.

Success criteria:
- analysts can issue a complete executive diagnostic report with traceability.

### Phase 3. Planning and feasibility
Deliver:
- scenario builder;
- sales forecast assumptions;
- cash budget;
- pro forma statements;
- break-even;
- financing requirement;
- NPV and IRR engine.

Success criteria:
- analysts can evaluate a project under conservative, base, and optimistic scenarios.

### Phase 4. Decision support expansion
Deliver:
- benchmark library;
- stronger rule engine;
- sensitivity analysis;
- scenario comparison dashboard;
- management approval workflow.

Success criteria:
- management can compare alternatives and approve decisions with reusable assumptions and evidence.

## 2. Build dependencies
- A normalized account catalog is required before robust analytics.
- Movement posting rules are required before native balance generation.
- Validation must exist before automated report generation.
- Scenario and valuation outputs depend on stable assumption storage.
- Recommendation quality depends on metric traceability and grouping logic.

## 3. Suggested backlog by workstream
### Product
- define user roles and access model
- define output templates by use case
- confirm industry benchmark strategy

### Data
- build normalized financial taxonomy
- define movement taxonomy and posting templates
- define source-to-target mapping logic
- store formula lineage

### Analytics
- implement vertical and horizontal analysis
- implement ratio library
- implement Dupont logic
- implement movement-to-metric drill-down
- implement break-even, NPV, and IRR

### Reporting
- create executive report generator
- create technical annex generator
- create export formatting rules

## 4. Prototype recommendation
The fastest prototype path is:
1. Build the movement registry and financial catalog first.
2. Build company mode on top of posted balances and imported statements.
3. Validate report usefulness with a real company case.
4. Add project mode on the same financial catalog and report structure.
5. Add scenario comparison and benchmark layers last.

## 5. Risks to manage early
- inconsistent chart of accounts across companies;
- low discipline in movement registration and approvals;
- low-quality uploaded statements;
- assumptions entered without discipline;
- overly generic narrative generation;
- feasibility outputs used without sensitivity analysis.

## 6. Immediate next implementation artifacts
- product requirements document;
- UI wireframes;
- metric service specification;
- sample dataset and test cases;
- report JSON schema or export schema;
- rules catalog in machine-readable format.
