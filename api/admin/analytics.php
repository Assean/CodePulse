<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    requireRole(['admin', 'super_admin']);
    $pdo = getDb();

    // 近 14 日每日練習次數
    $dailyStmt = $pdo->query(
        "SELECT DATE(created_at) AS d, COUNT(*) AS cnt, ROUND(AVG(wpm), 1) AS avg_wpm
         FROM practice_records
         WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) AND is_flagged = 0
         GROUP BY DATE(created_at)
         ORDER BY d ASC"
    );
    $daily = $dailyStmt->fetchAll();

    // 各軌道熱門度與平均 WPM
    $trackStmt = $pdo->query(
        "SELECT track_id, COUNT(*) AS cnt, ROUND(AVG(wpm), 1) AS avg_wpm, ROUND(AVG(accuracy), 1) AS avg_acc
         FROM practice_records
         WHERE is_flagged = 0
         GROUP BY track_id
         ORDER BY cnt DESC"
    );
    $tracks = $trackStmt->fetchAll();

    jsonResponse([
        'ok' => true,
        'daily' => $daily,
        'tracks' => $tracks,
    ]);
}

if ($method === 'POST') {
    $actor = requireRole(['admin', 'super_admin']);
    verifyCsrf();
    $body = readJsonInput();
    if (($body['action'] ?? '') !== 'rebuild_prs') {
        jsonResponse(['ok' => false, 'error' => '未知的操作'], 400);
    }

    $pdo = getDb();
    $pdo->beginTransaction();
    try {
        $pdo->exec('DELETE FROM user_personal_bests');
        $rows = $pdo->query(
            'SELECT id, user_id, track_id, mode, mode_value, wpm, duration_ms, accuracy
             FROM practice_records
             WHERE is_flagged = 0
             ORDER BY user_id ASC, track_id ASC, mode ASC, mode_value ASC, wpm DESC, duration_ms ASC'
        )->fetchAll();

        $seen = [];
        $ins = $pdo->prepare(
            'INSERT INTO user_personal_bests
             (user_id, track_id, mode, mode_value, best_wpm, best_duration_ms, best_accuracy, record_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $rebuilt = 0;
        foreach ($rows as $r) {
            $key = $r['user_id'] . '|' . $r['track_id'] . '|' . $r['mode'] . '|' . $r['mode_value'];
            if (isset($seen[$key])) continue;
            $seen[$key] = true;
            $ins->execute([
                (int)$r['user_id'],
                (string)$r['track_id'],
                (string)$r['mode'],
                (int)$r['mode_value'],
                (float)$r['wpm'],
                (int)$r['duration_ms'],
                (float)$r['accuracy'],
                (int)$r['id'],
            ]);
            $rebuilt++;
        }
        $pdo->commit();
        writeAdminLog((int)$actor['id'], 'leaderboard_rebuild', 'user_personal_bests', null, ['rebuilt_rows' => $rebuilt]);
        jsonResponse(['ok' => true, 'rebuilt_rows' => $rebuilt]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        jsonResponse(['ok' => false, 'error' => '重建排行榜失敗'], 500);
    }
}

jsonResponse(['ok' => false, 'error' => '不支援的 HTTP 方法'], 405);
