<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $actor = requireRole(['admin', 'super_admin']);
    $q = trim((string)($_GET['q'] ?? ''));

    $pdo = getDb();
    if ($q !== '') {
        $like = '%' . $q . '%';
        $stmt = $pdo->prepare(
            'SELECT id, email, display_name, auth_provider, role, status, xp, level, created_at, last_login_at
             FROM users
             WHERE display_name LIKE ? OR email LIKE ?
             ORDER BY id DESC
             LIMIT 100'
        );
        $stmt->execute([$like, $like]);
    } else {
        $stmt = $pdo->query(
            'SELECT id, email, display_name, auth_provider, role, status, xp, level, created_at, last_login_at
             FROM users
             ORDER BY id DESC
             LIMIT 100'
        );
    }

    jsonResponse([
        'ok' => true,
        'actor_role' => (string)$actor['role'],
        'users' => $stmt->fetchAll(),
    ]);
}

if ($method === 'PATCH') {
    $actor = requireRole(['admin', 'super_admin']);
    verifyCsrf();
    $body = readJsonInput();

    $targetId = (int)($body['user_id'] ?? 0);
    $newStatus = isset($body['status']) ? (string)$body['status'] : null;
    $newRole = isset($body['role']) ? (string)$body['role'] : null;

    if ($targetId <= 0) {
        jsonResponse(['ok' => false, 'error' => '無效的 user_id'], 400);
    }

    $pdo = getDb();
    $stmt = $pdo->prepare('SELECT id, email, display_name, role, status FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$targetId]);
    $target = $stmt->fetch();

    if (!$target) {
        jsonResponse(['ok' => false, 'error' => '找不到該使用者'], 404);
    }

    $actorId = (int)$actor['id'];
    $actorRole = (string)$actor['role'];
    $targetRole = (string)$target['role'];

    // admin 不可操作 admin 或 super_admin，且不可變更角色
    if ($actorRole === 'admin') {
        if ($targetRole !== 'user') {
            jsonResponse(['ok' => false, 'error' => '管理員僅能停權或復原一般會員（user）'], 403);
        }
        if ($newRole !== null && $newRole !== $targetRole) {
            jsonResponse(['ok' => false, 'error' => '僅 super_admin 可以指派或拔除管理員角色'], 403);
        }
    }

    // 防呆：禁止本人停權或自我降級
    if ($targetId === $actorId) {
        if ($newStatus === 'suspended') {
            jsonResponse(['ok' => false, 'error' => '系統禁止停權本人帳號'], 400);
        }
        if ($newRole !== null && $newRole !== $targetRole) {
            jsonResponse(['ok' => false, 'error' => '系統禁止自我降級或變更自身角色'], 400);
        }
    }

    // 防呆：保護最後一位 active 的 super_admin
    if ($targetRole === 'super_admin' && ($newStatus === 'suspended' || ($newRole !== null && $newRole !== 'super_admin'))) {
        $cnt = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'super_admin' AND status = 'active'")->fetchColumn();
        if ($cnt <= 1) {
            jsonResponse(['ok' => false, 'error' => '系統禁止停權或降級最後一位活躍的 super_admin'], 400);
        }
    }

    $fields = [];
    $params = [];
    $changes = [];

    if ($newStatus !== null) {
        if (!in_array($newStatus, ['active', 'suspended'], true)) {
            jsonResponse(['ok' => false, 'error' => 'status 不合法'], 400);
        }
        $fields[] = 'status = ?';
        $params[] = $newStatus;
        $changes['status'] = ['from' => $target['status'], 'to' => $newStatus];
    }

    if ($newRole !== null) {
        if (!in_array($newRole, ['user', 'admin', 'super_admin'], true)) {
            jsonResponse(['ok' => false, 'error' => 'role 不合法'], 400);
        }
        if ($actorRole !== 'super_admin') {
            jsonResponse(['ok' => false, 'error' => '僅 super_admin 可變更角色'], 403);
        }
        $fields[] = 'role = ?';
        $params[] = $newRole;
        $changes['role'] = ['from' => $targetRole, 'to' => $newRole];
    }

    if (empty($fields)) {
        jsonResponse(['ok' => false, 'error' => '沒有要更新的欄位'], 400);
    }

    $params[] = $targetId;
    $sql = 'UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = ?';
    $pdo->prepare($sql)->execute($params);

    writeAdminLog($actorId, 'user_update', 'user', (string)$targetId, $changes);

    jsonResponse(['ok' => true, 'updated' => $changes]);
}

jsonResponse(['ok' => false, 'error' => '不支援的 HTTP 方法'], 405);
