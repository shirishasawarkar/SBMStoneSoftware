<?php
declare(strict_types=1);

/**
 * Database Connection (PDO MySQL/MariaDB)
 * Local-first XAMPP default: localhost, sbm_crusher_db, root, empty password.
 */
function getDB(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $host = getenv('CRUSHER_DB_HOST') ?: (getenv('DB_HOST') ?: '127.0.0.1');
    $port = getenv('CRUSHER_DB_PORT') ?: (getenv('DB_PORT') ?: '3306');
    // Dedicated to sbm_crusher_db; never read DB_NAME because backend/.env sets DB_NAME=sbm_stone process-wide in Apache mod_php.
    $db   = getenv('CRUSHER_DB_NAME') ?: 'sbm_crusher_db';
    $user = getenv('CRUSHER_DB_USER') ?: (getenv('DB_USER') ?: 'root');
    $pass = getenv('CRUSHER_DB_PASS') ?: (getenv('DB_PASS') ?: '');

    $dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";

    try {
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        return $pdo;
    } catch (PDOException $e) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'error'   => 'Database connection failed. Ensure MariaDB is running and sbm_crusher_db is imported.',
        ]);
        exit;
    }
}
