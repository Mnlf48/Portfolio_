<?php

declare(strict_types=1);

namespace Portfolio;

require_once __DIR__ . '/../lib/http.php';
require_once __DIR__ . '/../lib/database.php';
require_once __DIR__ . '/../lib/projects.php';

runApi(static function (): void {
    $method = requestMethod('GET', 'POST', 'PUT', 'DELETE');
    $scope = $_GET['scope'] ?? 'published';
    if (!in_array($scope, ['published', 'all'], true)) {
        throw new ApiError('Use published or all for scope.', 400);
    }

    $includeDrafts = $scope === 'all';
    if ($method !== 'GET' || $includeDrafts) {
        requireAdmin();
    }

    $id = requestId();
    if ($method === 'POST') {
        if ($id !== null) {
            throw new ApiError('Omit id when creating a project.', 400);
        }
        $fields = projectInput(requestJson());
        respond(201, ['data' => createProject(database(), $fields)]);
    }

    if ($method === 'GET') {
        $database = database();
        if ($id === null) {
            respond(200, ['data' => listProjects($database, $includeDrafts)]);
        }
        $project = findProject($database, $id, $includeDrafts);
        if ($project === null) {
            throw new ApiError('Project not found.', 404);
        }
        respond(200, ['data' => $project]);
    }

    if ($id === null) {
        throw new ApiError('Specify the project id.', 400);
    }
    if ($method === 'PUT') {
        $fields = projectInput(requestJson());
        $project = updateProject(database(), $id, $fields);
        if ($project === null) {
            throw new ApiError('Project not found.', 404);
        }
        respond(200, ['data' => $project]);
    }

    if (!deleteProject(database(), $id)) {
        throw new ApiError('Project not found.', 404);
    }
    respond(204);
});
