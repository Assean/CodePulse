<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'error' => '不支援的 HTTP 方法'], 405);
}

$user = requireAuth();
verifyCsrf();
$body = readJsonInput();
$items = $body['best_scores'] ?? [];

if (!is_array($items) || count($items) === 0) {
    jsonResponse(['ok' => true, 'merged_count' => 0]);
}

$validModes = ['time' => [15, 30, 60, 120], 'words' => [15, 30, 50, 100]];
$pdo = getDb();
$mergedCount = 0;

$pdo->beginTransaction();
try {
    foreach (array_slice($items, 0, 50) as $entry) {
        if (!is_array($entry)) continue;
        $trackId = trim((string)($entry['trackId'] ?? ''));
        $mode = (string)($entry['mode'] ?? '');
        $modeValue = (int)($entry['modeValue'] ?? 0);
        $bestWpm = round((float)($entry['bestWpm'] ?? 0), 2);
        $bestMs = (int)($entry['bestDurationMs'] ?? 0);
        $bestAcc = max(0.0, min(100.0, round((float)($entry['bestAccuracy'] ?? 0), 2)));

        if ($trackId === '' || !preg_match('/^[a-z0-9_]{2,32}$/', $trackId)) continue;
        if (!isset($validModes[$mode]) || !in_array($modeValue, $validModes[$mode], true)) continue;
        if ($bestWpm <= 0 || $bestWpm > 220 || $bestMs <= 0) continue;

        $prStmt = $pdo->prepare(
            'SELECT id, best_wpm, best_duration_ms FROM user_personal_bests
             WHERE user_id = ? AND track_id = ? AND mode = ? AND mode_value = ? LIMIT 1'
        );
        $prStmt->execute([(int)$user['id'], $trackId, $mode, $modeValue]);
        $prev = $prStmt->fetch();

        $shouldImport = !$prev
            || ($mode === 'time' && $bestWpm > (float)$prev['best_wpm'])
            || ($mode === 'words' && $bestMs < (int)$prev['best_duration_ms']);

        if (!$shouldImport) continue;

        $estCorrect = max(1, (int)round(($bestWpm * 5) * ($bestMs / 60000)));
        $insRec = $pdo->prepare(
            'INSERT INTO practice_records
             (user_id, track_id, mode, mode_value, wpm, raw_wpm, accuracy, duration_ms, correct_chars, error_chars, word_count, is_flagged)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, 0)'
        );
        $insRec->execute([
            (int)$user['id'],
            $trackId,
            $mode,
            $modeValue,
            $bestWpm,
            $bestWpm,
            $bestAcc,
            $bestMs,
            $estCorrect,
            $mode === 'words' ? $modeValue : max(1, (int)round($estCorrect / 5)),
        ]);
        $recId = (int)$pdo->lastInsertId();

        if (!$prev) {
            $insPr = $pdo->prepare(
                'INSERT INTO user_personal_bests
                 (user_id, track_id, mode, mode_value, best_wpm, best_duration_ms, best_accuracy, record_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insPr->execute([(int)$user['id'], $trackId, $mode, $modeValue, $bestWpm, $bestMs, $bestAcc, $recId]);
        } else {
            $updPr = $pdo->prepare(
                'UPDATE user_personal_bests SET best_wpm = ?, best_duration_ms = ?, best_accuracy = ?, record_id = ? WHERE id = ?'
            );
            $updPr->execute([$bestWpm, $bestMs, $bestAcc, $recId, (int)$prev['id']]);
        }

        $mergedCount++;
    }

    $pdo->commit();
    jsonResponse(['ok' => true, 'merged_count' => $mergedCount]);
} catch (Throwable $e) {
    $pdo->rollBack();
    jsonResponse(['ok' => false, 'error' => '匯入本機紀錄失敗'], 500);
}
