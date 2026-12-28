<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

$method = $_SERVER['REQUEST_METHOD'];

// 公開 GET ?public=1 可供首頁顯示最新啟用公告；管理員可取得全部公告
if ($method === 'GET') {
    $pdo = getDb();
    if ((string)($_GET['public'] ?? '') === '1') {
        $stmt = $pdo->query(
            'SELECT id, title, content, created_at FROM announcements WHERE is_active = 1 ORDER BY created_at DESC LIMIT 3'
        );
        jsonResponse(['ok' => true, 'announcements' => $stmt->fetchAll()]);
    }

    requireRole(['admin', 'super_admin']);
    $stmt = $pdo->query(
        'SELECT a.id, a.title, a.content, a.is_active, a.created_at, a.updated_at, u.display_name AS author_name
         FROM announcements a
         INNER JOIN users u ON u.id = a.created_by
         ORDER BY a.created_at DESC
         LIMIT 50'
    );
    jsonResponse(['ok' => true, 'announcements' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    $actor = requireRole(['admin', 'super_admin']);
    verifyCsrf();
    $body = readJsonInput();

    $title = mb_substr(trim((string)($body['title'] ?? '')), 0, 120, 'UTF-8');
    $content = trim((string)($body['content'] ?? ''));
    $isActive = isset($body['is_active']) ? ((int)$body['is_active'] === 1 ? 1 : 0) : 1;

    if ($title === '' || $content === '') {
        jsonResponse(['ok' => false, 'error' => '公告標題與內容不可為空'], 400);
    }

    $pdo = getDb();
    $ins = $pdo->prepare('INSERT INTO announcements (title, content, is_active, created_by) VALUES (?, ?, ?, ?)');
    $ins->execute([$title, $content, $isActive, (int)$actor['id']]);
    $newId = (int)$pdo->lastInsertId();

    writeAdminLog((int)$actor['id'], 'announcement_create', 'announcement', (string)$newId, ['title' => $title]);
    jsonResponse(['ok' => true, 'id' => $newId], 201);
}

if ($method === 'PATCH') {
    $actor = requireRole(['admin', 'super_admin']);
    verifyCsrf();
    $body = readJsonInput();

    $id = (int)($body['id'] ?? 0);
    $title = mb_substr(trim((string)($body['title'] ?? '')), 0, 120, 'UTF-8');
    $content = trim((string)($body['content'] ?? ''));
    $isActive = (int)($body['is_active'] ?? 1) === 1 ? 1 : 0;

    if ($id <= 0 || $title === '' || $content === '') {
        jsonResponse(['ok' => false, 'error' => '參數不完整'], 400);
    }

    $pdo = getDb();
    $pdo->prepare('UPDATE announcements SET title = ?, content = ?, is_active = ? WHERE id = ?')
        ->execute([$title, $content, $isActive, $id]);

    writeAdminLog((int)$actor['id'], 'announcement_update', 'announcement', (string)$id, ['title' => $title, 'is_active' => $isActive]);
    jsonResponse(['ok' => true, 'id' => $id]);
}

if ($method === 'DELETE') {
    $actor = requireRole(['admin', 'super_admin']);
    verifyCsrf();
    $body = readJsonInput();
    $id = (int)($body['id'] ?? 0);

    if ($id <= 0) {
        jsonResponse(['ok' => false, 'error' => '無效的公告 id'], 400);
    }

    getDb()->prepare('DELETE FROM announcements WHERE id = ?')->execute([$id]);
    writeAdminLog((int)$actor['id'], 'announcement_delete', 'announcement', (string)$id);
    jsonResponse(['ok' => true, 'deleted_id' => $id]);
}

jsonResponse(['ok' => false, 'error' => '不支援的 HTTP 方法'], 405);
