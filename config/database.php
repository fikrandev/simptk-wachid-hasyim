<?php
declare(strict_types=1);

require_once __DIR__ . '/app.php';

/**
 * Singleton PDO MySQL Connection
 * Hemat resource (1 koneksi per request), aman (emulate_prepares=false), utf8mb4.
 */
final class Database
{
    private static ?PDO $instance = null;

    private function __construct() {}

    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                DB_HOST,
                DB_PORT,
                DB_NAME
            );

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
            ];

            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                http_response_code(500);
                if (defined('IS_API') && IS_API) {
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode([
                        'success' => false,
                        'message' => 'Koneksi database gagal. Pastikan layanan MySQL aktif.'
                    ]);
                } else {
                    echo '<h3>Koneksi Database Gagal</h3><p>Pastikan layanan MySQL/MariaDB aktif dan database <code>simptk_ywh</code> sudah diimpor.</p>';
                }
                exit;
            }
        }

        return self::$instance;
    }
}

function db(): PDO
{
    return Database::getInstance();
}
