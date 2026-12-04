<?php
/*
 * dbGENVOC central configuration.
 *
 * All settings come from environment variables (or a .env file in the project
 * root for non-Docker installs). This replaces the old hardcoded credentials
 * in config1.php and the /var/www/html/comorbidity/db-link.ini dependency.
 */

// Load .env from the project root if present and nothing is set yet.
if (getenv('DB_DRIVER') === false || getenv('DB_DRIVER') === '') {
    $envFile = dirname(__DIR__) . '/.env';
    if (is_readable($envFile)) {
        foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            $pos = strpos($line, '=');
            if ($pos === false) {
                continue;
            }
            $k = trim(substr($line, 0, $pos));
            $v = trim(substr($line, $pos + 1), " \t\"'");
            if (getenv($k) === false) {
                putenv("$k=$v");
            }
        }
    }
}

function env_str($name, $default = '')
{
    $v = getenv($name);
    return ($v === false || $v === '') ? $default : $v;
}

/* ---- Database ---- */
// 'sqlite' (default, zero-config) or 'mysql' (production).
define('DB_DRIVER', env_str('DB_DRIVER', 'sqlite'));
define('DB_PATH', env_str('DB_PATH', '/data-ro/dbgenvoc.sqlite'));
define('DB_USERS_PATH', env_str('DB_USERS_PATH', '/data-rw/users.sqlite'));
define('DB_SCHEMA', env_str('DB_SCHEMA', dirname(dirname(__DIR__)) . '/schema/dbgenvoc_sqlite.sql'));
define('DB_USERS_SCHEMA', env_str('DB_USERS_SCHEMA', dirname(dirname(__DIR__)) . '/schema/users_sqlite.sql'));
define('DB_HOST', env_str('DB_HOST', 'db'));
define('DB_NAME', env_str('DB_NAME', 'userdb'));
define('DB_USERNAME', env_str('DB_USERNAME', 'cancerdb'));
define('DB_PASSWORD', env_str('DB_PASSWORD', ''));

/* Case-insensitivity: MySQL comparisons are case-insensitive by default,
 * SQLite ones are not. DB_CI makes lookups like gene='fat1' vs 'FAT1' behave
 * identically on both drivers (paired with COLLATE NOCASE indexes in the
 * SQLite schema). */
define('DB_CI', DB_DRIVER === 'sqlite' ? ' COLLATE NOCASE' : '');

/* ---- Gmail SMTP (DAC committee mail) ---- */
define('GMAIL_USERNAME', env_str('GMAIL_USERNAME', ''));           // full Gmail address
define('GMAIL_APP_PASSWORD', env_str('GMAIL_APP_PASSWORD', ''));   // Google App Password (not the login password)
define('GMAIL_FROM_NAME', env_str('GMAIL_FROM_NAME', 'dbGENVOC'));
// Comma-separated list of DAC committee recipients.
define('DAC_EMAIL', env_str('DAC_EMAIL', 'dbgenvoc-daco@nibmg.ac.in'));
