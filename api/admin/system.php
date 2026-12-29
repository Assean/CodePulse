<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['ok' => false, 'error' => '不支援的 HTTP 方法'], 405);
}

requireRole(['super_admin']);
$rootDir = realpath(__DIR__ . '/../../');
$pdo = getDb();
$cfg = loadAppConfig();

$mysqlVer = (string)$pdo->query('SELECT VERSION()')->fetchColumn();
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['SERVER_PORT'] ?? '') === '443')
    || (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');

$items = [
    ['label' => 'PHP 版本', 'value' => PHP_VERSION, 'status' => version_compare(PHP_VERSION, '8.0.0', '>=') ? 'ok' : 'warn'],
    ['label' => 'PHP 擴充：pdo', 'value' => extension_loaded('pdo') ? '已啟用' : '未啟用', 'status' => extension_loaded('pdo') ? 'ok' : 'error'],
    ['label' => 'PHP 擴充：pdo_mysql', 'value' => extension_loaded('pdo_mysql') ? '已啟用' : '未啟用', 'status' => extension_loaded('pdo_mysql') ? 'ok' : 'error'],
    ['label' => 'PHP 擴充：mbstring', 'value' => extension_loaded('mbstring') ? '已啟用' : '未啟用', 'status' => extension_loaded('mbstring') ? 'ok' : 'warn'],
    ['label' => 'PHP 擴充：json', 'value' => extension_loaded('json') ? '已啟用' : '未啟用', 'status' => extension_loaded('json') ? 'ok' : 'error'],
    ['label' => 'PHP 擴充：openssl', 'value' => extension_loaded('openssl') ? '已啟用' : '未啟用', 'status' => extension_loaded('openssl') ? 'ok' : 'warn'],
    ['label' => 'PHP 擴充：zip（ZIP 更新／備份）', 'value' => class_exists('ZipArchive') ? '已啟用' : '未啟用', 'status' => class_exists('ZipArchive') ? 'ok' : 'warn'],
    ['label' => '資料庫', 'value' => 'mysql ' . $mysqlVer, 'status' => 'ok'],
    ['label' => '可寫入：data', 'value' => is_writable($rootDir . '/data') ? '可以' : '不可寫入', 'status' => is_writable($rootDir . '/data') ? 'ok' : 'error'],
    ['label' => '可寫入：data/backups', 'value' => is_writable($rootDir . '/data/backups') ? '可以' : '不可寫入', 'status' => is_writable($rootDir . '/data/backups') ? 'ok' : 'warn'],
    ['label' => '網站網址 (app_url)', 'value' => (string)($cfg['app_url'] ?? '未設定'), 'status' => !empty($cfg['app_url']) ? 'ok' : 'warn'],
    ['label' => 'HTTPS', 'value' => $isHttps ? '是' : '否（本機可忽略）', 'status' => $isHttps ? 'ok' : 'warn'],
    ['label' => 'install.php', 'value' => is_file($rootDir . '/install.php') ? '還在（建議部署完成後刪除）' : '已刪除', 'status' => is_file($rootDir . '/install.php') ? 'warn' : 'ok'],
    ['label' => '根目錄 .htaccess', 'value' => is_file($rootDir . '/.htaccess') ? '存在' : '缺失', 'status' => is_file($rootDir . '/.htaccess') ? 'ok' : 'warn'],
    ['label' => 'Google OAuth 金鑰', 'value' => trim((string)($cfg['google_client_id'] ?? '')) !== '' ? '已設定' : '尚未填入', 'status' => trim((string)($cfg['google_client_id'] ?? '')) !== '' ? 'ok' : 'warn'],
    ['label' => 'Ably 即時對戰金鑰', 'value' => trim((string)($cfg['ably_api_key'] ?? '')) !== '' ? '已設定' : '尚未填入', 'status' => trim((string)($cfg['ably_api_key'] ?? '')) !== '' ? 'ok' : 'warn'],
    ['label' => '除錯模式 (app_env)', 'value' => (string)($cfg['app_env'] ?? 'production'), 'status' => ($cfg['app_env'] ?? 'production') === 'production' ? 'ok' : 'warn'],
];

$warnCount = count(array_filter($items, fn($i) => $i['status'] === 'warn'));
$errCount = count(array_filter($items, fn($i) => $i['status'] === 'error'));

jsonResponse([
    'ok' => true,
    'items' => $items,
    'summary' => ['warnings' => $warnCount, 'errors' => $errCount],
    'server_time' => date('Y-m-d H:i:s'),
]);
