<?php
declare(strict_types=1);

/**
 * 公開讀取網站維護狀態（完全不依賴資料庫，MySQL 故障時依然有效）
 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$path = __DIR__ . '/../../data/maintenance.json';
$data = [
    'mode' => 'normal',
    'message' => '',
    'eta' => '',
    'updated_at' => null,
];

if (is_file($path)) {
    $loaded = json_decode((string)file_get_contents($path), true);
    if (is_array($loaded)) {
        $mode = (string)($loaded['mode'] ?? 'normal');
        if (in_array($mode, ['normal', 'maintenance', 'updating', 'disabled'], true)) {
            $data['mode'] = $mode;
            $data['message'] = (string)($loaded['message'] ?? '');
            $data['eta'] = (string)($loaded['eta'] ?? '');
            $data['updated_at'] = $loaded['updated_at'] ?? null;
        }
    }
}

// 允許已登入管理員繞過限制（僅於設定檔存在時檢查 session）
$isAdmin = false;
$cfgPath = __DIR__ . '/../../includes/config.php';
if ($data['mode'] !== 'normal' && is_file($cfgPath)) {
    try {
        require_once __DIR__ . '/../../includes/auth.php';
        $u = getCurrentUserFromDb();
        if ($u && ($u['status'] ?? '') === 'active' && in_array((string)$u['role'], ['admin', 'super_admin'], true)) {
            $isAdmin = true;
        }
    } catch (Throwable $e) {
        $isAdmin = false;
    }
}

echo json_encode([
    'ok' => true,
    'mode' => $data['mode'],
    'message' => $data['message'],
    'eta' => $data['eta'],
    'updated_at' => $data['updated_at'],
    'is_admin' => $isAdmin,
], JSON_UNESCAPED_UNICODE);
