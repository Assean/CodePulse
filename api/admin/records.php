<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    requireRole(['admin', 'super_admin']);
    $flaggedOnly = (string)($_GET['flagged'] ?? '1') === '1';
    $pdo = getDb();

    if ($flaggedOnly) {
        $stmt = $pdo->query(
            'SELECT pr.id, pr.user_id, u.display_name, u.email, pr.track_id, pr.mode, pr.mode_value,
                    pr.wpm, pr.raw_wpm, pr.accuracy, pr.duration_ms, pr.word_count, pr.is_flagged, pr.created_at
             FROM practice_records pr
             INNER JOIN users u ON u.id = pr.user_id
             WHERE pr.is_flagged = 1
             ORDER BY pr.created_at DESC
             LIMIT 100'
        );
    } else {
        $stmt = $pdo->query(
            'SELECT pr.id, pr.user_id, u.display_name, u.email, pr.track_id, pr.mode, pr.mode_value,
                    pr.wpm, pr.raw_wpm, pr.accuracy, pr.duration_ms, pr.word_count, pr.is_flagged, pr.created_at
             FROM practice_records pr
             INNER JOIN users u ON u.id = pr.user_id
             ORDER BY pr.created_at DESC
             LIMIT 100'
        );
    }

    jsonResponse(['ok' => true, 'records' => $stmt->fetchAll()]);
}

if ($method === 'PATCH') {
    $actor = requireRole(['admin', 'super_admin']);
    verifyCsrf();
    $body = readJsonInput();
    $recordId = (int)($body['record_id'] ?? 0);
    $isFlagged = (int)($body['is_flagged'] ?? 0) === 1 ? 1 : 0;

    if ($recordId <= 0) {
        jsonResponse(['ok' => false, 'error' => '無效的 record_id'], 400);
    }

    $pdo = getDb();
    $stmt = $pdo->prepare('UPDATE practice_records SET is_flagged = ? WHERE id = ?');
    $stmt->execute([$isFlagged, $recordId]);

    if ($stmt->rowCount() === 0) {
        jsonResponse(['ok' => false, 'error' => '找不到該筆成績'], 404);
    }

    writeAdminLog((int)$actor['id'], 'record_flag_toggle', 'practice_record', (string)$recordId, [
        'is_flagged' => $isFlagged,
    ]);

    jsonResponse(['ok' => true, 'record_id' => $recordId, 'is_flagged' => $isFlagged]);
}

if ($method === 'DELETE') {
    $actor = requireRole(['admin', 'super_admin']);
    verifyCsrf();
    $body = readJsonInput();
    $recordId = (int)($body['record_id'] ?? ($_GET['id'] ?? 0));

    if ($recordId <= 0) {
        jsonResponse(['ok' => false, 'error' => '無效的 record_id'], 400);
    }

    $pdo = getDb();
    $chk = $pdo->prepare('SELECT id, user_id, track_id, mode, mode_value, wpm, is_flagged FROM practice_records WHERE id = ? LIMIT 1');
    $chk->execute([$recordId]);
    $rec = $chk->fetch();
    if (!$rec) {
        jsonResponse(['ok' => false, 'error' => '找不到該筆成績'], 404);
    }

    $pdo->prepare('DELETE FROM practice_records WHERE id = ?')->execute([$recordId]);
    writeAdminLog((int)$actor['id'], 'record_delete', 'practice_record', (string)$recordId, $rec);

    jsonResponse(['ok' => true, 'deleted_id' => $recordId]);
}

jsonResponse(['ok' => false, 'error' => '不支援的 HTTP 方法'], 405);
