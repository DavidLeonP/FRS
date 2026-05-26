# Modules And User Flows

## 1. Functional architecture
```mermaid
flowchart TD
    analyst[FinancialAnalyst] --> intake[DataIntake]
    intake --> movements[MovementRegistry]
    intake --> mapping[AccountMapping]
    movements --> posting[PostingAndReconciliation]
    mapping --> posting
    posting --> validation[DataValidation]
    validation --> history[HistoricalAnalysisEngine]
    validation --> planning[PlanningAndFeasibilityEngine]
    history --> findings[FindingsAndAlerts]
    planning --> scenarios[ScenarioAndValuationEngine]
    findings --> report[ReportComposer]
    scenarios --> report
    report --> review[AnalystReview]
    review --> publish[PublishAndExport]
```

## 2. Core modules
### 2.1 Data intake
Purpose:
- capture statements, assumptions, company context, and analysis objectives.

Key capabilities:
- upload statements by period;
- create companies and projects;
- define scenario horizon;
- enter benchmark references;
- attach notes and source evidence.

### 2.2 Movement registry
Purpose:
- record day-to-day financial and operational movements that feed the native financial model.

Key capabilities:
- register sales, purchases, collections, payments, inventory movements, payroll, CAPEX, debt events, and manual adjustments;
- attach supporting documents and counterparties;
- classify movements by source process and approval status;
- preserve original event detail before posting.

### 2.3 Posting and reconciliation
Purpose:
- transform movements and imported balances into accounting-consistent financial facts.

Key capabilities:
- generate journal postings from operational movements;
- link movement lines to normalized accounts;
- reconcile cash, receivables, payables, and inventory balances;
- support reversals, corrections, and period close controls.

### 2.4 Account mapping
Purpose:
- standardize incoming accounting structures to a common financial model.

Key capabilities:
- map raw accounts to normalized categories;
- group accounts into current assets, non-current assets, liabilities, equity, revenue, cost, and expense classes;
- keep mapping reusable by company or ERP template.

### 2.5 Data validation
Purpose:
- verify that the model is usable before analysis.

Validation examples:
- assets equal liabilities plus equity;
- subtotal consistency;
- duplicate account detection;
- missing key accounts for a target analysis;
- negative values that require analyst confirmation.

Movement-aware validations should also include:
- unbalanced journals;
- duplicate movement documents;
- posting to closed periods;
- inventory outputs without stock support;
- cash movement mismatches against treasury accounts.

### 2.6 Historical analysis engine
Purpose:
- evaluate the current and historical financial condition of the company.

Outputs:
- vertical and horizontal analysis;
- trends;
- ratios;
- working capital review;
- Dupont analysis;
- warnings and observations.

The engine should allow drill-down from a metric to the movement categories and source postings
that explain the balance or change.

### 2.7 Planning and feasibility engine
Purpose:
- project the business under explicit assumptions and assess viability.

Outputs:
- forecast sales;
- cash budget;
- pro forma statements;
- cash flow projection;
- financing need;
- break-even;
- NPV and IRR;
- scenario comparison.

The planning engine should optionally use historical movements to infer:
- payment and collection timing;
- operating seasonality;
- variable cost behavior;
- cash cycle assumptions.

### 2.8 Findings and alerts
Purpose:
- convert metrics into interpretable findings.

Rules must classify findings by:
- severity;
- business area;
- financial dimension;
- recommended action.

### 2.9 Report composer
Purpose:
- assemble metrics, charts, narrative, and annexes into a consistent deliverable.

Capabilities:
- choose template by use case;
- include analyst comments;
- produce executive and technical views;
- export PDF and spreadsheet annexes.

## 3. Screen map
### 3.1 Home
- portfolio of companies, projects, and recent reports
- quick actions: new company analysis, new project analysis, new scenario

### 3.2 Company or project setup
- master data
- industry and country
- reporting currency
- analysis purpose

### 3.3 Financial data workspace
- period selector
- statement upload or form entry
- posted versus draft balance view
- account mapping panel
- validation status

### 3.4 Movements workspace
- movement entry form
- journal entry form
- approval queue
- document attachment
- posting and reversal actions
- reconciliation status

### 3.5 Assumptions workspace
- sales forecast assumptions
- cost structure
- financing assumptions
- tax and dividend assumptions
- scenario builder

### 3.6 Analysis workspace
- historical analysis tab
- ratios tab
- cash cycle tab
- Dupont tab
- movement drill-down tab
- feasibility tab
- scenario comparison tab

### 3.7 Findings workspace
- alerts
- root causes
- analyst observations
- recommendation overrides

### 3.8 Report workspace
- report preview
- section ordering
- executive summary editor
- annex selection
- export actions

## 4. Primary user flows
### 4.1 Existing company flow
1. Create company and analysis objective.
2. Upload statements by period or import opening balances.
3. Register or import movements.
4. Map accounts and posting logic to the normalized catalog.
5. Resolve validation and reconciliation issues.
6. Run historical analysis.
7. Review findings, movement drivers, and alerts.
8. Add analyst commentary.
9. Generate and export report.

### 4.2 Project feasibility flow
1. Create project and planning horizon.
2. Load assumptions for sales, costs, financing, and taxes.
3. Optionally seed assumptions from historical movements.
4. Define conservative, base, and optimistic scenarios.
5. Run forecast and valuation engine.
6. Review break-even, financing need, NPV, and IRR.
7. Compare scenarios and identify approval conditions.
8. Generate feasibility report.

### 4.3 Strategic scenario flow
1. Start from an existing company dataset.
2. Clone a baseline scenario.
3. Modify price, volume, cost, CAPEX, or debt assumptions.
4. Recalculate statements and valuation.
5. Compare scenario impact on cash, leverage, and return.
6. Export board-ready decision material.

### 4.4 Continuous operations flow
1. Configure movement templates and approval policies.
2. Register daily movements or import them from source systems.
3. Validate, approve, and post movements.
4. Reconcile cash, customers, suppliers, and inventory.
5. Update balances and analytical dashboards automatically.
6. Use the updated financial base for reporting and planning.

## 5. Business logic highlights
- The system must never mix reported data with forecast data in the same visual without clear labeling.
- The system must distinguish draft movements, approved movements, and posted movements.
- Every insight shown in the findings workspace must link to the supporting metric.
- Major balances should allow drill-down to movement origin and source document.
- A report cannot be finalized while blocking validation errors remain unresolved.
- Closed periods must prevent silent movement edits and require controlled reversal or adjustment.
- The system should let the analyst override narrative text, but not silently overwrite formulas.
