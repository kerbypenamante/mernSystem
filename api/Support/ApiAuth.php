<?php
namespace NerfOps\Api\Support;

use NerfOps\Api\Models\User;

final class ApiAuth
{
    public static function requireLogin(): array
    {
        if (!\is_logged_in()) {
            JsonResponse::error(401, 'Authentication required.');
        }

        $user = (new User())->findActiveById((int)$_SESSION['user_id']);
        if (!$user) {
            \destroy_session();
            JsonResponse::error(401, 'Your account is not active.');
        }

        $_SESSION['role'] = $user['role'];
        return $user;
    }

    public static function requireRoles(array $allowed): array
    {
        $user = self::requireLogin();
        if (!in_array($user['role'], $allowed, true)) {
            JsonResponse::error(403, 'You do not have permission for this operation.');
        }
        return $user;
    }
}
