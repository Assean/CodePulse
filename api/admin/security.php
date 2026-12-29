<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    requireRole(['admin', 'super_admin']);
    $pdo = getDb();

    $suspicious = $pdo->query(
        'SELECT u.id, u.display_name, u.email, u.status,
                COUNT(pr.id) AS total_runs,
                SUM(pr.is_flagged) AS flagged_runs,
                MAX(pr.wpm) AS max_wpm
         FROM practice_records pr
         JOIN users u ON u.id = pr.user_id
         GROUP BY u.id, u.display_name, u.email, u.status
         HAVING flagged_runs > 0 OR total_runs >= 50
         ORDER BY flagged_runs DESC, total_runs DESC
         LIMIT 30'
    )->fetchAll();

    $blacklist = [];
    $warning = '';
    try {
        $blacklist = $pdo->query(
            'SELECT b.*, u.display_name AS creator_name
             FROM ip_blacklist b
             LEFT JOIN users u ON u.id = b.created_by
             ORDER BY b.id DESC LIMIT 100'
        )->fetchAll();
    } catch (PDOException $e) {
        if (str_contains($e->getMessage(), '1146') || $e->getCode() === '42S02') {
            $warning = '尚未建立 ip_blacklist 資料表，請至「更新管理」執行 P8 遷移 SQL（sql/migrations_p8.sql）';
        } else {
            throw $e;
        }
    }

    $resp = ['ok' => true, 'suspicious_users' => $suspicious, 'blacklist' => $blacklist];
    if ($warning !== '') {
        $resp['warning'] = $warning;
    }
    jsonResponse($resp);
}

if ($method === 'POST') {
    $actor = requireRole(['admin', 'super_admin']);
    verifyCsrf();
    $body = readJsonInput();
    $ip = trim((string)($body['ip_address'] ?? ''));
    $reason = mb_substr(trim((string)($body['reason'] ?? '')), 0, 255, 'UTF-8');
    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
        jsonResponse(['ok' => false, 'error' => '請輸入合法的 IPv4 或 IPv6 位址'], 400);
    }
    $stmt = getDb()->prepare(
        'INSERT INTO ip_blacklist (ip_address, reason, is_active, created_by)
         VALUES (?, ?, 1, ?)
         ON DUPLICATE KEY UPDATE reason = VALUES(reason), is_active = 1'
    );
    $stmt->execute([$ip, $reason, (int)$actor['id']]);
    writeAdminLog((int)$actor['id'], 'ip_block', 'ip_blacklist', $ip, ['reason' => $reason]);
    jsonResponse(['ok' => true], 201);
}

if ($method === 'DELETE') {
    $actor = requireRole(['admin', 'super_admin']);
    verifyCsrf();
    $body = readJsonInput();
    $id = (int)($body['id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(['ok' => false, 'error' => 'id 不合法'], 400);
    }
    getDb()->prepare('DELETE FROM ip_blacklist WHERE id = ?')->execute([$id]);
    writeAdminLog((int)$actor['id'], 'ip_unblock', 'ip_blacklist', (string)$id, []);
    jsonResponse(['ok' => true]);
}

jsonResponse(['ok' => false, 'error' => '不支援的 HTTP 方法'], 405);
