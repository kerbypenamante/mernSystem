<?php
namespace NerfOps\Api\Support;

final class JsonResponse
{
    public static function send(array $payload, int $status = 200): void
    {
        http_response_code($status);
        echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    public static function error(int $status, string $message, array $details = []): void
    {
        $payload = ['error' => $message];
        if ($details) {
            $payload['details'] = array_values($details);
        }
        self::send($payload, $status);
    }
}
