<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['ok' => false, 'error' => '不支援的 HTTP 方法'], 405);
}

requireRole(['super_admin']);
$rootDir = realpath(__DIR__ . '/../../');
$pdo = getDb();

$mysqlVer = (string)$pdo->query('SELECT VERSION()')->fetchColumn();
$tableNames = ['users', 'practice_records', 'user_personal_bests', 'battle_rooms', 'battle_participants', 'announcements', 'site_settings', 'admin_logs', 'feedback_tickets', 'ip_blacklist', 'season_challenges'];
$tableCounts = [];
foreach ($tableNames as $tbl) {
    try {
        $tableCounts[$tbl] = (int)$pdo->query("SELECT COUNT(*) FROM `{$tbl}`")->fetchColumn();
    } catch (Throwable $e) {
        $tableCounts[$tbl] = null; // 尚未執行 P8 遷移
    }
}

$cfg = loadAppConfig();
jsonResponse([
    'ok' => true,
    'php_version' => PHP_VERSION,
    'mysql_version' => $mysqlVer,
    'app_env' => (string)($cfg['app_env'] ?? 'production'),
    'google_oauth_configured' => trim((string)($cfg['google_client_id'] ?? '')) !== '',
    'ably_configured' => trim((string)($cfg['ably_api_key'] ?? '')) !== '',
    'extensions' => [
        'pdo_mysql' => extension_loaded('pdo_mysql'),
        'curl' => extension_loaded('curl'),
        'mbstring' => extension_loaded('mbstring'),
        'json' => extension_loaded('json'),
    ],
    'security_checks' => [
        'install_php_exists' => is_file($rootDir . '/install.php'),
        'root_htaccess_exists' => is_file($rootDir . '/.htaccess'),
        'includes_htaccess_exists' => is_file($rootDir . '/includes/.htaccess'),
        'sql_htaccess_exists' => is_file($rootDir . '/sql/.htaccess'),
        'scripts_htaccess_exists' => is_file($rootDir . '/scripts/.htaccess'),
        'data_dir_writable' => is_writable($rootDir . '/data'),
    ],
    'disk_free_mb' => function_exists('disk_free_space') ? round((float)@disk_free_space($rootDir) / 1048576, 1) : null,
    'table_counts' => $tableCounts,
    'server_time' => date('Y-m-d H:i:s'),
]);
