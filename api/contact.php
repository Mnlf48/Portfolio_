<?php

declare(strict_types=1);

namespace Portfolio;

require_once __DIR__ . '/../lib/http.php';
require_once __DIR__ . '/../lib/database.php';
require_once __DIR__ . '/../lib/contact.php';

runApi(static function (): void {
    $resource = $_GET['resource'] ?? 'messages';
    if (!in_array($resource, ['messages', 'info'], true)) {
        throw new ApiError('Use messages or info for resource.', 400);
    }

    if ($resource === 'info') {
        $method = requestMethod('GET', 'PUT');
        if ($method === 'GET') {
            respond(200, ['data' => getContactInfo(database())]);
        }
        requireAdmin();
        respond(200, ['data' => updateContactInfo(database(), requestJson())]);
    }

    $method = requestMethod('GET', 'POST', 'PUT', 'DELETE');
    $id = requestId();

    if ($method === 'POST') {
        if ($id !== null) {
            throw new ApiError('Omit id when submitting a contact message.', 400);
        }
        respond(201, ['data' => createMessage(database(), requestJson())]);
    }

    requireAdmin();

    if ($method === 'GET') {
        $db = database();
        if ($id === null) {
            respond(200, ['data' => listMessages($db)]);
        }
        $message = findMessage($db, $id);
        if ($message === null) {
            throw new ApiError('Contact message not found.', 404);
        }
        respond(200, ['data' => $message]);
    }

    if ($id === null) {
        throw new ApiError('Specify the message id.', 400);
    }

    if ($method === 'PUT') {
        $updated = updateMessage(database(), $id, requestJson());
        if ($updated === null) {
            throw new ApiError('Contact message not found.', 404);
        }
        respond(200, ['data' => $updated]);
    }

    if (!deleteMessage(database(), $id)) {
        throw new ApiError('Contact message not found.', 404);
    }
    respond(204);
});
