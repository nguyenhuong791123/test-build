<?php

namespace App\Core;

class BaseController
{
    protected function json(mixed $data, int $status = 200): void
    {
        http_response_code($status);
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    protected function getBody(): array
    {
        $raw = file_get_contents('php://input');
        return json_decode($raw, true) ?? [];
    }

    protected function getQuery(): array
    {
        return $_GET;
    }

    protected function db(): \PDO
    {
        return Database::getInstance();
    }
}