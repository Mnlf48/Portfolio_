<?php

declare(strict_types=1);

namespace Portfolio;

final class ApiError extends \RuntimeException
{
}

function respond(int $status, mixed $data = null): never
{
    http_response_code($status);
    if ($status !== 204) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
    exit;
}

function runApi(callable $handler): never
{
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');

    try {
        $handler();
        throw new \LogicException('API handler did not send a response.');
    } catch (ApiError $error) {
        respond($error->getCode(), ['error' => ['message' => $error->getMessage()]]);
    } catch (\Throwable $error) {
        error_log(sprintf('[portfolio] %s (%s)', get_class($error), $error->getCode()));
        respond(503, ['error' => ['message' => 'The portfolio service is temporarily unavailable.']]);
    }
}

function requestMethod(string ...$allowed): string
{
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    if (!in_array($method, $allowed, true)) {
        header('Allow: ' . implode(', ', $allowed));
        throw new ApiError('This HTTP method is unsupported.', 405);
    }
    return $method;
}

require_once __DIR__ . '/auth.php';

function requireAdminSession(): array
{
    $session = authenticateRequest(database());
    if ($session === null) {
        header('WWW-Authenticate: Bearer realm="Portfolio"');
        throw new ApiError('Please sign in to access admin features.', 401);
    }

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($session['via'] === 'cookie' && in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
        $csrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!is_string($session['csrf_token']) || $csrf === '' || !hash_equals($session['csrf_token'], $csrf)) {
            throw new ApiError('Invalid or missing CSRF token. Refresh and try again.', 403);
        }
    }

    return $session;
}

function requireAdmin(): void
{
    requireAdminSession();
}

function requestId(): ?int
{
    if (!array_key_exists('id', $_GET)) {
        return null;
    }

    $id = filter_var($_GET['id'], FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 2147483647],
    ]);
    if ($id === false) {
        throw new ApiError('id must be a positive integer.', 400);
    }
    return $id;
}

function requestJson(): \stdClass
{
    $contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '', 2)[0]));
    if ($contentType !== 'application/json') {
        throw new ApiError('Send an application/json request body.', 415);
    }

    $maxBytes = 96 * 1024;
    $body = file_get_contents('php://input', false, null, 0, $maxBytes + 1);
    if ($body === false) {
        throw new ApiError('The request body could not be read.', 400);
    }
    if (strlen($body) > $maxBytes) {
        throw new ApiError('The request body exceeds 96 KB.', 413);
    }

    try {
        $object = json_decode($body, false, 16, JSON_THROW_ON_ERROR);
    } catch (\JsonException) {
        throw new ApiError('Send a valid JSON object.', 400);
    }
    if (!$object instanceof \stdClass) {
        throw new ApiError('Send a valid JSON object.', 400);
    }
    return $object;
}
