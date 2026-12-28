<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

$trackId = trim((string)($_GET['track_id'] ?? 'php'));
$mode = (string)($_GET['mode'] ?? 'time');
$modeValue = (int)($_GET['mode_value'] ?? 30);

$validModes = ['time' => [15, 30, 60, 120], 'words' => [15, 30, 50, 100]];
if (!preg_match('/^[a-z0-9_]{2,32}$/', $trackId)) {
    jsonResponse(['ok' => false, 'error' => 'track_id 不合法'], 400);
}
if (!isset($validModes[$mode]) || !in_array($modeValue, $validModes[$mode], true)) {
    jsonResponse(['ok' => false, 'error' => '模式參數不合法'], 400);
}

$orderClause = $mode === 'words'
    ? 'ORDER BY pb.best_duration_ms ASC, pb.best_wpm DESC'
    : 'ORDER BY pb.best_wpm DESC, pb.best_accuracy DESC';

$sql = "SELECT
            u.display_name,
            u.avatar_url,
            u.level,
            pb.best_wpm,
            pb.best_duration_ms,
            pb.best_accuracy,
            pb.updated_at
        FROM user_personal_bests pb
        INNER JOIN users u ON u.id = pb.user_id
        INNER JOIN practice_records pr ON pr.id = pb.record_id
        WHERE pb.track_id = ?
          AND pb.mode = ?
          AND pb.mode_value = ?
          AND u.status = 'active'
          AND pr.is_flagged = 0
        {$orderClause}
        LIMIT 50";

$stmt = getDb()->prepare($sql);
$stmt->execute([$trackId, $mode, $modeValue]);
$rows = $stmt->fetchAll();

jsonResponse([
    'ok' => true,
    'track_id' => $trackId,
    'mode' => $mode,
    'mode_value' => $modeValue,
    'entries' => $rows,
]);
