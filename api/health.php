<?php

declare(strict_types=1);

namespace Portfolio;

use PDO;

require_once __DIR__ . '/../lib/http.php';
require_once __DIR__ . '/../lib/database.php';

runApi(static function (): void {
    requestMethod('GET');
    $db = database();
    $db->query('SELECT 1')->fetchColumn();
    respond(200, [
        'data' => [
            'status' => 'ok',
            'database' => 'connected',
            'driver' => $db->getAttribute(PDO::ATTR_DRIVER_NAME),
        ],
    ]);
});
