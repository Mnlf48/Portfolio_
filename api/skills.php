<?php

declare(strict_types=1);

namespace Portfolio;

require_once __DIR__ . '/../lib/http.php';
require_once __DIR__ . '/../lib/database.php';
require_once __DIR__ . '/../lib/skills.php';

runApi(static function (): void {
    $method = requestMethod('GET', 'POST', 'PUT', 'DELETE');

    if ($method === 'GET') {
        $includeHidden = isset($_GET['scope']) && $_GET['scope'] === 'all';
        if ($includeHidden) {
            requireAdmin();
        }
        $db = database();

        if (isset($_GET['id'])) {
            $skill = findSkill($db, requestId(), $includeHidden);
            if ($skill === null) {
                throw new ApiError('Skill not found.', 404);
            }
            respond(200, ['data' => $skill]);
        }

        respond(200, ['data' => listSkills($db, $includeHidden)]);
    }

    requireAdmin();
    $db = database();

    if ($method === 'POST') {
        $skill = createSkill($db, skillInput(requestJson()));
        respond(201, ['data' => $skill]);
    }

    $id = requestId();
    if ($method === 'PUT') {
        $skill = updateSkill($db, $id, skillInput(requestJson()));
        if ($skill === null) {
            throw new ApiError('Skill not found.', 404);
        }
        respond(200, ['data' => $skill]);
    }

    if (!deleteSkill($db, $id)) {
        throw new ApiError('Skill not found.', 404);
    }
    respond(204);
});
