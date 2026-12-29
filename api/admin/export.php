<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

$method = $_SERVER['REQUEST_METHOD'];
$historyPath = __DIR__ . '/../../data/backup_history.json';

function readBackupHistory(string $p): array
{
    if (!is_file($p)) return [];
    $d = json_decode((string)file_get_contents($p), true);
    return is_array($d) ? $d : [];
}

function appendBackupHistory(string $p, array $entry): void
{
    $list = readBackupHistory($p);
    array_unshift($list, $entry);
    $list = array_slice($list, 0, 10);
    @file_put_contents($p, json_encode($list, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n", LOCK_EX);
}

if ($method === 'GET' && (string)($_GET['type'] ?? '') === 'history') {
    requireRole(['super_admin']);
    $list = readBackupHistory($historyPath);
    jsonResponse(['ok' => true, 'history' => $list]);
}

if ($method !== 'GET') {
    jsonResponse(['ok' => false, 'error' => '不支援的 HTTP 方法'], 405);
}

$actor = requireRole(['super_admin']);
$type = (string)($_GET['type'] ?? '');
$pdo = getDb();

if ($type === 'full_zip') {
    if (!class_exists('ZipArchive')) {
        jsonResponse(['ok' => false, 'error' => '主機未啟用 ZipArchive 擴充套件'], 500);
    }
    $includeBanks = (string)($_GET['include_banks'] ?? '1') === '1';
    $tmpFile = tempnam(sys_get_temp_dir(), 'cp_bak_');
    $zip = new ZipArchive();
    if ($zip->open($tmpFile, ZipArchive::OVERWRITE) !== true) {
        jsonResponse(['ok' => false, 'error' => '無法建立備份壓縮檔'], 500);
    }

    $tables = [];
    foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_NUM) as $r) {
        $tables[] = (string)$r[0];
    }
    $sqlDump = "-- CodePulse Full Backup\n-- Generated: " . date('c') . "\nSET NAMES utf8mb4;\n\n";
    $totalRows = 0;
    foreach ($tables as $tbl) {
        $create = $pdo->query("SHOW CREATE TABLE `{$tbl}`")->fetch(PDO::FETCH_NUM);
        $sqlDump .= "DROP TABLE IF EXISTS `{$tbl}`;\n" . $create[1] . ";\n\n";
        $rows = $pdo->query("SELECT * FROM `{$tbl}`")->fetchAll(PDO::FETCH_ASSOC);
        $totalRows += count($rows);
        foreach ($rows as $row) {
            $cols = array_map(fn($c) => "`{$c}`", array_keys($row));
            $vals = array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string)$v), array_values($row));
            $sqlDump .= "INSERT INTO `{$tbl}` (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ");\n";
        }
        $sqlDump .= "\n";
    }
    $zip->addFromString('database_backup.sql', $sqlDump);

    $fileCount = 1;
    if ($includeBanks) {
        $dataDir = realpath(__DIR__ . '/../../data');
        foreach (['tracks', 'php', 'python', 'csharp', 'en_1200', 'en_7000', 'maintenance', 'modules'] as $nm) {
            $fp = $dataDir . '/' . $nm . '.json';
            if (is_file($fp)) {
                $zip->addFile($fp, 'data/' . $nm . '.json');
                $fileCount++;
            }
        }
    }
    $zip->close();
    $sizeKb = round(filesize($tmpFile) / 1024, 1);
    appendBackupHistory($historyPath, [
        'created_at' => date('Y-m-d H:i:s'),
        'by' => (string)$actor['display_name'],
        'tables' => count($tables),
        'rows' => $totalRows,
        'files' => $fileCount,
        'size_kb' => $sizeKb,
    ]);
    writeAdminLog((int)$actor['id'], 'export_full_zip', 'backup', null, ['tables' => count($tables), 'rows' => $totalRows, 'size_kb' => $sizeKb]);

    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="codepulse_backup_' . date('Ymd_His') . '.zip"');
    header('Content-Length: ' . filesize($tmpFile));
    readfile($tmpFile);
    @unlink($tmpFile);
    exit;
}

if ($type === 'banks_json') {
    $dataDir = realpath(__DIR__ . '/../../data');
    $bundle = ['exported_at' => date('c'), 'banks' => []];
    foreach (['tracks', 'php', 'python', 'csharp', 'en_1200', 'en_7000'] as $name) {
        $p = $dataDir . '/' . $name . '.json';
        if (is_file($p)) $bundle['banks'][$name] = json_decode((string)file_get_contents($p), true);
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
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out, $spec['headers']);
foreach ($rows as $row) fputcsv($out, $row);
fclose($out);
exit;
