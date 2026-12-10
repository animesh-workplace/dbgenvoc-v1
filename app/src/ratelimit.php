<?php
/**
 * Per-email and per-IP submission caps for the mail-sending forms.
 *
 * register.php and contact.php each trigger outgoing email. A headless
 * browser passes the Anubis proof-of-work once per week, so without a
 * server-side cap it can mail-bomb arbitrary third-party addresses and the
 * DAC inbox. Caps are deliberately small constants at the top of this file.
 */

const FLOOD_MAX_PER_EMAIL = 3;  // submissions per address per window
const FLOOD_MAX_PER_IP    = 10; // submissions per client IP per window
const FLOOD_WINDOW_HOURS  = 24;

/**
 * Return true when the submission is allowed, false when a cap is hit.
 * Reads both tables (users_request + feedback) so the caps are shared
 * across the registration and feedback forms.
 */
function dbgenvoc_flood_allowed(PDO $user_db, string $email, string $ip): bool
{
    $since = gmdate('Y-m-d H:i:s', time() - FLOOD_WINDOW_HOURS * 3600);

    $stmt = $user_db->prepare(
        "SELECT
            (SELECT COUNT(*) FROM users_request WHERE email = ? AND created_at > ?)
          + (SELECT COUNT(*) FROM feedback      WHERE email = ? AND created_at > ?)"
    );
    $stmt->execute([$email, $since, $email, $since]);
    if ((int)$stmt->fetchColumn() >= FLOOD_MAX_PER_EMAIL) {
        return false;
    }

    $stmt = $user_db->prepare(
        "SELECT
            (SELECT COUNT(*) FROM users_request WHERE ip = ? AND created_at > ?)
          + (SELECT COUNT(*) FROM feedback      WHERE ip = ? AND created_at > ?)"
    );
    $stmt->execute([$ip, $since, $ip, $since]);
    return (int)$stmt->fetchColumn() < FLOOD_MAX_PER_IP;
}

/** Best-effort client IP: outer Nginx sets X-Real-IP; fall back to REMOTE_ADDR. */
function dbgenvoc_client_ip(): string
{
    $ip = $_SERVER['HTTP_X_REAL_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
    return is_string($ip) ? $ip : '';
}

/**
 * Ensure the flood-control columns/indexes exist (one-time migration for
 * databases created before 2026-12; cheap to call on every request).
 */
function dbgenvoc_flood_migrate(PDO $user_db): void
{
    $cols = $user_db->query('PRAGMA table_info(users_request)')->fetchAll(PDO::FETCH_ASSOC);
    $names = array_column($cols, 'name');
    if (!in_array('ip', $names, true)) {
        $user_db->exec("ALTER TABLE users_request ADD COLUMN ip TEXT DEFAULT ''");
    }
    if (!in_array('created_at', $names, true)) {
        $user_db->exec("ALTER TABLE users_request ADD COLUMN created_at TEXT DEFAULT (datetime('now'))");
    }
    $cols = $user_db->query('PRAGMA table_info(feedback)')->fetchAll(PDO::FETCH_ASSOC);
    $names = array_column($cols, 'name');
    if (!in_array('ip', $names, true)) {
        $user_db->exec("ALTER TABLE feedback ADD COLUMN ip TEXT DEFAULT ''");
    }
    if (!in_array('created_at', $names, true)) {
        $user_db->exec("ALTER TABLE feedback ADD COLUMN created_at TEXT DEFAULT (datetime('now'))");
    }
    $user_db->exec('CREATE INDEX IF NOT EXISTS idx_users_request_email ON users_request (email, created_at)');
    $user_db->exec('CREATE INDEX IF NOT EXISTS idx_users_request_ip ON users_request (ip, created_at)');
    $user_db->exec('CREATE INDEX IF NOT EXISTS idx_feedback_email ON feedback (email, created_at)');
    $user_db->exec('CREATE INDEX IF NOT EXISTS idx_feedback_ip ON feedback (ip, created_at)');
}
