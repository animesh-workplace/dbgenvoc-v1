<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/../../src/db.php';

$checks = [
    'genomic_db' => 'error',
    'users_db'   => 'error',
];

try {
    $val = db()->query('SELECT 1 FROM genelist LIMIT 1')->fetchColumn();
    if ($val !== false) {
        $checks['genomic_db'] = 'ok';
    }
} catch (Throwable $e) {
    error_log('dbGENVOC healthcheck (genomic_db): ' . $e->getMessage());
}

try {
    $val = db_users()->query('SELECT 1 FROM sqlite_master LIMIT 1')->fetchColumn();
    if ($val !== false) {
        $checks['users_db'] = 'ok';
    }
} catch (Throwable $e) {
    error_log('dbGENVOC healthcheck (users_db): ' . $e->getMessage());
}

$healthy = ($checks['genomic_db'] === 'ok' && $checks['users_db'] === 'ok');
http_response_code($healthy ? 200 : 503);

echo json_encode([
    'status'  => $healthy ? 'ok' : 'error',
    'service' => 'dbgenvoc',
    'checks'  => $checks,
], JSON_UNESCAPED_SLASHES) . "\n";
