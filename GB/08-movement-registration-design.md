# Movement Registration Design

## 1. Objective
This component allows the platform to register day-to-day financial and operational
movements directly in the system and relate them natively to:
- balances;
- financial statements;
- cash position;
- indicators;
- findings;
- executive reports.

The goal is that the system can work not only from uploaded closing statements, but
also from ongoing business activity.

## 2. Functional concept
The movement layer acts as the transactional foundation of the solution:

```mermaid
flowchart TD
    movement[MovementCapture] --> approval[ApprovalAndPosting]
    approval --> ledger[NormalizedLedger]
    ledger --> balances[PeriodBalances]
    balances --> statements[FinancialStatements]
    statements --> analytics[IndicatorsAndFindings]
    analytics --> report[ExecutiveReport]
```

## 3. Supported movement families
The system should support at least these native movement types:
- sales invoice
- customer collection
- purchase invoice
- supplier payment
- inventory entry
- inventory exit
- inventory adjustment
- payroll accrual
- payroll payment
- tax accrual and payment
- fixed asset acquisition
- depreciation and amortization adjustment
- loan disbursement
- principal repayment
- interest payment
- manual journal entry
- reclassification and closing entry

## 4. Registration modes
### 4.1 Operational registration
The user captures a business event and the system generates the accounting effect.

Examples:
- register a sale and automatically affect revenue, receivables, taxes, and inventory cost;
- register a supplier payment and automatically reduce cash and accounts payable;
- register payroll and automatically affect expense, liabilities, and cash.

### 4.2 Accounting registration
The user enters a journal directly for:
- accruals;
- reclassifications;
- depreciation;
- end-of-period adjustments;
- corrections not generated from an operational document.

## 5. Posting logic
Each movement should pass through these states:
1. Draft
2. Approved
3. Posted
4. Reversed or adjusted if needed

Posting rules:
- every posted movement must be balanced;
- every movement line must map to the normalized catalog;
- posting date and document date must both be stored;
- closed periods must reject direct edits;
- reversals must preserve full audit trace.

## 6. Native relationships with the rest of the solution
### 6.1 Relationship with statements
Posted movements must roll into:
- daily account balances;
- monthly or yearly statements;
- historical periods for analysis.

### 6.2 Relationship with indicators
Indicators should be traceable back to movement origin where relevant:
- receivable days from sales and collection movements;
- payable days from purchases and supplier payments;
- inventory days from stock entries and exits;
- cash cycle from operational cash movement timing.

### 6.3 Relationship with feasibility
Historical movements can feed planning assumptions:
- collection patterns for cash budget timing;
- payment behavior for supplier outflow timing;
- sales seasonality for forecast shaping;
- variable cost behavior for margin sensitivity.

### 6.4 Relationship with reports
The executive report should allow the analyst to explain not only what changed, but
what movement categories caused the change.

## 7. Required screens
### Movements list
- filters by date, type, status, counterparty, amount, and source
- bulk import
- export and reconciliation status

### Movement form
- header with date, document, counterparty, currency, and movement type
- line detail
- attachment area
- approval and posting actions

### Reconciliation view
- cash reconciliation
- customer reconciliation
- supplier reconciliation
- inventory reconciliation
- unposted and exception queue

## 8. Controls and auditability
The movement subsystem should support:
- maker-checker approval;
- immutable posting log;
- document attachment and reference preservation;
- reason for reversal or manual adjustment;
- user, timestamp, and source traceability for every movement.

## 9. Design rules
- A movement should never disappear after posting.
- A balance should always be explainable through its movement history or imported base.
- Manual entries should be exceptional, not the main operating path.
- The system should clearly identify whether a report was generated from statements, movements, or a hybrid financial base.

## 10. Minimum MVP scope
For an MVP, movement support can start with:
- sales
- collections
- purchases
- supplier payments
- manual journals
- loan movements

This is enough to support cash visibility, receivables, payables, leverage, and the
core analytical flows of the proposed solution.
