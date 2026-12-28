<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['ok' => false, 'error' => '不支援的 HTTP 方法'], 405);
}

// 僅 super_admin 可檢視稽核日誌
requireRole(['super_admin']);

$limit = max(1, min(100, (int)($_GET['limit'] ?? 50)));
$offset = max(0, (int)($_GET['offset'] ?? 0));

$pdo = getDb();
$stmt = $pdo->prepare(
    'SELECT l.id, l.actor_user_id, u.display_name AS actor_name, u.email AS actor_email,
            l.action, l.target_type, l.target_id, l.detail_json, l.ip_address, l.created_at
     FROM admin_logs l
     LEFT JOIN users u ON u.id = l.actor_user_id
     ORDER BY l.created_at DESC
     LIMIT ? OFFSET ?'
);
$stmt->bindValue(1, $limit, PDO::PARAM_INT);
$stmt->bindValue(2, $offset, PDO::PARAM_INT);
$stmt->execute();

jsonResponse([
    'ok' => true,
    'logs' => $stmt->fetchAll(),
]);
