<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['ok' => false, 'error' => '不支援的 HTTP 方法'], 405);
}

$actor = requireRole(['super_admin']);
$type = (string)($_GET['type'] ?? '');
$pdo = getDb();

if ($type === 'banks_json') {
    $dataDir = realpath(__DIR__ . '/../../data');
    $bundle = ['exported_at' => date('c'), 'banks' => []];
    foreach (['tracks', 'php', 'python', 'csharp', 'en_1200', 'en_7000'] as $name) {
        $p = $dataDir . '/' . $name . '.json';
        if (is_file($p)) {
            $bundle['banks'][$name] = json_decode((string)file_get_contents($p), true);
        }
    }
    writeAdminLog((int)$actor['id'], 'export_backup', 'banks_json', null, []);
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="codepulse_banks_backup_' . date('Ymd_His') . '.json"');
    echo json_encode($bundle, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

$csvSpecs = [
    'users' => [
        'filename' => 'codepulse_users_',
        'headers' => ['id', 'email', 'display_name', 'auth_provider', 'role', 'status', 'xp', 'level', 'created_at', 'last_login_at'],
        'sql' => 'SELECT id, email, display_name, auth_provider, role, status, xp, level, created_at, last_login_at FROM users ORDER BY id ASC',
    ],
    'records' => [
        'filename' => 'codepulse_records_',
        'headers' => ['id', 'user_id', 'track_id', 'mode', 'mode_value', 'wpm', 'raw_wpm', 'accuracy', 'duration_ms', 'is_flagged', 'created_at'],
        'sql' => 'SELECT id, user_id, track_id, mode, mode_value, wpm, raw_wpm, accuracy, duration_ms, is_flagged, created_at FROM practice_records ORDER BY id DESC LIMIT 5000',
    ],
    'logs' => [
        'filename' => 'codepulse_admin_logs_',
        'headers' => ['id', 'actor_user_id', 'action', 'target_type', 'target_id', 'detail_json', 'ip_address', 'created_at'],
        'sql' => 'SELECT id, actor_user_id, action, target_type, target_id, detail_json, ip_address, created_at FROM admin_logs ORDER BY id DESC LIMIT 2000',
    ],
];

if (!isset($csvSpecs[$type])) {
    jsonResponse(['ok' => false, 'error' => '不合法的匯出類型'], 400);
}

$spec = $csvSpecs[$type];
$rows = $pdo->query($spec['sql'])->fetchAll(PDO::FETCH_NUM);
writeAdminLog((int)$actor['id'], 'export_csv', $type, null, ['rows' => count($rows)]);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $spec['filename'] . date('Ymd_His') . '.csv"');
$out = fopen('php://output', 'w');
// UTF-8 BOM so Excel opens Traditional Chinese cleanly
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out, $spec['headers']);
foreach ($rows as $row) {
    fputcsv($out, $row);
}
fclose($out);
exit;
