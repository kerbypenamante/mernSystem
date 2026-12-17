<?php
namespace NerfOps\Api\Controllers;

use NerfOps\Api\Models\User;
use NerfOps\Api\Support\ApiAuth;
use NerfOps\Api\Support\ApiRequest;
use NerfOps\Api\Support\JsonResponse;

final class AuthController
{
    private $users;

    public function __construct()
    {
        $this->users = new User();
    }

    public function login(): void
    {
        $body = ApiRequest::body();
        $email = strtolower(trim((string)($body['email'] ?? '')));
        $password = (string)($body['password'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            JsonResponse::error(400, 'Email and password are required.');
        }

        $user = $this->users->findByEmail($email);
        $hash = $user['password_hash'] ?? '$2y$10$usesomesillystringforsaltandtimingXXXXXXXXXXXXXXXXXXXXXXXXXX';
        $valid = password_verify($password, $hash) && $user;
        if (!$valid || $user['status'] !== 'active') {
            \audit('Failed API Login', 'Failed API login for ' . substr($email, 0, 100), $user ? (int)$user['id'] : null);
            JsonResponse::error(401, 'Invalid email or password.');
        }

        session_regenerate_id(true);
        $_SESSION = [
            'user_id' => (int)$user['id'],
            'role' => $user['role'],
            'name' => $user['full_name'],
            'email' => $user['email'],
            'ua' => hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? ''),
            'last_activity' => time(),
            'csrf' => bin2hex(random_bytes(32)),
        ];
        $this->users->recordLogin((int)$user['id']);
        \audit('API Login', ucfirst($user['role']) . ' logged in through API.', (int)$user['id']);
        JsonResponse::send([
            'message' => 'Login successful.',
            'csrf_token' => $_SESSION['csrf'],
            'user' => [
                'id' => (int)$user['id'],
                'role' => $user['role'],
                'name' => $user['full_name'],
                'email' => $user['email'],
            ],
        ]);
    }

    public function me(): void
    {
        $user = ApiAuth::requireLogin();
        JsonResponse::send([
            'id' => (int)$user['id'],
            'role' => $user['role'],
            'name' => $user['full_name'],
            'email' => $user['email'],
        ]);
    }

    public function logout(): void
    {
        ApiRequest::verifyCsrfToken();
        $user = ApiAuth::requireLogin();
        \audit('API Logout', 'User logged out through API.', (int)$user['id']);
        \destroy_session();
        JsonResponse::send(['message' => 'Logout successful.']);
    }
}
