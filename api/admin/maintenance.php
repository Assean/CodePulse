<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

$method = $_SERVER['REQUEST_METHOD'];
$path = __DIR__ . '/../../data/maintenance.json';

if ($method === 'GET') {
    requireRole(['admin', 'super_admin']);
    $state = getSiteMaintenanceState();
    jsonResponse(['ok' => true, 'state' => $state, 'writable' => is_writable(dirname($path))]);
}

if ($method === 'POST' || $method === 'PATCH') {
    $actor = requireRole(['super_admin']);
    verifyCsrf();
    $body = readJsonInput();
    $mode = (string)($body['mode'] ?? 'normal');
    if (!in_array($mode, ['normal', 'maintenance', 'updating', 'disabled'], true)) {
        jsonResponse(['ok' => false, 'error' => '不合法的維護模式'], 400);
    }
    $message = mb_substr(trim((string)($body['message'] ?? '')), 0, 500, 'UTF-8');
    $eta = mb_substr(trim((string)($body['eta'] ?? '')), 0, 80, 'UTF-8');

    $payload = [
        'mode' => $mode,
        'message' => $message,
        'eta' => $eta,
        'updated_at' => date('Y-m-d H:i:s'),
        'updated_by' => (string)$actor['display_name'],
    ];

    if (file_put_contents($path, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n", LOCK_EX) === false) {
        jsonResponse(['ok' => false, 'error' => '無法寫入 data/maintenance.json，請檢查目錄權限'], 500);
    }

    // 同步記錄一份到資料庫 site_settings（若資料庫異常不影響檔案模式）
    try {
        $stmt = getDb()->prepare(
            "INSERT INTO site_settings (setting_key, setting_value, updated_by)
             VALUES ('maintenance_mode', ?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)"
        );
        $stmt->execute([$mode === 'normal' ? '0' : '1', (int)$actor['id']]);
        writeAdminLog((int)$actor['id'], 'site_mode_change', 'maintenance', $mode, ['eta' => $eta]);
    } catch (Throwable $e) {
        // ignore DB error
    }

    jsonResponse(['ok' => true, 'state' => $payload]);
}

jsonResponse(['ok' => false, 'error' => '不支援的 HTTP 方法'], 405);
