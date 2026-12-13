<?php

declare(strict_types=1);

namespace Portfolio;

use PDO;

const SESSION_COOKIE_NAME = 'portfolio_session';
const SESSION_TTL_SECONDS = 604800; // 7 days

function isProductionLocked(): bool
{
    return (bool) (getenv('VERCEL') || getenv('VERCEL_ENV') || getenv('PORTFOLIO_REQUIRE_REMOTE_DB') === '1');
}

function isHttpsRequest(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    return strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

function setSessionCookie(string $value, int $expiresAt): void
{
    if (headers_sent()) {
        return;
    }
    setcookie(SESSION_COOKIE_NAME, $value, [
        'expires' => $expiresAt,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => isHttpsRequest(),
    ]);
}

function validateUsername(mixed $value): string
{
    if (!is_string($value)) {
        throw new ApiError('Username is required.', 422);
    }
    $username = trim($value);
    if (!preg_match('/^[A-Za-z0-9_.-]{3,60}$/', $username)) {
        throw new ApiError('Username must be 3–60 characters using letters, numbers, dots, underscores, or hyphens.', 422);
    }
    return $username;
}

function validatePassword(mixed $value, string $label = 'Password'): string
{
    if (!is_string($value) || strlen($value) < 8 || strlen($value) > 200 || str_contains($value, "\0")) {
        throw new ApiError("$label must be between 8 and 200 characters.", 422);
    }
    return $value;
}

function hasAdminUsers(PDO $database): bool
{
    return (bool) $database->query('SELECT 1 FROM admin_users LIMIT 1')->fetchColumn();
}

function syncEnvAdminUser(PDO $database): void
{
    if (hasAdminUsers($database)) {
        return;
    }
    $envPassword = getenv('PORTFOLIO_ADMIN_PASSWORD');
    if ($envPassword === false || strlen($envPassword) < 8) {
        return;
    }
    $envUser = getenv('PORTFOLIO_ADMIN_USER');
    $username = ($envUser !== false && preg_match('/^[A-Za-z0-9_.-]{3,60}$/', trim($envUser)))
        ? trim($envUser)
        : 'admin';

    $insert = $database->prepare(
        'INSERT INTO admin_users (username, password_hash, created_at) VALUES (:username, :password_hash, :created_at)'
    );
    $insert->execute([
        'username' => $username,
        'password_hash' => password_hash($envPassword, PASSWORD_DEFAULT),
        'created_at' => gmdate('c'),
    ]);
}

function createInitialAdmin(PDO $database, mixed $usernameInput, mixed $passwordInput): array
{
    syncEnvAdminUser($database);
    if (hasAdminUsers($database)) {
        throw new ApiError('An admin account already exists. Sign in instead.', 409);
    }
    if (isProductionLocked()) {
        throw new ApiError('Initial setup via browser is disabled in production. Set PORTFOLIO_ADMIN_PASSWORD in environment variables.', 403);
    }

    $username = validateUsername($usernameInput);
    $password = validatePassword($passwordInput);

    $insert = $database->prepare(
        'INSERT INTO admin_users (username, password_hash, created_at) VALUES (:username, :password_hash, :created_at)'
    );
    $insert->execute([
        'username' => $username,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'created_at' => gmdate('c'),
    ]);

    $isPostgres = $database->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql';
    $userId = (int) ($isPostgres
        ? $database->query('SELECT id FROM admin_users ORDER BY id DESC LIMIT 1')->fetchColumn()
        : $database->lastInsertId());

    return ['id' => $userId, 'username' => $username];
}

function verifyAdminCredentials(PDO $database, mixed $usernameInput, mixed $passwordInput): array
{
    syncEnvAdminUser($database);
    $username = trim((string) (is_string($usernameInput) ? $usernameInput : ''));
    $password = is_string($passwordInput) ? $passwordInput : '';
    if ($username === '' || $password === '') {
        throw new ApiError('Enter both username and password.', 422);
    }

    $query = $database->prepare('SELECT id, username, password_hash FROM admin_users WHERE username = :username');
    $query->execute(['username' => $username]);
    $user = $query->fetch();

    if ($user !== false && password_verify($password, $user['password_hash'])) {
        return ['id' => (int) $user['id'], 'username' => $user['username']];
    }

    // Also allow production env credentials if overridden in environment variables.
    $envPassword = getenv('PORTFOLIO_ADMIN_PASSWORD');
    if ($envPassword !== false && $envPassword !== '') {
        $envUser = getenv('PORTFOLIO_ADMIN_USER') ?: 'admin';
        if (hash_equals($envUser, $username) && hash_equals($envPassword, $password)) {
            $fallback = $database->query('SELECT id, username FROM admin_users ORDER BY id ASC LIMIT 1')->fetch();
            if ($fallback !== false) {
                return ['id' => (int) $fallback['id'], 'username' => $fallback['username']];
            }
        }
    }

    throw new ApiError('Invalid username or password.', 401);
}

function createAdminSession(PDO $database, array $user): array
{
    $cleanup = $database->prepare('DELETE FROM admin_sessions WHERE expires_at < :now');
    $cleanup->execute(['now' => gmdate('c')]);

    $rawToken = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $rawToken);
    $csrfToken = bin2hex(random_bytes(32));
    $expiresTimestamp = time() + SESSION_TTL_SECONDS;
    $expiresAt = gmdate('c', $expiresTimestamp);

    $insert = $database->prepare(
        'INSERT INTO admin_sessions (token_hash, user_id, csrf_token, expires_at)
        VALUES (:token_hash, :user_id, :csrf_token, :expires_at)'
    );
    $insert->execute([
        'token_hash' => $tokenHash,
        'user_id' => $user['id'],
        'csrf_token' => $csrfToken,
        'expires_at' => $expiresAt,
    ]);

    setSessionCookie($rawToken, $expiresTimestamp);

    return [
        'authenticated' => true,
        'needs_setup' => false,
        'user' => $user,
        'token' => $rawToken,
        'csrf_token' => $csrfToken,
    ];
}

