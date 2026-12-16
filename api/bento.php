<?php

declare(strict_types=1);

namespace Portfolio;

require_once __DIR__ . '/../lib/http.php';
require_once __DIR__ . '/../lib/database.php';
require_once __DIR__ . '/../lib/bento.php';

runApi(static function (): void {
    $method = requestMethod('GET', 'POST', 'PUT', 'DELETE');

    if ($method === 'GET') {
        $includeHidden = isset($_GET['scope']) && $_GET['scope'] === 'all';
        if ($includeHidden) {
            requireAdmin();
        }
        $db = database();

        if (isset($_GET['id'])) {
            $item = findBentoItem($db, requestId(), $includeHidden);
            if ($item === null) {
                throw new ApiError('Item not found.', 404);
            }
            respond(200, ['data' => $item]);
        }

        $section = isset($_GET['section']) && is_string($_GET['section']) ? $_GET['section'] : null;
        respond(200, ['data' => listBentoItems($db, $includeHidden, $section)]);
    }

    requireAdmin();
    $db = database();

    if ($method === 'POST') {
        $item = createBentoItem($db, bentoInput(requestJson()));
        respond(201, ['data' => $item]);
    }

    $id = requestId();
    if ($method === 'PUT') {
        $item = updateBentoItem($db, $id, bentoInput(requestJson()));
        if ($item === null) {
            throw new ApiError('Item not found.', 404);
        }
        respond(200, ['data' => $item]);
    }

    if (!deleteBentoItem($db, $id)) {
        throw new ApiError('Item not found.', 404);
    }
    respond(204);
});
