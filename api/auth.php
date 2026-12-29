<?php

declare(strict_types=1);

namespace Portfolio;

require_once __DIR__ . '/../lib/http.php';
require_once __DIR__ . '/../lib/database.php';
require_once __DIR__ . '/../lib/auth.php';

runApi(static function (): void {
    $method = requestMethod('GET', 'POST', 'DELETE');
    $db = database();
    syncEnvAdminUser($db);

    if ($method === 'GET') {
        $session = authenticateRequest($db);
        $needsSetup = !hasAdminUsers($db) && !isProductionLocked();
        $hintEnv = getenv('PORTFOLIO_ADMIN_HINT');
        $demoHint = is_string($hintEnv) ? trim($hintEnv) : '';
        if ($session === null) {
            $payload = [
                'authenticated' => false,
                'needs_setup' => $needsSetup,
            ];
            if ($demoHint !== '') {
                $payload['demo_hint'] = $demoHint;
            }
            respond(200, ['data' => $payload]);
        }

        $payload = [
            'authenticated' => true,
            'needs_setup' => false,
            'user' => [
                'id' => $session['user_id'],
                'username' => $session['username'],
            ],
            'csrf_token' => $session['csrf_token'],
        ];
        if ($demoHint !== '') {
            $payload['demo_hint'] = $demoHint;
        }
        respond(200, ['data' => $payload]);
    }

    if ($method === 'DELETE') {
        logoutCurrentSession($db);
        respond(204);
    }

    $input = requestJson();
    $action = property_exists($input, 'action') && is_string($input->action) ? $input->action : 'login';

    if ($action === 'setup') {
        $user = createInitialAdmin(
            $db,
            property_exists($input, 'username') ? $input->username : '',
            property_exists($input, 'password') ? $input->password : ''
        );
        respond(201, ['data' => createAdminSession($db, $user)]);
    }

    if ($action === 'profile') {
        $session = requireAdminSession();
        $updated = updateAdminProfile(
            $db,
            $session,
            property_exists($input, 'username') ? $input->username : '',
            property_exists($input, 'current_password') ? $input->current_password : '',
            property_exists($input, 'new_password') ? $input->new_password : ''
        );
        respond(200, ['data' => $updated]);
    }

    if ($action === 'password') {
        $session = requireAdminSession();
        changeAdminPassword(
            $db,
            $session,
            property_exists($input, 'current_password') ? $input->current_password : '',
            property_exists($input, 'new_password') ? $input->new_password : ''
        );
        respond(200, ['data' => ['updated' => true]]);
    }

    if ($action !== 'login') {
        throw new ApiError('Unsupported auth action.', 400);
    }

    $user = verifyAdminCredentials(
        $db,
        property_exists($input, 'username') ? $input->username : '',
        property_exists($input, 'password') ? $input->password : ''
    );
    respond(200, ['data' => createAdminSession($db, $user)]);
});
