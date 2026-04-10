<?php
declare(strict_types=1);

$host = "127.0.0.1";
$dbName = "volunteer_campaigns";
$username = "root";
$password = "";
$charset = "utf8mb4";

try {
    $baseDsn = "mysql:host={$host};charset={$charset}";
    $pdo = new PDO($baseDsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    // Ensure database exists before selecting it.
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET {$charset} COLLATE {$charset}_unicode_ci");
    $pdo->exec("USE `{$dbName}`");
    require_once __DIR__ . "/migrate.php";
    runMigrations($pdo);
} catch (PDOException $exception) {
    die("Database connection failed: " . $exception->getMessage());
}
