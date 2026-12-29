<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    requireRole(['admin', 'super_admin']);
    $status = trim((string)($_GET['status'] ?? ''));
    $pdo = getDb();
    $params = [];
    $sql = 'SELECT r.id, r.room_code, r.track_id, r.mode, r.mode_value, r.status, r.created_at,
                   u.display_name AS host_name,
                   (SELECT COUNT(*) FROM battle_participants bp WHERE bp.room_id = r.id) AS player_count
            FROM battle_rooms r
            LEFT JOIN users u ON u.id = r.host_user_id';
    if (in_array($status, ['waiting', 'countdown', 'playing', 'finished', 'closed'], true)) {
        $sql .= ' WHERE r.status = ?';
        $params[] = $status;
    }
    $sql .= ' ORDER BY r.id DESC LIMIT 80';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    jsonResponse(['ok' => true, 'rooms' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    $actor = requireRole(['admin', 'super_admin']);
    verifyCsrf();
    $body = readJsonInput();
    $action = (string)($body['action'] ?? '');
    $pdo = getDb();

    if ($action === 'cleanup_stale') {
        $hours = max(1, min(168, (int)($body['hours'] ?? 6)));
        $stmt = $pdo->prepare(
            "UPDATE battle_rooms SET status = 'closed', finished_at = NOW()
             WHERE status IN ('waiting', 'countdown', 'playing')
               AND created_at < DATE_SUB(NOW(), INTERVAL ? HOUR)"
        );
        $stmt->execute([$hours]);
        $affected = $stmt->rowCount();
        writeAdminLog((int)$actor['id'], 'battle_cleanup', 'battle_room', null, ['hours' => $hours, 'closed' => $affected]);
        jsonResponse(['ok' => true, 'closed_count' => $affected]);
    }

    if ($action === 'close_room') {
        $roomId = (int)($body['room_id'] ?? 0);
        if ($roomId <= 0) {
            jsonResponse(['ok' => false, 'error' => 'room_id 不合法'], 400);
        }
        $stmt = $pdo->prepare("UPDATE battle_rooms SET status = 'closed', finished_at = NOW() WHERE id = ?");
        $stmt->execute([$roomId]);
        writeAdminLog((int)$actor['id'], 'battle_close', 'battle_room', (string)$roomId, []);
        jsonResponse(['ok' => true]);
    }

    jsonResponse(['ok' => false, 'error' => '未知的操作'], 400);
}

if ($method === 'DELETE') {
    $actor = requireRole(['admin', 'super_admin']);
    verifyCsrf();
    $body = readJsonInput();
    $roomId = (int)($body['room_id'] ?? 0);
    if ($roomId <= 0) {
        jsonResponse(['ok' => false, 'error' => 'room_id 不合法'], 400);
    }
    $stmt = getDb()->prepare('DELETE FROM battle_rooms WHERE id = ?');
    $stmt->execute([$roomId]);
    writeAdminLog((int)$actor['id'], 'battle_delete', 'battle_room', (string)$roomId, []);
    jsonResponse(['ok' => true]);
}

jsonResponse(['ok' => false, 'error' => '不支援的 HTTP 方法'], 405);
