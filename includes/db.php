<?php
require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Return the shared PDO connection.
 */
function get_pdo(): PDO
{
    static $pdo;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    $dsn = DB_DSN;
    $user = DB_USER;
    $pass = DB_PASS;

    $isSqlite = strncmp($dsn, 'sqlite:', 7) === 0;
    if ($isSqlite) {
        $path = substr($dsn, 7);
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        $isNew = !file_exists($path);
        $pdo = new PDO($dsn, null, null, $options);
        if ($isNew) {
            initialize_database($pdo);
        }
        return $pdo;
    }

    $pdo = new PDO($dsn, $user, $pass, $options);
    return $pdo;
}

/**
 * Initialize the database schema for SQLite-based development.
 * The SQL commands are compatible with MySQL as well, with minor adjustments
 * (AUTO_INCREMENT vs. AUTOINCREMENT). Developers targeting MySQL should run
 * the statements found in database.sql manually on their server.
 */
function initialize_database(PDO $pdo): void
{
    $schemaFile = __DIR__ . '/../database.sql';
    if (!file_exists($schemaFile)) {
        return;
    }

    $sql = file_get_contents($schemaFile);
    if ($sql === false) {
        return;
    }

    $commands = array_filter(array_map('trim', preg_split('/;\s*\n/', $sql)));
    foreach ($commands as $command) {
        if ($command === '') {
            continue;
        }
        try {
            $pdo->exec($command);
        } catch (PDOException $e) {
            // Ignore errors that indicate the tables already exist.
            if (stripos($e->getMessage(), 'already exists') === false) {
                throw $e;
            }
        }
    }
}
