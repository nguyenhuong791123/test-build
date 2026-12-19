<?php

namespace App\Core;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class Auth
{
    private static string $secret = '';

    private static function getSecret(): string
    {
        if (empty(self::$secret)) {
            self::$secret = $_ENV['JWT_SECRET'] ?? 'jprep-jwt-secret';
        }
        return self::$secret;
    }

    public static function generateToken(array $payload): string
    {
        $payload['iat'] = time();
        $payload['exp'] = time() + 86400 * 7; // 7日間
        return JWT::encode($payload, self::getSecret(), 'HS256');
    }

    public static function verifyToken(string $token): ?array
    {
        try {
            $decoded = JWT::decode($token, new Key(self::getSecret(), 'HS256'));
            return (array) $decoded;
        } catch (\Exception $e) {
            return null;
        }
    }

    public static function getCurrentUser(): ?array
    {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';

        if (empty($authHeader) || !str_starts_with($authHeader, 'Bearer ')) {
            return null;
        }

        $token = substr($authHeader, 7);
        return self::verifyToken($token);
    }

    public static function requireAuth(): array
    {
        $user = self::getCurrentUser();
        if (!$user) {
            http_response_code(401);
            echo json_encode(['error' => '認証が必要です']);
            exit;
        }
        return $user;
    }
}