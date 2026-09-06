<?php
declare(strict_types=1);

/**
 * PROVIDED — do not modify.
 * User storage helpers backed by SQLite. A fresh DB per test run via DB_PATH.
 */

function users_pdo(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $path = getenv('DB_PATH') ?: sys_get_temp_dir() . '/itcs333_a6.sqlite';
    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username VARCHAR(50) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL
    )');
    return $pdo;
}

function user_create(string $username, string $password): bool
{
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = users_pdo()->prepare('INSERT INTO users (username, password_hash) VALUES (?, ?)');
    try {
        return $stmt->execute([$username, $hash]);
    } catch (PDOException $e) {
        return false;
    }
}

function user_find(string $username): ?array
{
    $stmt = users_pdo()->prepare('SELECT id, username, password_hash FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $row = $stmt->fetch();
    return $row ?: null;
}
