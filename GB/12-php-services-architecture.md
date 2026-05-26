# PHP Services Architecture

## 1. Objective
Define how the REST backend should be structured in PHP so that transactional integrity,
financial logic, and report generation remain maintainable.

## 2. Recommended backend structure
```text
backend/
  public/
    index.php
  src/
    Http/
      Controllers/
      Middleware/
      Requests/
      Responses/
    Application/
      UseCases/
      DTO/
      Services/
    Domain/
      Entities/
      ValueObjects/
      Rules/
      Calculators/
      Policies/
    Infrastructure/
      Persistence/
        PDO/
        Repositories/
      Reporting/
      Files/
      Clock/
      Logging/
  config/
    app.php
    database.php
    auth.php
    routes.php
  storage/
    logs/
    reports/
    uploads/
  vendor/
```

## 3. Request lifecycle
```mermaid
sequenceDiagram
    participant Client as HTMLClient
    participant Router as PHPRouter
    participant Auth as BasicAuthMiddleware
    participant Controller as Controller
    participant Service as ApplicationService
    participant Domain as DomainRules
    participant DB as Database

    Client->>Router: HTTP request
    Router->>Auth: validate Authorization header
    Auth->>Controller: authenticated request
    Controller->>Service: DTO command/query
    Service->>Domain: execute business logic
    Domain->>DB: persist or read state
    DB-->>Domain: results
    Domain-->>Service: domain result
    Service-->>Controller: response model
    Controller-->>Client: JSON response
```

## 4. Core backend modules
### 4.1 Authentication middleware
Responsibilities:
- read Basic Auth credentials;
- validate user existence and password hash;
- attach authenticated user context to the request;
- reject unauthorized requests with `401`.

### 4.2 Movement service
Responsibilities:
- create movements;
- validate journal balance;
- approve and post movements;
- reverse posted movements;
- generate audit records.

### 4.3 Posting service
Responsibilities:
- transform operational events into accounting entries;
- enforce chart-of-account mapping;
- update derived balances by period;
- prevent invalid posting into closed periods.

### 4.4 Statement builder service
Responsibilities:
- build financial statements from posted balances;
- merge imported opening balances and movement-derived activity where applicable;
- expose statement snapshots to analytics and reporting.

### 4.5 Analysis service
Responsibilities:
- execute vertical and horizontal analysis;
- calculate ratios, cycles, and Dupont;
- generate movement-aware evidence for findings.

### 4.6 Planning service
Responsibilities:
- persist scenarios and assumptions;
- seed assumptions from historical movement patterns;
- generate projected statements and cash budgets;
- calculate feasibility and valuation results.

### 4.7 Report service
Responsibilities:
- assemble report data;
- render report templates;
- export files;
- version reports and store traceability metadata.

## 5. Suggested PHP routing pattern
Use a front controller in `public/index.php` and route requests by method and path.

Example:
```php
$router->get('/api/v1/auth/me', [AuthController::class, 'me']);
$router->post('/api/v1/analysis-cases/{id}/movements', [MovementController::class, 'create']);
$router->post('/api/v1/movements/{id}/post', [MovementController::class, 'post']);
$router->get('/api/v1/analysis-cases/{id}/analytics/ratios', [AnalyticsController::class, 'ratios']);
```

## 6. Persistence strategy
Recommended persistence pattern:
- repositories isolate SQL access;
- transactions are used for posting, reversal, reconciliation, and report version creation;
- read-heavy analytics can use optimized SQL views if needed later.

Critical operations that should run inside database transactions:
- movement creation with lines;
- movement posting;
- movement reversal;
- statement import with lines;
- report version creation after successful export generation.

## 7. Error handling
Backend should centralize exception mapping:
- validation exceptions to `422`
- authentication failures to `401`
- authorization failures to `403`
- not found to `404`
- domain conflicts to `409`
- unhandled exceptions to `500`

The API should never expose stack traces in production.

## 8. Password and user handling
Even though transport auth is Basic Auth, user passwords should be stored with:
- `password_hash()` using a strong modern algorithm supported by PHP;
- no plaintext credential persistence;
- no credential echo in application logs.

## 9. Service boundaries for v1
The recommended v1 is a modular monolith:
- one PHP codebase;
- one database;
- separate modules by directory and service boundaries;
- no microservices yet.

This keeps accounting consistency easier than splitting posting, analytics, and reporting too early.
