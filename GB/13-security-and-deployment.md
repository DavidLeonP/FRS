# Security And Deployment

## 1. Security baseline
Because the solution uses HTTP Basic Authentication, transport and operational controls are mandatory.

## 2. Mandatory security controls
- HTTPS only in every environment beyond localhost.
- HSTS enabled in production.
- TLS certificates managed and renewed automatically.
- Passwords stored as hashes only.
- Audit logging for movement posting, reversal, approvals, and report generation.
- Access by role and operation.
- Attachments stored outside the public document root.

## 3. Basic Auth implications
Basic Auth is acceptable for this design only if:
- the application is same-origin;
- credentials always travel through HTTPS;
- credentials are not embedded in URLs;
- the browser or client is not forced into insecure persistence patterns.

Known limitations:
- weak logout semantics;
- credentials are transmitted on every request;
- poor fit for third-party browser clients without TLS discipline.

## 4. Deployment architecture
```mermaid
flowchart TD
    user[BrowserUser] --> tls[HTTPSReverseProxy]
    tls --> web[ApacheOrNginx]
    web --> php[PHPFPM]
    php --> db[(MySQL_MariaDB)]
    php --> files[PrivateStorage]
```

## 5. Environment separation
Recommended environments:
- local
- testing
- staging
- production

Each environment should isolate:
- database;
- uploaded documents;
- generated reports;
- credentials and secrets.

## 6. Environment configuration
Typical environment variables:
- `APP_ENV`
- `APP_DEBUG`
- `APP_URL`
- `DB_HOST`
- `DB_PORT`
- `DB_NAME`
- `DB_USER`
- `DB_PASSWORD`
- `REPORT_STORAGE_PATH`
- `BASIC_AUTH_REALM`

## 7. Production recommendations
- serve frontend and API from the same domain and same HTTPS origin;
- put a reverse proxy in front of PHP-FPM;
- disable directory listing;
- set upload size limits;
- rotate logs;
- back up database and report storage;
- protect storage and config folders from public access.

## 8. Logout recommendation
Because Basic Auth does not provide a clean server-side logout, the recommended v1 behavior is:
- expose a logout button that calls an endpoint returning `401`;
- clear client-side context;
- inform the user that closing the browser or tab may be required to fully clear cached credentials, depending on browser behavior.

## 9. Deployment unit recommendation
The simplest deployable unit is:
- one repository;
- one PHP application;
- one public web root;
- one MySQL database;
- one private storage path.

This aligns with the modular monolith recommendation and reduces operational complexity for v1.
