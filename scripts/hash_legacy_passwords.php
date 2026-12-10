#!/usr/bin/env php
<?php
/**
 * One-time migration: hash every plaintext password left in users_request.
 *
 * Accounts migrated from the legacy MySQL system keep their old plaintext
 * password until that user logs in once (login.php rehashes transparently).
 * This script closes that window immediately: plaintext rows are hashed
 * with PASSWORD_DEFAULT and deactivated (active='0') so the DAC can issue
 * a password reset — the plaintext is never recoverable afterwards.
 *
 * Usage (inside the app container):
 *   docker compose exec app php /app/scripts/hash_legacy_passwords.php [--dry-run]
 * (scripts/ is not under the webroot; it is only reachable via CLI.)
 */
require_once __DIR__ . '/../app/src/db.php';

$dry = in_array('--dry-run', $argv, true);
$pdo = db_users();

if (DB_DRIVER !== 'sqlite') {
    fwrite(STDERR, "This migration targets the SQLite users DB (DB_DRIVER=sqlite). MySQL uses least-privilege grants.\n");
    exit(1);
}

$rows = $pdo->query('SELECT id, username FROM users_request')->fetchAll(PDO::FETCH_ASSOC);
$hashed = 0;
$deactivated = 0;
$already = 0;

foreach ($rows as $row) {
    $stmt = $pdo->prepare('SELECT password FROM users_request WHERE id = ?');
    $stmt->execute([$row['id']]);
    $pw = (string)$stmt->fetchColumn();

    if ($pw === '' || !empty(password_get_info($pw)['algo'])) {
        $already++;
        continue;
    }

    // Plaintext row.
    echo sprintf(
        "plaintext: id=%d username=%s -> hash + deactivate%s\n",
        $row['id'],
        $row['username'],
        $dry ? ' (dry run)' : ''
    );
    if (!$dry) {
        $upd = $pdo->prepare("UPDATE users_request SET password = ?, active = '0' WHERE id = ?");
        $upd->execute([password_hash($pw, PASSWORD_DEFAULT), $row['id']]);
    }
    $hashed++;
    $deactivated++;
}

echo sprintf(
    "%s% d plaintext password(s) hashed, %d account(s) deactivated, %d already hashed.\n",
    $dry ? "DRY RUN — would have: " : '',
    $hashed,
    $deactivated,
    $already
);
exit($dry || $hashed === 0 ? 0 : 0);
