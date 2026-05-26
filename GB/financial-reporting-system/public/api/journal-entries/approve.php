<?php

declare(strict_types=1);

require dirname(__DIR__, 3) . '/backend/api_runtime.php';

api_run(['POST'], function () {
    $user = api_require_auth_user();
    $services = api_services();
    $entryId = api_required_int_query('entry_id');

    return api_result(
        $services['journalEntries']->approve($entryId, $user),
        'Journal entry approved successfully.'
    );
});
