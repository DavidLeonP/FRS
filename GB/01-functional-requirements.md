# Functional Requirements

## 1. Purpose
The system must register, organize, and analyze financial information through two native layers:
- transactional movement registration for day-to-day business activity;
- financial reporting and feasibility analysis for decision making.

The system must generate financial reports that combine:
- historical financial diagnosis for operating companies;
- financial feasibility analysis for projects, expansions, or new ventures.

The system is not only a calculator. It must convert accounting data into management conclusions that support decisions on:
- investment;
- financing;
- working capital.

## 2. Primary users
- Accountant or bookkeeper
- Treasury analyst
- Financial analyst
- CFO or finance manager
- General manager
- Investor or credit evaluator
- Business consultant
- Founder or project sponsor

## 3. Operating modes
### 3.1 Company mode
Used when the user uploads real historical statements for an existing business.

Expected outputs:
- vertical analysis;
- horizontal analysis;
- multiyear trends;
- liquidity, activity, leverage, and profitability ratios;
- Dupont decomposition;
- cash conversion and working capital review;
- executive conclusions and alerts.

### 3.2 Project mode
Used when the user evaluates a new business, expansion, investment case, or strategic scenario.

Expected outputs:
- sales forecast;
- cash budget;
- pro forma income statement;
- pro forma balance sheet;
- projected cash flow;
- break-even analysis;
- external financing requirement;
- ROI, ROA, ROE, NPV, and IRR;
- scenario and sensitivity analysis.

### 3.3 Continuous operations mode
Used when the business wants to register movements directly in the system so that balances,
cash behavior, and reports are generated from native transactional activity rather than only
from uploaded closing statements.

Expected outputs:
- movement journal;
- accounting postings;
- cash and treasury traceability;
- movement-to-balance reconciliation;
- transaction drill-down from indicators and reports.

## 4. Required inputs
### 4.1 Financial statements
The system must support structured ingestion of:
- statement of financial position;
- income statement;
- cash flow statement;
- notes or account mappings when needed.

### 4.2 Transactional movements
The system must support native registration of movements such as:
- sales invoices;
- collections;
- purchase invoices;
- supplier payments;
- inventory entries, exits, and adjustments;
- payroll accruals and payments;
- fixed asset purchases;
- loan disbursements and repayments;
- manual journal entries and reclassifications.

### 4.3 Historical coverage
The system should accept at least:
- 2 periods for minimum horizontal analysis;
- 3 to 5 periods for trend analysis and stronger interpretation.

### 4.4 Projection assumptions
The system must capture:
- sales assumptions by period;
- fixed and variable costs;
- collection policies;
- payment policies;
- CAPEX plans;
- debt terms and interest rates;
- tax assumptions;
- dividend policies;
- minimum cash threshold;
- discount rate for valuation;
- benchmark or industry reference when available.

### 4.5 Context data
The system should store:
- company name;
- industry;
- country;
- currency;
- reporting standard if relevant;
- analysis objective;
- scenario owner and version.

## 5. Functional capabilities
### 5.1 Data capture and normalization
The system must:
- ingest files manually or by structured form entry;
- register movements directly through operational or accounting forms;
- map uploaded accounts to a standard financial catalog;
- validate totals and accounting consistency;
- flag missing, duplicated, or contradictory figures;
- preserve original account labels and mapped account labels.

### 5.2 Movement registration and posting engine
The system must:
- support movement templates by process type;
- generate balanced postings from operational events where applicable;
- allow direct manual journal entry with approvals;
- link each movement to counterparty, date, currency, document, and user;
- post movements into the normalized account catalog;
- allow reversals, corrections, and audit-safe history;
- reconcile movements against statement balances and cash positions.

The movement engine should support two registration styles:
- operational event capture, such as sale, purchase, collection, or payment;
- accounting journal capture, for adjustments, accruals, and reclassifications.

### 5.3 Historical analysis engine
The system must calculate:
- vertical analysis for balance sheet and income statement;
- horizontal analysis with absolute and relative variation;
- trend analysis by account group and key totals;
- ratio groups for liquidity, activity, leverage, and profitability;
- cash operating cycle and cash conversion cycle;
- working capital indicators;
- Dupont decomposition of ROE.

The engine must also produce narrative findings such as:
- declining liquidity;
- margin compression;
- debt pressure;
- inventory accumulation;
- weak receivable turnover;
- profit deterioration driven by financing cost;
- growth supported by leverage instead of operating performance.

The engine should also be able to trace a major variance back to the movement categories
that generated it, for example collections, supplier payments, inventory increases, or debt service.

### 5.4 Feasibility and planning engine
The system must calculate:
- monthly or quarterly sales forecast;
- monthly cash budget;
- projected disbursements and receipts;
- projected net cash flow;
- pro forma income statement;
- pro forma balance sheet;
- external financing requirement;
- break-even in units and revenue;
- operating and net profitability indicators;
- valuation metrics including NPV and IRR;
- scenario comparison: conservative, base, optimistic;
- sensitivity to price, volume, cost, and discount rate.

Projected scenarios should optionally be seeded from historical movement behavior so that:
- collection timing can reuse observed customer payment patterns;
- payment timing can reuse supplier behavior;
- seasonality can reuse historical sales movements;
- cost structure can distinguish fixed and movement-driven variable components.

### 5.5 Recommendation engine
The system must translate metrics into management guidance by applying rule-based logic.

Examples:
- If current ratio drops and receivable days increase, recommend credit policy review and working capital monitoring.
- If leverage rises while operating margin falls, warn that debt is amplifying earnings pressure.
- If NPV is negative and IRR is below hurdle rate, classify the scenario as financially unattractive unless assumptions are improved.

### 5.6 Reporting engine
The system must generate:
- executive PDF report;
- Excel annex with formulas and calculations;
- dashboard view for management review;
- scenario comparison outputs;
- analyst comment layer before final approval;
- drill-down references to supporting movements and source documents.

## 6. Non-functional expectations
The system should provide:
- full traceability from input to conclusion;
- formula transparency;
- movement-level audit trail;
- scenario versioning;
- exportable evidence for audits, lenders, or investors;
- role-based access for preparer, reviewer, and approver;
- reusable templates by company type or industry.

## 7. Acceptance criteria
The solution is acceptable when it can:
1. Load at least three years of statements for a company and produce a complete diagnostic report.
2. Register movements for at least one operating cycle and roll them into balances and reports.
3. Load project assumptions and produce a feasibility report with three scenarios.
4. Explain every major conclusion through linked metrics, trend evidence, and traceable data sources.
5. Separate historical data, movement data, manual assumptions, and generated outputs.
6. Keep a traceable record of formulas, data origin, report version, and posting history.
