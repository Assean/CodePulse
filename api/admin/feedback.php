<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    requireRole(['admin', 'super_admin']);
    $status = trim((string)($_GET['status'] ?? ''));
    $params = [];
    $sql = 'SELECT f.*, u.display_name AS user_name
            FROM feedback_tickets f
            LEFT JOIN users u ON u.id = f.user_id';
    if (in_array($status, ['pending', 'fixed', 'ignored'], true)) {
        $sql .= ' WHERE f.status = ?';
        $params[] = $status;
    }
    $sql .= ' ORDER BY f.id DESC LIMIT 100';
    $stmt = getDb()->prepare($sql);
    $stmt->execute($params);
    jsonResponse(['ok' => true, 'tickets' => $stmt->fetchAll()]);
}

// 允許前台訪客或會員送出回饋單
if ($method === 'POST') {
    $body = readJsonInput();
    $user = getCurrentUserFromDb();
    $category = (string)($body['category'] ?? 'bank_typo');
    if (!in_array($category, ['bank_typo', 'bug', 'feature', 'other'], true)) {
        $category = 'other';
    }
    $trackId = trim((string)($body['track_id'] ?? ''));
    if ($trackId !== '' && !in_array($trackId, ['php', 'python', 'csharp', 'en_1200', 'en_7000'], true)) {
        $trackId = '';
    }
    $email = trim((string)($body['contact_email'] ?? ''));
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(['ok' => false, 'error' => '聯絡 Email 格式不正確'], 400);
    }
    $subject = mb_substr(trim((string)($body['subject'] ?? '')), 0, 120, 'UTF-8');
    $message = mb_substr(trim((string)($body['message'] ?? '')), 0, 2000, 'UTF-8');
    if ($subject === '' || $message === '') {
        jsonResponse(['ok' => false, 'error' => '主旨與內容不可為空'], 400);
    }
    $stmt = getDb()->prepare(
        'INSERT INTO feedback_tickets (user_id, contact_email, category, track_id, subject, message)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $user ? (int)$user['id'] : null,
        $email !== '' ? $email : null,
        $category,
        $trackId !== '' ? $trackId : null,
        $subject,
        $message,
    ]);
    jsonResponse(['ok' => true, 'id' => (int)getDb()->lastInsertId()], 201);
}

if ($method === 'PATCH') {
    $actor = requireRole(['admin', 'super_admin']);
    verifyCsrf();
    $body = readJsonInput();
    $id = (int)($body['id'] ?? 0);
    $status = (string)($body['status'] ?? '');
    $note = mb_substr(trim((string)($body['admin_note'] ?? '')), 0, 500, 'UTF-8');
    if ($id <= 0 || !in_array($status, ['pending', 'fixed', 'ignored'], true)) {
        jsonResponse(['ok' => false, 'error' => '參數不合法'], 400);
    }
    $stmt = getDb()->prepare('UPDATE feedback_tickets SET status = ?, admin_note = ?, handled_by = ? WHERE id = ?');
    $stmt->execute([$status, $note, (int)$actor['id'], $id]);
    writeAdminLog((int)$actor['id'], 'feedback_update', 'feedback_ticket', (string)$id, ['status' => $status]);
    jsonResponse(['ok' => true]);
}

if ($method === 'DELETE') {
    $actor = requireRole(['admin', 'super_admin']);
    verifyCsrf();
    $body = readJsonInput();
    $id = (int)($body['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(['ok' => false, 'error' => 'id 不合法'], 400);
    }
    getDb()->prepare('DELETE FROM feedback_tickets WHERE id = ?')->execute([$id]);
    writeAdminLog((int)$actor['id'], 'feedback_delete', 'feedback_ticket', (string)$id, []);
    jsonResponse(['ok' => true]);
}

jsonResponse(['ok' => false, 'error' => '不支援的 HTTP 方法'], 405);
