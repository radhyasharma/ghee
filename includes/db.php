<?php
/**
 * Database connection — PDO with prepared statements only.
 * Use db() to get a singleton PDO instance.
 */

require_once __DIR__ . '/config.php';

function db() {
    static $pdo = null;
    if ($pdo !== null) return $pdo;

    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $opts = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $opts);
    } catch (PDOException $e) {
        if (DEBUG_MODE) {
            die("Database connection failed: " . $e->getMessage());
        }
        die("We're having trouble connecting. Please try again shortly.");
    }
    return $pdo;
}

/**
 * Quick helpers
 */
function db_query($sql, $params = []) {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function db_fetch($sql, $params = []) {
    return db_query($sql, $params)->fetch();
}

function db_fetch_all($sql, $params = []) {
    return db_query($sql, $params)->fetchAll();
}

function db_insert($sql, $params = []) {
    db_query($sql, $params);
    return db()->lastInsertId();
}

/**
 * Settings helpers — backed by the `settings` table.
 */
function get_setting($key, $default = null) {
    static $cache = null;
    if ($cache === null) {
        $rows = db_fetch_all("SELECT key_name, value FROM settings");
        $cache = [];
        foreach ($rows as $r) $cache[$r['key_name']] = $r['value'];
    }
    return $cache[$key] ?? $default;
}

function set_setting($key, $value) {
    db_query(
        "INSERT INTO settings (key_name, value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE value = VALUES(value)",
        [$key, $value]
    );
}
