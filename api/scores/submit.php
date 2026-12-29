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

$trackId = trim((string)($body['track_id'] ?? ''));
$mode = (string)($body['mode'] ?? '');
$modeValue = (int)($body['mode_value'] ?? 0);
$wpm = (float)($body['wpm'] ?? 0);
$rawWpm = (float)($body['raw_wpm'] ?? 0);
$accuracy = (float)($body['accuracy'] ?? 0);
$durationMs = (int)($body['duration_ms'] ?? 0);
$correctChars = (int)($body['correct_chars'] ?? 0);
$errorChars = (int)($body['error_chars'] ?? 0);
$wordCount = (int)($body['word_count'] ?? 0);

$validTracks = ['php', 'python', 'csharp', 'en_1200', 'en_7000'];
$validModes = ['time' => [15, 30, 60, 120], 'words' => [15, 30, 50, 100]];
if (!in_array($trackId, $validTracks, true)) {
    jsonResponse(['ok' => false, 'error' => 'track_id 不合法'], 400);
}
if (!isset($validModes[$mode]) || !in_array($modeValue, $validModes[$mode], true)) {
    jsonResponse(['ok' => false, 'error' => '練習模式或規格不合法'], 400);
}
if ($durationMs <= 0 || $correctChars < 0 || $errorChars < 0 || $wordCount < 0) {
    jsonResponse(['ok' => false, 'error' => '成績數值異常'], 400);
}

// 伺服器端重新計算 WPM、Raw WPM 與準確率，防止客戶端竄改分數
$totalChars = $correctChars + $errorChars;
$minutes = max(0.0166, $durationMs / 60000.0);
$serverWpm = round(($correctChars / 5.0) / $minutes, 2);
$serverRawWpm = round(($totalChars / 5.0) / $minutes, 2);
$serverAccuracy = $totalChars > 0 ? round(($correctChars / $totalChars) * 100.0, 2) : 0.0;

$mismatchFlag = (abs($wpm - $serverWpm) > 25.0 || abs($accuracy - $serverAccuracy) > 15.0);
$wpm = max(0.0, $serverWpm);
$rawWpm = max(0.0, $serverRawWpm);
$accuracy = max(0.0, min(100.0, $serverAccuracy));

// 基礎防作弊初篩：WPM 超過 220、平均單鍵間隔 < 28ms 或數值與伺服器計算差異過大標記為異常
$avgKeyMs = $totalChars > 0 ? ($durationMs / $totalChars) : 9999.0;
$isFlagged = ($mismatchFlag || $wpm > 220.0 || $rawWpm > 260.0 || ($totalChars >= 25 && $avgKeyMs < 28.0)) ? 1 : 0;

$pdo = getDb();
$pdo->beginTransaction();

try {
    $ins = $pdo->prepare(
        'INSERT INTO practice_records
         (user_id, track_id, mode, mode_value, wpm, raw_wpm, accuracy, duration_ms, correct_chars, error_chars, word_count, is_flagged)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $ins->execute([
        (int)$user['id'],
        $trackId,
        $mode,
        $modeValue,
        $wpm,
        $rawWpm,
        $accuracy,
        $durationMs,
        $correctChars,
        $errorChars,
        $wordCount,
        $isFlagged,
    ]);
    $recordId = (int)$pdo->lastInsertId();

    $isPr = false;
    $wpmDelta = 0.0;
    $timeDeltaSec = 0.0;
    $gainedXp = 0;

    if ($isFlagged === 0 && $correctChars > 0) {
        // 檢查是否刷新 PR
        $prStmt = $pdo->prepare(
            'SELECT id, best_wpm, best_duration_ms FROM user_personal_bests
             WHERE user_id = ? AND track_id = ? AND mode = ? AND mode_value = ? LIMIT 1'
        );
        $prStmt->execute([(int)$user['id'], $trackId, $mode, $modeValue]);
        $prevPr = $prStmt->fetch();

        if (!$prevPr) {
            $isPr = true;
            $insPr = $pdo->prepare(
                'INSERT INTO user_personal_bests
                 (user_id, track_id, mode, mode_value, best_wpm, best_duration_ms, best_accuracy, record_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insPr->execute([(int)$user['id'], $trackId, $mode, $modeValue, $wpm, $durationMs, $accuracy, $recordId]);
        } else {
            $prevWpm = (float)$prevPr['best_wpm'];
            $prevMs = (int)$prevPr['best_duration_ms'];
            if ($mode === 'time' && $wpm > $prevWpm) {
                $isPr = true;
                $wpmDelta = round($wpm - $prevWpm, 2);
            } elseif ($mode === 'words' && $durationMs < $prevMs) {
                $isPr = true;
                $timeDeltaSec = round(($durationMs - $prevMs) / 1000, 2);
                $wpmDelta = round($wpm - $prevWpm, 2);
            }

            if ($isPr) {
                $updPr = $pdo->prepare(
                    'UPDATE user_personal_bests
                     SET best_wpm = ?, best_duration_ms = ?, best_accuracy = ?, record_id = ?
                     WHERE id = ?'
                );
                $updPr->execute([max($wpm, $prevWpm), $durationMs, $accuracy, $recordId, (int)$prevPr['id']]);
            }
        }

        // XP 結算（對齊規格 §4.3）
        $accFactor = $accuracy < 80.0 ? 0.25 : ($accuracy / 100.0);
        $baseXp = (int)floor($wordCount * (0.6 + $accFactor * 0.8));
        $bonusXp = ($modeValue >= 30 && $wordCount >= 5) ? 8 : 0;
        $gainedXp = max(0, $baseXp + $bonusXp);

        $newXp = (int)$user['xp'] + $gainedXp;
        $newLevel = computeLevelFromXp($newXp);

        $updUser = $pdo->prepare('UPDATE users SET xp = ?, level = ? WHERE id = ?');
        $updUser->execute([$newXp, $newLevel, (int)$user['id']]);
    } else {
        $newXp = (int)$user['xp'];
        $newLevel = (int)$user['level'];
    }

    $pdo->commit();

    jsonResponse([
        'ok' => true,
        'record_id' => $recordId,
        'is_flagged' => $isFlagged === 1,
        'is_pr' => $isPr,
        'wpm_delta' => $wpmDelta,
        'time_delta_sec' => $timeDeltaSec,
        'gained_xp' => $gainedXp,
        'total_xp' => $newXp,
        'level' => $newLevel,
    ]);
} catch (Throwable $e) {
    $pdo->rollBack();
    jsonResponse(['ok' => false, 'error' => '儲存成績時發生錯誤'], 500);
}
