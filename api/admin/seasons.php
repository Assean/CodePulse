<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (isset($_GET['public']) && $_GET['public'] === '1') {
        $stmt = getDb()->query(
            'SELECT id, title, track_id, description, starts_at, ends_at
             FROM season_challenges
             WHERE is_active = 1 AND ends_at >= NOW()
             ORDER BY starts_at ASC LIMIT 3'
        );
        jsonResponse(['ok' => true, 'seasons' => $stmt->fetchAll()]);
    }
    requireRole(['admin', 'super_admin']);
    $stmt = getDb()->query('SELECT * FROM season_challenges ORDER BY id DESC LIMIT 50');
    jsonResponse(['ok' => true, 'seasons' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    $actor = requireRole(['admin', 'super_admin']);
    verifyCsrf();
    $body = readJsonInput();
    $title = mb_substr(trim((string)($body['title'] ?? '')), 0, 120, 'UTF-8');
    $trackId = trim((string)($body['track_id'] ?? 'php'));
    $desc = mb_substr(trim((string)($body['description'] ?? '')), 0, 255, 'UTF-8');
    $startsAt = trim((string)($body['starts_at'] ?? ''));
    $endsAt = trim((string)($body['ends_at'] ?? ''));

    if ($title === '' || !in_array($trackId, ['php', 'python', 'csharp', 'en_1200', 'en_7000'], true)) {
        jsonResponse(['ok' => false, 'error' => '請填寫活動標題並選擇合法軌道'], 400);
    }
    if ($startsAt === '' || $endsAt === '') {
        jsonResponse(['ok' => false, 'error' => '請選擇開始與結束時間'], 400);
    }
    $stmt = getDb()->prepare(
        'INSERT INTO season_challenges (title, track_id, description, starts_at, ends_at, is_active, created_by)
         VALUES (?, ?, ?, ?, ?, 1, ?)'
    );
    $stmt->execute([$title, $trackId, $desc, str_replace('T', ' ', $startsAt), str_replace('T', ' ', $endsAt), (int)$actor['id']]);
    $newId = (int)getDb()->lastInsertId();
    writeAdminLog((int)$actor['id'], 'season_create', 'season_challenge', (string)$newId, ['title' => $title, 'track_id' => $trackId]);
    jsonResponse(['ok' => true, 'id' => $newId], 201);
}

if ($method === 'DELETE') {
    $actor = requireRole(['admin', 'super_admin']);
    verifyCsrf();
    $body = readJsonInput();
    $id = (int)($body['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(['ok' => false, 'error' => 'id 不合法'], 400);
    }
    getDb()->prepare('DELETE FROM season_challenges WHERE id = ?')->execute([$id]);
    writeAdminLog((int)$actor['id'], 'season_delete', 'season_challenge', (string)$id, []);
    jsonResponse(['ok' => true]);
}

jsonResponse(['ok' => false, 'error' => '不支援的 HTTP 方法'], 405);
