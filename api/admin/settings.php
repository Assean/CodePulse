<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $actor = requireRole(['admin', 'super_admin']);
    $pdo = getDb();

    $stats = [
        'total_users' => (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
        'total_records' => (int)$pdo->query('SELECT COUNT(*) FROM practice_records')->fetchColumn(),
        'flagged_records' => (int)$pdo->query('SELECT COUNT(*) FROM practice_records WHERE is_flagged = 1')->fetchColumn(),
        'total_battles' => (int)$pdo->query('SELECT COUNT(*) FROM battle_rooms')->fetchColumn(),
    ];

    $settingsRows = $pdo->query('SELECT setting_key, setting_value, updated_at FROM site_settings')->fetchAll();
    $settings = [];
    foreach ($settingsRows as $row) {
        $settings[(string)$row['setting_key']] = (string)$row['setting_value'];
    }

    jsonResponse([
        'ok' => true,
        'actor_role' => (string)$actor['role'],
        'stats' => $stats,
        'settings' => $settings,
    ]);
}

if ($method === 'PATCH') {
    // 僅 super_admin 可變更全域網站設定
    $actor = requireRole(['super_admin']);
    verifyCsrf();
    $body = readJsonInput();

    $allowedKeys = ['maintenance_mode', 'enabled_tracks', 'site_title'];
    $pdo = getDb();
    $updated = [];

    $stmt = $pdo->prepare(
        'INSERT INTO site_settings (setting_key, setting_value, updated_by)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)'
    );

    foreach ($allowedKeys as $key) {
        if (!array_key_exists($key, $body)) continue;
        $val = is_array($body[$key]) ? json_encode($body[$key], JSON_UNESCAPED_UNICODE) : (string)$body[$key];
        $stmt->execute([$key, $val, (int)$actor['id']]);
        $updated[$key] = $val;
    }

    if (empty($updated)) {
        jsonResponse(['ok' => false, 'error' => '沒有可更新的設定項目'], 400);
    }

    writeAdminLog((int)$actor['id'], 'settings_update', 'site_settings', 'global', $updated);
    jsonResponse(['ok' => true, 'updated' => $updated]);
}

jsonResponse(['ok' => false, 'error' => '不支援的 HTTP 方法'], 405);
