<?php
/*
 * Central database access for dbGENVOC.
 *
 * One PDO connection per request, backed by SQLite (default) or MySQL,
 * selected with the DB_DRIVER environment variable. All live pages use the
 * helper functions below instead of raw mysqli_* calls.
 *
 * Why: the old code opened a new MySQL connection several times per page and
 * hardcoded credentials; this layer makes one shared, configured connection
 * and lets the same code run on SQLite or MySQL unchanged.
 */

require_once __DIR__ . '/config.php';

function db()
{
    static $pdo = null;

    if ($pdo === null) {
        if (DB_DRIVER === 'sqlite') {
            // Open the 5.5 GB genomic reference DB strictly read-only.
            // Works on `:ro` mounts without creating -wal/-shm sidecar files.
            $pdo = new PDO('sqlite:' . DB_PATH, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_BOTH,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            $pdo->exec('PRAGMA query_only = ON');
            $pdo->exec('PRAGMA foreign_keys = ON');
            $pdo->exec('PRAGMA temp_store = MEMORY');
            $pdo->exec('PRAGMA cache_size = -65536');
            $pdo->exec('PRAGMA mmap_size = 268435456');
        } else {
            $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_NAME);
            $pdo = new PDO($dsn, DB_USERNAME, DB_PASSWORD, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_BOTH,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        }
    }

    return $pdo;
}

/**
 * Writable PDO connection for application-state tables ONLY:
 * users_request, users, feedback.
 *
 * In SQLite mode this points to the isolated /data-rw/users.sqlite volume so
 * the 5.5 GB genomic reference DB remains physically read-only.
 * In MySQL mode this reuses the shared least-privilege MySQL connection.
 */
function db_users()
{
    static $user_pdo = null;

    if ($user_pdo === null) {
        if (DB_DRIVER === 'sqlite') {
            $dir = dirname(DB_USERS_PATH);
            if (!is_dir($dir)) {
                mkdir($dir, 0750, true);
            }
            $user_pdo = new PDO('sqlite:' . DB_USERS_PATH, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_BOTH,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            $user_pdo->exec('PRAGMA journal_mode = WAL');
            $user_pdo->exec('PRAGMA synchronous = NORMAL');
            $user_pdo->exec('PRAGMA busy_timeout = 5000');
            $user_pdo->exec('PRAGMA foreign_keys = ON');

            // Auto-initialize users_request / users / feedback on first run.
            $exists = $user_pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='users_request'")->fetch();
            if (!$exists && defined('DB_USERS_SCHEMA') && DB_USERS_SCHEMA !== '' && is_readable(DB_USERS_SCHEMA)) {
                $user_pdo->exec(file_get_contents(DB_USERS_SCHEMA));
            }
        } else {
            $user_pdo = db();
        }
    }

    return $user_pdo;
}

/* ---- Thin helpers used across the pages ---- */

/** Run a query (parameterized when $params is provided) and return a traversable statement. */
function db_query($pdo, $sql, array $params = array())
{
    if (!empty($params)) {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }
    return $pdo->query($sql);
}

/** mysqli_fetch_array() equivalent: numeric + associative row. */
function db_fetch_array($stmt)
{
    return $stmt->fetch(PDO::FETCH_BOTH);
}

/** mysqli_fetch_assoc() equivalent. */
function db_fetch_assoc($stmt)
{
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/** mysqli_num_rows() equivalent (works for buffered SELECTs on sqlite/mysql). */
function db_num_rows($stmt)
{
    return $stmt->rowCount();
}

/** mysqli_free_result() equivalent. */
function db_free_result($stmt)
{
    try {
        $stmt->closeCursor();
    } catch (Exception $e) {
        // ignore
    }
}

/** mysqli_close() equivalent: releases the shared connection. */
function db_close(&$pdo = null)
{
    $pdo = null;
}

/** Prepare + execute + fetch a single scalar value (e.g. COUNT(*)). */
function db_scalar($pdo, $sql, array $params = array())
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $value = $stmt->fetchColumn();
    $stmt->closeCursor();
    return $value;
}

/** Prepare + execute + fetch all rows as associative arrays. */
function db_rows($pdo, $sql, array $params = array())
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $stmt->closeCursor();
    return $rows;
}

/** Prepare + execute (INSERT/UPDATE/DELETE). Returns affected row count. */
function db_exec($pdo, $sql, array $params = array())
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount();
}
