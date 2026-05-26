# Data Model

## 1. Logical overview
The platform needs a model that keeps raw financial data, transactional movements,
normalized financial data, assumptions, calculated metrics, findings, and published
reports connected but clearly separated.

```mermaid
erDiagram
    Organization ||--o{ AnalysisCase : owns
    AnalysisCase ||--o{ ReportingPeriod : includes
    AnalysisCase ||--o{ Scenario : defines
    AnalysisCase ||--o{ Movement : records
    ReportingPeriod ||--o{ Statement : contains
    Statement ||--o{ StatementLine : has
    Movement ||--o{ MovementLine : has
    Movement }o--|| Counterparty : references
    Scenario ||--o{ Assumption : has
    AnalysisCase ||--o{ MetricResult : produces
    AnalysisCase ||--o{ Finding : generates
    Finding ||--o{ Recommendation : suggests
    AnalysisCase ||--o{ ReportVersion : publishes
```

## 2. Core entities
### Organization
Stores the business or project owner.

Suggested fields:
- `organization_id`
- `name`
- `industry`
- `country`
- `currency`
- `organization_type` such as company, project, venture, or holding
- `created_at`

### AnalysisCase
Represents one financial assessment.

Suggested fields:
- `analysis_case_id`
- `organization_id`
- `mode` as company or project
- `title`
- `objective`
- `status`
- `benchmark_reference`
- `base_discount_rate`
- `created_by`
- `created_at`

### ReportingPeriod
Stores the time slices used in analysis.

Suggested fields:
- `reporting_period_id`
- `analysis_case_id`
- `period_label`
- `start_date`
- `end_date`
- `period_type` such as monthly, quarterly, yearly
- `is_historical`

### Counterparty
Stores customers, suppliers, employees, lenders, or related parties linked to movements.

Suggested fields:
- `counterparty_id`
- `organization_id`
- `counterparty_type`
- `name`
- `tax_identifier`
- `status`

### Movement
Stores each operational or accounting transaction registered in the system.

Suggested fields:
- `movement_id`
- `analysis_case_id`
- `reporting_period_id`
- `counterparty_id`
- `movement_type` such as sale, collection, purchase, payment, inventory_adjustment, payroll, capex, debt, journal
- `movement_status` such as draft, approved, posted, reversed
- `document_number`
- `document_date`
- `posting_date`
- `currency`
- `source_type` such as manual, import, integration
- `source_reference`
- `created_by`
- `approved_by`

### MovementLine
Stores the detailed financial effect of a movement.

Suggested fields:
- `movement_line_id`
- `movement_id`
- `raw_account_code`
- `raw_account_name`
- `normalized_account_code`
- `normalized_account_name`
- `debit_amount`
- `credit_amount`
- `amount_signed`
- `cost_center`
- `product_or_item_reference`
- `inventory_quantity`
- `notes`

### Statement
Stores each statement header.

Suggested fields:
- `statement_id`
- `reporting_period_id`
- `statement_type` such as balance_sheet, income_statement, cash_flow
- `source_type` such as upload, manual, integration
- `source_reference`
- `validation_status`

### StatementLine
Stores detailed account rows.

Suggested fields:
- `statement_line_id`
- `statement_id`
- `raw_account_code`
- `raw_account_name`
- `normalized_account_code`
- `normalized_account_name`
- `account_group`
- `amount`
- `sign_convention`
- `notes`

### Scenario
Stores each planning variant.

Suggested fields:
- `scenario_id`
- `analysis_case_id`
- `name`
- `scenario_type` such as conservative, base, optimistic, custom
- `time_horizon_months`
- `parent_scenario_id`
- `is_baseline`

### Assumption
Stores explicit planning inputs.

Suggested fields:
- `assumption_id`
- `scenario_id`
- `assumption_key`
- `assumption_category`
- `period_reference`
- `value`
- `unit`
- `source`
- `entered_by`

### MetricResult
Stores calculated outputs.

Suggested fields:
- `metric_result_id`
- `analysis_case_id`
- `scenario_id`
- `reporting_period_id`
- `metric_code`
- `metric_name`
- `metric_group`
- `value`
- `unit`
- `calculation_trace`
- `benchmark_value`
- `trend_direction`
- `source_scope` such as statement_only, movement_derived, hybrid

### Finding
Stores generated insight statements.

Suggested fields:
- `finding_id`
- `analysis_case_id`
- `scenario_id`
- `severity`
- `financial_dimension`
- `title`
- `evidence_summary`
- `business_interpretation`
- `status`

### Recommendation
Stores proposed actions linked to findings.

Suggested fields:
- `recommendation_id`
- `finding_id`
- `owner_role`
- `priority`
- `recommended_action`
- `monitoring_metric`
- `due_horizon`

### ReportVersion
Stores assembled report outputs.

Suggested fields:
- `report_version_id`
- `analysis_case_id`
- `scenario_id`
- `version_label`
- `report_type`
- `status`
- `generated_at`
- `approved_at`
- `approved_by`
- `storage_reference`

## 3. Data separation rules
- Raw movements must remain immutable once posted; corrections should occur through reversal or adjustment flows.
- Raw uploaded data must remain immutable after import.
- Normalized mapping must be versioned to allow remapping without losing source evidence.
- Historical values and projected values must be stored separately.
- Transactional movements and period-end statement loads must remain distinguishable, even when both feed the same balances.
- Manual analyst commentary must not overwrite machine-generated evidence.

## 4. Calculation traceability
Each calculated metric should persist:
- formula identifier;
- source line references;
- source movement identifiers when applicable;
- scenario and period context;
- benchmark reference if used;
- timestamp of calculation.

This traceability is required for auditability and report explainability.

## 5. Suggested storage domains
- `master data`: organization, catalog, benchmark definitions
- `transaction facts`: movements, movement lines, counterparties
- `financial facts`: statements, statement lines, periods, derived balances
- `planning facts`: scenarios, assumptions, projected cash flows
- `analytics`: metrics, findings, recommendations
- `publishing`: reports, exports, approval history