function findSessionByToken(PDO $database, string $rawToken): ?array
{
    if (!preg_match('/^[A-Fa-f0-9]{64}$/', $rawToken)) {
        return null;
    }
    $tokenHash = hash('sha256', $rawToken);
    $query = $database->prepare(
        'SELECT s.token_hash, s.user_id, s.csrf_token, s.expires_at, u.username
        FROM admin_sessions s
        JOIN admin_users u ON u.id = s.user_id
        WHERE s.token_hash = :token_hash AND s.expires_at > :now'
    );
    $query->execute([
        'token_hash' => $tokenHash,
        'now' => gmdate('c'),
    ]);
    $row = $query->fetch();
    if ($row === false) {
        return null;
    }
    return [
        'token_hash' => $row['token_hash'],
        'user_id' => (int) $row['user_id'],
        'username' => $row['username'],
        'csrf_token' => $row['csrf_token'],
    ];
}

function requestAuthorizationHeader(): string
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (is_string($header) && $header !== '') {
        return $header;
    }
    if (function_exists('apache_request_headers')) {
        foreach (apache_request_headers() as $key => $value) {
            if (is_string($key) && strcasecmp($key, 'Authorization') === 0 && is_string($value)) {
                return $value;
            }
        }
    }
    return '';
}

function authenticateRequest(PDO $database): ?array
{
    $authorization = requestAuthorizationHeader();
    if (preg_match('/^Bearer ([A-Za-z0-9._~+\/=-]+)$/iD', $authorization, $matches)) {
        $bearer = $matches[1];
        $expected = getenv('PORTFOLIO_ADMIN_TOKEN');
        if ($expected !== false && strlen($expected) >= 32 && hash_equals($expected, $bearer)) {
            return ['via' => 'env_token', 'user_id' => null, 'username' => 'admin', 'csrf_token' => null];
        }
        $session = findSessionByToken($database, $bearer);
        if ($session !== null) {
            return ['via' => 'bearer', ...$session];
        }
        return null;
    }

    $cookieToken = $_COOKIE[SESSION_COOKIE_NAME] ?? '';
    if (is_string($cookieToken) && $cookieToken !== '') {
        $session = findSessionByToken($database, $cookieToken);
        if ($session !== null) {
            return ['via' => 'cookie', ...$session];
        }
    }

    return null;
}

function updateAdminProfile(PDO $database, array $session, mixed $usernameInput, mixed $currentInput, mixed $newInput): array
{
    if ($session['user_id'] === null) {
        throw new ApiError('Sign in with a database admin account to update profile details.', 400);
    }

    $username = validateUsername($usernameInput);

    $existing = $database->prepare('SELECT id FROM admin_users WHERE username = :username AND id != :id');
    $existing->execute(['username' => $username, 'id' => $session['user_id']]);
    if ($existing->fetchColumn()) {
        throw new ApiError('That username is already taken.', 409);
    }

    $wantsPasswordChange = is_string($newInput) && $newInput !== '';
    if ($wantsPasswordChange) {
        $current = is_string($currentInput) ? $currentInput : '';
        $new = validatePassword($newInput, 'New password');

        $query = $database->prepare('SELECT password_hash FROM admin_users WHERE id = :id');
        $query->execute(['id' => $session['user_id']]);
        $hash = $query->fetchColumn();
        if (!is_string($hash) || !password_verify($current, $hash)) {
            throw new ApiError('Current password is incorrect.', 422);
        }

        $update = $database->prepare('UPDATE admin_users SET username = :username, password_hash = :password_hash WHERE id = :id');
        $update->execute([
            'id' => $session['user_id'],
            'username' => $username,
            'password_hash' => password_hash($new, PASSWORD_DEFAULT),
        ]);
    } else {
        $update = $database->prepare('UPDATE admin_users SET username = :username WHERE id = :id');
        $update->execute([
            'id' => $session['user_id'],
            'username' => $username,
        ]);
    }

    return [
        'id' => $session['user_id'],
        'username' => $username,
        'password_updated' => $wantsPasswordChange,
    ];
}

function changeAdminPassword(PDO $database, array $session, mixed $currentInput, mixed $newInput): void
{
    if ($session['user_id'] === null) {
        throw new ApiError('Sign in with a username and password account to change passwords.', 400);
    }

    $current = is_string($currentInput) ? $currentInput : '';
    $new = validatePassword($newInput, 'New password');

    $query = $database->prepare('SELECT password_hash FROM admin_users WHERE id = :id');
    $query->execute(['id' => $session['user_id']]);
    $hash = $query->fetchColumn();
    if (!is_string($hash) || !password_verify($current, $hash)) {
        throw new ApiError('Current password is incorrect.', 422);
    }

    $update = $database->prepare('UPDATE admin_users SET password_hash = :password_hash WHERE id = :id');
    $update->execute([
        'id' => $session['user_id'],
        'password_hash' => password_hash($new, PASSWORD_DEFAULT),
    ]);
}

function logoutCurrentSession(PDO $database): void
{
    $session = authenticateRequest($database);
    if ($session !== null && isset($session['token_hash'])) {
        $del = $database->prepare('DELETE FROM admin_sessions WHERE token_hash = :token_hash');
        $del->execute(['token_hash' => $session['token_hash']]);
    }
    setSessionCookie('', time() - 3600);
}
