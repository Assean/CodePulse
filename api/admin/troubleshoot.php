<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    requireRole(['super_admin']);
    $rootDir = realpath(__DIR__ . '/../../');
    $checks = [];

    // 1. DB Ping
    try {
        $t0 = microtime(true);
        getDb()->query('SELECT 1')->fetchColumn();
        $ms = round((microtime(true) - $t0) * 1000, 1);
        $checks[] = ['name' => '資料庫連線測試', 'status' => 'ok', 'detail' => "回應正常 ({$ms} ms)"];
    } catch (Throwable $e) {
        $checks[] = ['name' => '資料庫連線測試', 'status' => 'error', 'detail' => '連線失敗'];
    }

    // 2. JSON Banks Check
    $badBanks = [];
    $totalWords = 0;
    foreach (['php', 'python', 'csharp', 'en_1200', 'en_7000'] as $b) {
        $p = $rootDir . "/data/{$b}.json";
        if (!is_file($p)) { $badBanks[] = "{$b}.json 缺失"; continue; }
        $d = json_decode((string)file_get_contents($p), true);
        if (!is_array($d) || !isset($d['items'])) { $badBanks[] = "{$b}.json 格式錯誤"; continue; }
        $totalWords += count($d['items']);
    }
    $checks[] = [
        'name' => '五大 JSON 題庫完整性',
        'status' => empty($badBanks) ? 'ok' : 'error',
        'detail' => empty($badBanks) ? "全部正常（共 {$totalWords} 題）" : implode('、', $badBanks),
    ];

    // 3. Maintenance state
    $st = getSiteMaintenanceState();
    $checks[] = [
        'name' => '網站維護狀態檔 (data/maintenance.json)',
        'status' => $st['mode'] === 'normal' ? 'ok' : 'warn',
        'detail' => "目前模式：{$st['mode']}",
    ];

    // 4. ZipArchive support
    $checks[] = [
        'name' => 'ZIP 更新／備份引擎',
        'status' => class_exists('ZipArchive') ? 'ok' : 'warn',
        'detail' => class_exists('ZipArchive') ? 'ZipArchive 可用' : '主機未啟用 php-zip',
    ];

    jsonResponse(['ok' => true, 'checks' => $checks]);
}

if ($method === 'POST') {
    $actor = requireRole(['super_admin']);
    verifyCsrf();
    $body = readJsonInput();
    $action = (string)($body['action'] ?? '');
    if ($action === 'reset_maintenance') {
        $path = __DIR__ . '/../../data/maintenance.json';
        $payload = ['mode' => 'normal', 'message' => '', 'eta' => '', 'updated_at' => date('Y-m-d H:i:s'), 'updated_by' => (string)$actor['display_name']];
        file_put_contents($path, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n", LOCK_EX);
        writeAdminLog((int)$actor['id'], 'troubleshoot_reset_maint', 'maintenance', 'normal', []);
        jsonResponse(['ok' => true, 'message' => '已將網站強制恢復為正常運作模式']);
    }
    jsonResponse(['ok' => false, 'error' => '未知的排查操作'], 400);
}

jsonResponse(['ok' => false, 'error' => '不支援的 HTTP 方法'], 405);
