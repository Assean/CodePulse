<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'error' => '不支援的 HTTP 方法'], 405);
}

$user = requireAuth();
verifyCsrf();
enforceSiteModeForApi($user);
$body = readJsonInput();

$roomCode = strtoupper(trim((string)($body['room_code'] ?? '')));
if (!preg_match('/^[A-Z0-9]{6}$/', $roomCode)) {
    jsonResponse(['ok' => false, 'error' => '請輸入 6 碼房間代碼'], 400);
}

$pdo = getDb();
$stmt = $pdo->prepare('SELECT * FROM battle_rooms WHERE room_code = ? LIMIT 1');
$stmt->execute([$roomCode]);
$room = $stmt->fetch();

if (!$room) {
    jsonResponse(['ok' => false, 'error' => '找不到此房間代碼'], 404);
}
if (in_array((string)$room['status'], ['finished', 'closed'], true)) {
    jsonResponse(['ok' => false, 'error' => '此房間對戰已結束或已關閉'], 409);
}

$roomId = (int)$room['id'];
$userId = (int)$user['id'];

// 檢查目前是否已在房間內
$checkMe = $pdo->prepare('SELECT id FROM battle_participants WHERE room_id = ? AND user_id = ? LIMIT 1');
$checkMe->execute([$roomId, $userId]);
$alreadyIn = (bool)$checkMe->fetch();

if (!$alreadyIn) {
    if ((string)$room['status'] !== 'waiting') {
        jsonResponse(['ok' => false, 'error' => '比賽已經開始，無法中途加入'], 409);
    }

    $cntStmt = $pdo->prepare('SELECT COUNT(*) AS cnt FROM battle_participants WHERE room_id = ?');
    $cntStmt->execute([$roomId]);
    $count = (int)($cntStmt->fetch()['cnt'] ?? 0);
    if ($count >= 2) {
        jsonResponse(['ok' => false, 'error' => '此房間人數已滿（目前支援 1v1 對戰）'], 409);
    }

    $ins = $pdo->prepare('INSERT INTO battle_participants (room_id, user_id) VALUES (?, ?)');
    $ins->execute([$roomId, $userId]);
}

$partStmt = $pdo->prepare(
    'SELECT bp.user_id, u.display_name, u.level, u.avatar_url, bp.placement, bp.wpm, bp.accuracy, bp.duration_ms
     FROM battle_participants bp
     INNER JOIN users u ON u.id = bp.user_id
     WHERE bp.room_id = ?
     ORDER BY bp.id ASC'
);
$partStmt->execute([$roomId]);
$participants = $partStmt->fetchAll();

jsonResponse([
    'ok' => true,
    'room' => [
        'id' => $roomId,
        'room_code' => (string)$room['room_code'],
        'host_user_id' => (int)$room['host_user_id'],
        'track_id' => (string)$room['track_id'],
        'mode' => (string)$room['mode'],
        'mode_value' => (int)$room['mode_value'],
        'seed' => (int)$room['seed'],
        'status' => (string)$room['status'],
    ],
    'participants' => $participants,
]);
