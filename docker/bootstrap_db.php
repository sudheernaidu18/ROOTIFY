<?php
/**
 * Idempotently initializes ROOTIFY schema & seed records on first startup.
 */

declare(strict_types=1);

require_once '/var/www/html/ROOTIFY/BACKEND/config/config.php';

$host = DB_HOST;
$port = (int)DB_PORT;
$dbName = DB_NAME;
$user = DB_USER;
$pass = DB_PASS;

$sqlFile = '/var/www/html/ROOTIFY/BACKEND/database.sql';
if (!is_file($sqlFile)) {
    fwrite(STDERR, "[ROOTIFY INIT] database.sql not found\n");
    exit(1);
}

$mysqli = null;
for ($attempt = 1; $attempt <= 30; $attempt++) {
    mysqli_report(MYSQLI_REPORT_OFF);
    $conn = @new mysqli($host, $user, $pass, '', $port);
    if ($conn && !$conn->connect_errno) {
        $mysqli = $conn;
        break;
    }
    fwrite(STDOUT, "[ROOTIFY INIT] Waiting for MySQL ({$host}:{$port}) attempt {$attempt}/30...\n");
    sleep(1);
}

if (!$mysqli) {
    fwrite(STDERR, "[ROOTIFY INIT] Could not connect to MySQL at {$host}:{$port}\n");
    exit(1);
}

$mysqli->set_charset('utf8mb4');
$safeDb = str_replace('`', '', $dbName);
$mysqli->query("CREATE DATABASE IF NOT EXISTS `{$safeDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
if (!$mysqli->select_db($safeDb)) {
    fwrite(STDERR, "[ROOTIFY INIT] Failed to select database {$safeDb}: {$mysqli->error}\n");
    exit(1);
}

$res = $mysqli->query("SHOW TABLES LIKE 'users'");
if ($res && $res->num_rows > 0) {
    fwrite(STDOUT, "[ROOTIFY INIT] Database '{$safeDb}' already initialized.\n");
    $res->free();
    $mysqli->close();
    exit(0);
}

$rawSql = file_get_contents($sqlFile);
if ($rawSql === false) {
    fwrite(STDERR, "[ROOTIFY INIT] Failed to read database.sql\n");
    exit(1);
}

// Target the active runtime database name instead of hardcoded rootify_db
$rawSql = preg_replace('/CREATE\s+DATABASE\s+IF\s+NOT\s+EXISTS\s+`?rootify_db`?[^;]*;/i', '', $rawSql);
$rawSql = preg_replace('/USE\s+`?rootify_db`?\s*;/i', '', $rawSql);

if (!$mysqli->multi_query($rawSql)) {
    fwrite(STDERR, "[ROOTIFY INIT] Schema import failed: {$mysqli->error}\n");
    exit(1);
}

do {
    if ($result = $mysqli->store_result()) {
        $result->free();
    }
} while ($mysqli->more_results() && $mysqli->next_result());

if ($mysqli->errno) {
    fwrite(STDERR, "[ROOTIFY INIT] Schema import error: {$mysqli->error}\n");
    exit(1);
}

fwrite(STDOUT, "[ROOTIFY INIT] Successfully imported schema & seed data into '{$safeDb}'.\n");
$mysqli->close();
