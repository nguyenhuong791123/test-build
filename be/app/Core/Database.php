<?php

namespace App\Core;

use PDO;
use PDOException;

class Database
{
    private static ?PDO $instance = null;

    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            $host = $_ENV['DB_HOST'] ?? 'db';
            $port = $_ENV['DB_PORT'] ?? '5432';
            $dbname = $_ENV['DB_DATABASE'] ?? 'jprep_crm';
            $user = $_ENV['DB_USERNAME'] ?? 'jprep';
            $password = $_ENV['DB_PASSWORD'] ?? 'jprep_secret';

            try {
                self::$instance = new PDO(
                    "pgsql:host={$host};port={$port};dbname={$dbname}",
                    $user,
                    $password,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false,
                    ]
                );
            } catch (PDOException $e) {
                http_response_code(500);
                echo json_encode(['error' => 'データベース接続エラー: ' . $e->getMessage()]);
                exit;
            }
        }

        return self::$instance;
    }
}