<?php

declare(strict_types=1);

use App\Http\Request;

$router->add('GET', '/api/v1/health', $healthController);
$router->add('GET', '/api/v1/auth/me', [$authController, 'me'], [$basicAuth]);
$router->add('GET', '/api/v1/account-catalog', [$accountCatalogController, 'index'], [$basicAuth]);
$router->add('POST', '/api/v1/account-catalog', [$accountCatalogController, 'store'], [$basicAuth]);
$router->add('GET', '/api/v1/analysis-cases', [$analysisCaseController, 'index'], [$basicAuth]);
$router->add('GET', '/api/v1/analysis-cases/{id}/periods', [$periodController, 'index'], [$basicAuth]);
$router->add('POST', '/api/v1/analysis-cases/{id}/periods/ensure', [$periodController, 'ensure'], [$basicAuth]);
$router->add('POST', '/api/v1/periods/{periodId}/close', [$periodController, 'close'], [$basicAuth]);
$router->add('POST', '/api/v1/periods/{periodId}/reopen', [$periodController, 'reopen'], [$basicAuth]);
$router->add('GET', '/api/v1/analysis-cases/{id}/journal-entries', [$journalEntryController, 'index'], [$basicAuth]);
$router->add('POST', '/api/v1/analysis-cases/{id}/journal-entries', [$journalEntryController, 'store'], [$basicAuth]);
$router->add('GET', '/api/v1/journal-entries/{entryId}', [$journalEntryController, 'show'], [$basicAuth]);
$router->add('POST', '/api/v1/journal-entries/{entryId}/approve', [$journalEntryController, 'approve'], [$basicAuth]);
$router->add('POST', '/api/v1/journal-entries/{entryId}/post', [$journalEntryController, 'post'], [$basicAuth]);
$router->add('POST', '/api/v1/journal-entries/{entryId}/cancel', [$journalEntryController, 'cancel'], [$basicAuth]);
$router->add('POST', '/api/v1/journal-entries/{entryId}/reverse', [$journalEntryController, 'reverse'], [$basicAuth]);
$router->add('GET', '/api/v1/analysis-cases/{id}/journal-book', [$journalEntryController, 'journalBook'], [$basicAuth]);
$router->add('GET', '/api/v1/analysis-cases/{id}/trial-balance', [$journalEntryController, 'trialBalance'], [$basicAuth]);
$router->add('GET', '/api/v1/analysis-cases/{id}/movements', [$movementController, 'index'], [$basicAuth]);
$router->add('POST', '/api/v1/analysis-cases/{id}/movements', [$movementController, 'store'], [$basicAuth]);
$router->add('POST', '/api/v1/movements/{movementId}/approve', [$movementController, 'approve'], [$basicAuth]);
$router->add('POST', '/api/v1/movements/{movementId}/post', [$movementController, 'post'], [$basicAuth]);
$router->add('POST', '/api/v1/movements/{movementId}/cancel', [$movementController, 'cancel'], [$basicAuth]);
$router->add('POST', '/api/v1/movements/{movementId}/reverse', [$movementController, 'reverse'], [$basicAuth]);
