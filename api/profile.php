<?php

declare(strict_types=1);

namespace Portfolio;

require_once __DIR__ . '/../lib/http.php';
require_once __DIR__ . '/../lib/database.php';
require_once __DIR__ . '/../lib/profile.php';

runApi(static function (): void {
    $method = requestMethod('GET', 'PUT');
    $db = database();

    if ($method === 'GET') {
        respond(200, ['data' => getSiteProfile($db)]);
    }

    requireAdmin();
    $existing = getSiteProfile($db);
    $fields = siteProfileInput(requestJson(), $existing);
    respond(200, ['data' => updateSiteProfile($db, $fields)]);
});
