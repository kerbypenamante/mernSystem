<?php
namespace NerfOps\Api\Support;

final class ApiRequest
{
    public static function body(): array
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (stripos($contentType, 'application/json') !== false) {
            $body = json_decode(file_get_contents('php://input'), true);
            if (!is_array($body)) {
                JsonResponse::error(400, 'Invalid JSON request body.');
            }
            return $body;
        }
        return $_POST;
    }

    public static function verifyCsrfToken(): void
    {
        $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!is_string($sent) || !hash_equals($_SESSION['csrf'] ?? '', $sent)) {
            JsonResponse::error(403, 'Invalid or expired CSRF token.');
        }
    }
}
