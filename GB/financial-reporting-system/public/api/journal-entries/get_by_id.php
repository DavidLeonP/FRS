<?php

declare(strict_types=1);

require dirname(__DIR__, 3) . '/backend/api_runtime.php';

api_run(['GET'], function () {
    api_require_auth_user();
    $services = api_services();
    $entryId = api_required_int_query('entry_id');
    $entry = $services['journalEntries']->find($entryId);

    if ($entry === null) {
        api_error('Journal entry not found.', 404, 'not_found');
    }

    return api_result($entry, 'Journal entry loaded successfully.');
});
