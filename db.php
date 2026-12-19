<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Kolkata');

function database(): PDO {
    static $db;
    if ($db instanceof PDO) return $db;
    $dsn = getenv('PORTAL_DSN');
    if (!$dsn) {
        $home = getenv('HOME') ?: getenv('USERPROFILE');
        if (!$home) throw new RuntimeException('Set PORTAL_DSN to a private database path.');
        $dir = $home . '/.job-portal';
        if (!is_dir($dir) && !mkdir($dir, 0700, true)) throw new RuntimeException('Cannot create data directory.');
        $dsn = 'sqlite:' . $dir . '/portal.sqlite';
    }
    $db = new PDO($dsn, getenv('PORTAL_USER') ?: null, getenv('PORTAL_PASSWORD') ?: null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
    if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
        $db->exec('PRAGMA foreign_keys=ON');
        $db->exec('PRAGMA busy_timeout=3000');
    }
    return $db;
}

function queryDB(string $sql, array $params=[]): PDOStatement {
    $stmt=database()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}
function one(string $sql, array $params=[]): ?array {
    return queryDB($sql, $params)->fetch() ?: null;
}
function allRows(string $sql, array $params=[]): array {
    return queryDB($sql, $params)->fetchAll();
}
