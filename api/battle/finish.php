<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'error' => '不支援的 HTTP 方法'], 405);
}

$user = requireAuth();
verifyCsrf();
$body = readJsonInput();

$roomCode = strtoupper(trim((string)($body['room_code'] ?? '')));
$wpm = max(0.0, round((float)($body['wpm'] ?? 0), 2));
$accuracy = max(0.0, min(100.0, round((float)($body['accuracy'] ?? 0), 2)));
$durationMs = max(1, (int)($body['duration_ms'] ?? 0));

if (!preg_match('/^[A-Z0-9]{6}$/', $roomCode)) {
    jsonResponse(['ok' => false, 'error' => 'room_code 不合法'], 400);
}

$pdo = getDb();
$pdo->beginTransaction();

try {
    $stmt = $pdo->prepare('SELECT * FROM battle_rooms WHERE room_code = ? LIMIT 1');
    $stmt->execute([$roomCode]);
    $room = $stmt->fetch();

    if (!$room) {
        $pdo->rollBack();
        jsonResponse(['ok' => false, 'error' => '找不到此房間'], 404);
    }

    $roomId = (int)$room['id'];
    $userId = (int)$user['id'];

    $upd = $pdo->prepare(
        'UPDATE battle_participants
         SET wpm = ?, accuracy = ?, duration_ms = ?, finished_at = NOW()
         WHERE room_id = ? AND user_id = ?'
    );
    $upd->execute([$wpm, $accuracy, $durationMs, $roomId, $userId]);

    if ($upd->rowCount() === 0) {
        $chk = $pdo->prepare('SELECT id FROM battle_participants WHERE room_id = ? AND user_id = ? LIMIT 1');
        $chk->execute([$roomId, $userId]);
        if (!$chk->fetch()) {
            $pdo->rollBack();
            jsonResponse(['ok' => false, 'error' => '你不是此房間的參賽者'], 403);
        }
    }

    // 依 mode 重新計算名次
    $orderBy = ((string)$room['mode'] === 'words')
        ? 'ORDER BY duration_ms ASC, wpm DESC'
        : 'ORDER BY wpm DESC, accuracy DESC';

    $finStmt = $pdo->prepare(
        "SELECT id, user_id, wpm, accuracy, duration_ms, finished_at
         FROM battle_participants
         WHERE room_id = ? AND finished_at IS NOT NULL
         {$orderBy}"
    );
    $finStmt->execute([$roomId]);
    $finishedRows = $finStmt->fetchAll();

    $rank = 1;
    $setPlace = $pdo->prepare('UPDATE battle_participants SET placement = ? WHERE id = ?');
    foreach ($finishedRows as $r) {
        $setPlace->execute([$rank, (int)$r['id']]);
        $rank++;
    }

    // 若所有參賽者皆已完成，將房間狀態更新為 finished
    $totalStmt = $pdo->prepare('SELECT COUNT(*) AS cnt FROM battle_participants WHERE room_id = ?');
    $totalStmt->execute([$roomId]);
    $totalCount = (int)($totalStmt->fetch()['cnt'] ?? 0);

    if ($totalCount > 0 && count($finishedRows) >= $totalCount) {
        $pdo->prepare('UPDATE battle_rooms SET status = "finished", finished_at = NOW() WHERE id = ?')->execute([$roomId]);
    } elseif ((string)$room['status'] === 'waiting') {
        $pdo->prepare('UPDATE battle_rooms SET status = "playing", started_at = COALESCE(started_at, NOW()) WHERE id = ?')->execute([$roomId]);
    }

    // 查詢完整結算排行榜
    $standingsStmt = $pdo->prepare(
        'SELECT bp.user_id, u.display_name, u.level, bp.placement, bp.wpm, bp.accuracy, bp.duration_ms, bp.finished_at
         FROM battle_participants bp
         INNER JOIN users u ON u.id = bp.user_id
         WHERE bp.room_id = ?
         ORDER BY COALESCE(bp.placement, 99) ASC, bp.id ASC'
    );
    $standingsStmt->execute([$roomId]);
    $standings = $standingsStmt->fetchAll();

    $pdo->commit();

    jsonResponse([
        'ok' => true,
        'standings' => $standings,
    ]);
} catch (Throwable $e) {
    $pdo->rollBack();
    jsonResponse(['ok' => false, 'error' => '結算寫入失敗'], 500);
}
