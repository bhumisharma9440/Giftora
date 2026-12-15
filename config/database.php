<?php
/**
 * Giftora – PDO Database Connection (Supports SQLite Auto-Setup & MySQL)
 */

require_once __DIR__ . '/config.php';

function getDB(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        if (DB_DRIVER === 'sqlite') {
            $needsInit = !file_exists(SQLITE_PATH) || filesize(SQLITE_PATH) === 0;
            $dir = dirname(SQLITE_PATH);
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            $pdo = new PDO('sqlite:' . SQLITE_PATH, null, null, $options);
            $pdo->exec('PRAGMA foreign_keys = ON;');
            $pdo->exec('PRAGMA busy_timeout = 5000;');

            // Register MySQL-compatible helper functions on SQLite
            $pdo->sqliteCreateFunction('NOW', static fn() => date('Y-m-d H:i:s'), 0);
            $pdo->sqliteCreateFunction('CURDATE', static fn() => date('Y-m-d'), 0);
            $pdo->sqliteCreateFunction('IF', static fn($cond, $a, $b) => $cond ? $a : $b, 3);

            if ($needsInit) {
                $schemaFile = ROOT_PATH . '/database/giftora_sqlite.sql';
                if (!file_exists($schemaFile)) {
                    throw new RuntimeException('Missing SQLite schema file: ' . $schemaFile);
                }
                $sql = file_get_contents($schemaFile);
                $pdo->exec($sql);
            }

            return $pdo;
        }

        // MySQL / MariaDB connection
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (Throwable $e) {
        http_response_code(500);
        echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Database Error – Giftora</title>';
        echo '<style>body{font-family:system-ui,sans-serif;background:#FAF7F2;color:#2D2235;padding:40px;max-width:680px;margin:auto;}';
        echo '.card{background:#fff;border:1px solid #E7DFEB;border-radius:16px;padding:28px;box-shadow:0 10px 30px rgba(45,34,53,.08);}</style></head><body>';
        echo '<div class="card"><h2>Database Connection Error</h2>';
        echo '<p>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p></div></body></html>';
        exit;
    }

    return $pdo;
}
