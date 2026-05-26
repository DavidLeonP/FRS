# Recommendation Engine Rules

## 1. Purpose
The rule engine converts metrics and trends into explainable findings and recommended actions. It should be deterministic first, and later expandable with analyst feedback or machine learning.

## 2. Rule structure
Each rule should include:
- `rule_id`
- `dimension`
- `trigger_condition`
- `severity`
- `finding_template`
- `recommendation_template`
- `required_metrics`
- `exception_logic`

## 3. Rule categories
### 3.1 Liquidity rules
Rule example:
- Trigger: current ratio declines versus prior period and quick ratio remains below analyst threshold.
- Finding: short-term liquidity coverage is deteriorating.
- Recommendation: review collections, inventory policy, and near-term obligations.

Rule example:
- Trigger: working capital becomes negative.
- Finding: operating liquidity buffer is exhausted.
- Recommendation: activate cash preservation plan and short-term funding review.

### 3.2 Working capital rules
Rule example:
- Trigger: receivable days increase while revenue does not accelerate proportionally.
- Finding: sales are converting into cash more slowly.
- Recommendation: tighten credit approval and follow-up collections.

Rule example:
- Trigger: inventory days increase materially across consecutive periods.
- Finding: capital is being trapped in stock.
- Recommendation: review demand forecast, replenishment policy, and obsolete inventory risk.

### 3.3 Leverage rules
Rule example:
- Trigger: debt ratio rises and interest coverage falls.
- Finding: financial leverage is increasing while debt service capacity weakens.
- Recommendation: evaluate debt restructuring, refinancing, or operating margin improvement plan.

Rule example:
- Trigger: long-term debt grows faster than asset productivity.
- Finding: the company is funding growth with debt but not yet converting it into efficient asset use.
- Recommendation: test investment payback and CAPEX discipline.

### 3.4 Profitability rules
Rule example:
- Trigger: gross margin falls while sales stay flat or rise.
- Finding: direct cost pressure is eroding core profitability.
- Recommendation: review pricing, sourcing, productivity, or product mix.

Rule example:
- Trigger: operating margin falls while gross margin remains stable.
- Finding: operating overhead is consuming performance.
- Recommendation: review administrative and selling expense structure.

Rule example:
- Trigger: net margin falls due to higher financing expense.
- Finding: financing structure is diluting shareholder return.
- Recommendation: evaluate debt mix, refinancing cost, and cash generation capacity.

### 3.5 Dupont rules
Rule example:
- Trigger: ROE improves only because equity multiplier rises while margin and turnover do not improve.
- Finding: shareholder return is being lifted by leverage, not by stronger operations.
- Recommendation: qualify the result as fragile and monitor debt burden closely.

### 3.6 Feasibility rules
Rule example:
- Trigger: NPV is negative in base scenario.
- Finding: the project destroys value at the selected discount rate.
- Recommendation: reject, redesign, or require stronger commercial and cost assumptions.

Rule example:
- Trigger: IRR is below hurdle rate.
- Finding: project return does not compensate for capital cost or risk.
- Recommendation: do not approve unless strategic reasons justify it and mitigation actions exist.

Rule example:
- Trigger: break-even volume exceeds realistic production or sales capacity.
- Finding: the operating model is not self-sustaining under current assumptions.
- Recommendation: revise scale, pricing, mix, or fixed cost structure.

Rule example:
- Trigger: cash budget shows repeated deficits across early periods.
- Finding: the project requires sustained external funding before stabilization.
- Recommendation: secure funding upfront and define liquidity covenants or milestone gates.

### 3.7 Movement-aware rules
Rule example:
- Trigger: cash balance deteriorates and the largest outflow category is supplier payments or debt service.
- Finding: short-term cash pressure is being driven by concentrated movement outflows.
- Recommendation: renegotiate payment terms, reschedule debt service, or tighten treasury controls.

Rule example:
- Trigger: receivable days increase and collection movements are consistently delayed beyond policy.
- Finding: customer behavior is diverging from credit assumptions.
- Recommendation: revise collection policy and rebase cash forecast with actual collection lag.

Rule example:
- Trigger: manual journal entries represent an unusually high share of posted movements.
- Finding: the financial model depends excessively on non-operational adjustments.
- Recommendation: review process automation, controls, and operational posting coverage.

## 4. Severity model
- `critical`: immediate threat to solvency, feasibility, or funding continuity
- `high`: serious deterioration or value destruction risk
- `medium`: manageable issue requiring active intervention
- `low`: monitor, but not yet structurally damaging

## 5. Recommendation formatting rules
- Recommendations must be action-oriented.
- Recommendations must name the business lever involved: price, volume, cost, financing, or working capital.
- Recommendations must state whether the action is short-term, medium-term, or strategic.
- Recommendations must identify the metric that should improve if the action works.

## 6. Rule execution order
1. Validate required metrics exist.
2. Evaluate trigger conditions.
3. Suppress duplicated findings with the same root cause.
4. Rank findings by severity.
5. Group findings by financial dimension.
6. Add movement-driver evidence when available.
7. Build final report narrative from grouped findings.

## 7. Analyst override policy
- Analysts may reword the recommendation.
- Analysts may downgrade or upgrade severity with justification.
- Original system output must remain visible in audit history.
