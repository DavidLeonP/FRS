# REST API Design

## 1. API principles
- Base path: `/api/v1`
- Default format: `application/json`
- Authentication: HTTP Basic Authentication
- Encoding: UTF-8
- Dates: ISO 8601 where possible
- Money values: decimal strings in JSON to avoid floating-point ambiguity

## 2. Authentication model
### 2.1 Basic Authentication
Every protected request must include:

```http
Authorization: Basic base64(username:password)
```

The API validates credentials against the users table and role assignments.

### 2.2 Security constraints
- Basic Auth must only operate over HTTPS.
- Credentials must be stored server-side as password hashes, never reversibly.
- The API should set `Cache-Control: no-store` on sensitive responses.
- Logout in Basic Auth is limited; the UI should provide a forced 401 flow and advise closing the browser session if needed.

### 2.3 Authorization
After authentication, each request is checked against roles such as:
- accountant
- treasury
- analyst
- manager
- administrator

## 3. Standard response shape
### Success
```json
{
  "success": true,
  "data": {},
  "meta": {
    "request_id": "req_123",
    "timestamp": "2026-05-25T18:00:00Z"
  }
}
```

### Error
```json
{
  "success": false,
  "error": {
    "code": "validation_error",
    "message": "Posting date cannot belong to a closed period.",
    "details": {}
  },
  "meta": {
    "request_id": "req_123",
    "timestamp": "2026-05-25T18:00:00Z"
  }
}
```

## 4. Resource groups
### 4.1 Authentication and profile
- `GET /auth/me`
- `GET /users`
- `POST /users`
- `PUT /users/{id}`

### 4.2 Organizations and analysis cases
- `GET /organizations`
- `POST /organizations`
- `GET /organizations/{id}`
- `GET /analysis-cases`
- `POST /analysis-cases`
- `GET /analysis-cases/{id}`

### 4.3 Periods and statements
- `GET /analysis-cases/{id}/periods`
- `POST /analysis-cases/{id}/periods`
- `GET /periods/{id}/statements`
- `POST /periods/{id}/statements/import`
- `GET /statements/{id}`
- `GET /statements/{id}/lines`

### 4.4 Account mapping
- `GET /account-catalog`
- `GET /mapping-templates`
- `POST /mapping-templates`
- `POST /statements/{id}/map`

### 4.5 Movements
- `GET /analysis-cases/{id}/movements`
- `POST /analysis-cases/{id}/movements`
- `GET /movements/{id}`
- `PUT /movements/{id}`
- `POST /movements/{id}/approve`
- `POST /movements/{id}/post`
- `POST /movements/{id}/reverse`
- `GET /movements/{id}/lines`

### 4.6 Reconciliation
- `GET /analysis-cases/{id}/reconciliations/cash`
- `GET /analysis-cases/{id}/reconciliations/customers`
- `GET /analysis-cases/{id}/reconciliations/suppliers`
- `GET /analysis-cases/{id}/reconciliations/inventory`

### 4.7 Scenarios and assumptions
- `GET /analysis-cases/{id}/scenarios`
- `POST /analysis-cases/{id}/scenarios`
- `GET /scenarios/{id}`
- `POST /scenarios/{id}/assumptions`
- `GET /scenarios/{id}/assumptions`
- `POST /scenarios/{id}/seed-from-history`

### 4.8 Analytics
- `POST /analysis-cases/{id}/analytics/historical/run`
- `GET /analysis-cases/{id}/analytics/vertical`
- `GET /analysis-cases/{id}/analytics/horizontal`
- `GET /analysis-cases/{id}/analytics/ratios`
- `GET /analysis-cases/{id}/analytics/dupont`
- `GET /analysis-cases/{id}/analytics/cash-cycle`
- `GET /analysis-cases/{id}/analytics/drilldown`

### 4.9 Feasibility and valuation
- `POST /scenarios/{id}/forecast/run`
- `GET /scenarios/{id}/forecast`
- `GET /scenarios/{id}/cash-budget`
- `GET /scenarios/{id}/proforma/income-statement`
- `GET /scenarios/{id}/proforma/balance-sheet`
- `GET /scenarios/{id}/valuation`
- `GET /analysis-cases/{id}/scenario-comparison`

### 4.10 Findings and reports
- `GET /analysis-cases/{id}/findings`
- `GET /findings/{id}`
- `PUT /findings/{id}`
- `POST /analysis-cases/{id}/reports`
- `GET /analysis-cases/{id}/reports`
- `GET /reports/{id}`
- `GET /reports/{id}/download/pdf`
- `GET /reports/{id}/download/xlsx`

## 5. Example endpoints
### Create movement
`POST /api/v1/analysis-cases/{id}/movements`

```json
{
  "movement_type": "sale",
  "document_number": "FAC-00124",
  "document_date": "2026-05-25",
  "posting_date": "2026-05-25",
  "counterparty_id": 1001,
  "currency": "USD",
  "lines": [
    {
      "normalized_account_code": "110101",
      "debit_amount": "1200.00",
      "credit_amount": "0.00"
    },
    {
      "normalized_account_code": "410101",
      "debit_amount": "0.00",
      "credit_amount": "1200.00"
    }
  ]
}
```

### Run historical analytics
`POST /api/v1/analysis-cases/{id}/analytics/historical/run`

```json
{
  "period_from": "2024-01-01",
  "period_to": "2025-12-31",
  "include_movements": true,
  "rebuild_balances": true
}
```

### Create report
`POST /api/v1/analysis-cases/{id}/reports`

```json
{
  "report_type": "executive_financial_report",
  "scenario_id": 12,
  "include_annexes": true,
  "include_movement_summary": true
}
```

## 6. HTTP status usage
- `200` successful read or action
- `201` created
- `400` invalid request payload
- `401` authentication required or invalid credentials
- `403` authenticated but not allowed
- `404` not found
- `409` conflict, such as posting a reversed movement
- `422` business validation failure
- `500` unexpected server error

## 7. API sequencing recommendations
For consistency, the frontend should follow this order for movement processing:
1. create movement
2. validate and review
3. approve
4. post
5. refresh balances and analytics

For report generation:
1. ensure no blocking validation issues
2. run analytics or forecast
3. review findings
4. request report generation
5. download generated files
