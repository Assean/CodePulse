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

$trackId = trim((string)($body['track_id'] ?? 'php'));
$mode = (string)($body['mode'] ?? 'words');
$modeValue = (int)($body['mode_value'] ?? 30);

$validModes = ['time' => [15, 30, 60, 120], 'words' => [15, 30, 50, 100]];
if (!preg_match('/^[a-z0-9_]{2,32}$/', $trackId)) {
    jsonResponse(['ok' => false, 'error' => 'track_id 不合法'], 400);
}
if (!isset($validModes[$mode]) || !in_array($modeValue, $validModes[$mode], true)) {
    jsonResponse(['ok' => false, 'error' => '對戰模式或規格不合法'], 400);
}

$pdo = getDb();
$alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
$roomCode = '';

for ($attempt = 0; $attempt < 8; $attempt++) {
    $candidate = '';
    for ($i = 0; $i < 6; $i++) {
        $candidate .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    $chk = $pdo->prepare('SELECT id FROM battle_rooms WHERE room_code = ? LIMIT 1');
    $chk->execute([$candidate]);
    if (!$chk->fetch()) {
        $roomCode = $candidate;
        break;
    }
}

if ($roomCode === '') {
    jsonResponse(['ok' => false, 'error' => '無法產生不重複的房間代碼，請稍後再試'], 500);
}

// 32-bit unsigned integer seed for synchronized Fisher-Yates shuffle across clients
$seed = random_int(1, 2147483647);

$pdo->beginTransaction();
try {
    $ins = $pdo->prepare(
        'INSERT INTO battle_rooms (room_code, host_user_id, track_id, mode, mode_value, seed, status)
         VALUES (?, ?, ?, ?, ?, ?, "waiting")'
    );
    $ins->execute([$roomCode, (int)$user['id'], $trackId, $mode, $modeValue, $seed]);
    $roomId = (int)$pdo->lastInsertId();

    $insPart = $pdo->prepare(
        'INSERT INTO battle_participants (room_id, user_id) VALUES (?, ?)'
    );
    $insPart->execute([$roomId, (int)$user['id']]);

    $pdo->commit();

    jsonResponse([
        'ok' => true,
        'room' => [
            'id' => $roomId,
            'room_code' => $roomCode,
            'host_user_id' => (int)$user['id'],
            'track_id' => $trackId,
            'mode' => $mode,
            'mode_value' => $modeValue,
            'seed' => $seed,
            'status' => 'waiting',
        ],
    ], 201);
} catch (Throwable $e) {
    $pdo->rollBack();
    jsonResponse(['ok' => false, 'error' => '建立對戰房間失敗'], 500);
}
