<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'error' => '不支援的 HTTP 方法'], 405);
}

$cfg = loadAppConfig();
$clientId = trim((string)($cfg['google_client_id'] ?? ''));
if ($clientId === '') {
    jsonResponse(['ok' => false, 'error' => '尚未設定 Google OAuth Client ID，請先使用 Email 登入或於 config.php 填入設定'], 503);
}

$body = readJsonInput();
$credential = trim((string)($body['credential'] ?? ''));
if ($credential === '') {
    jsonResponse(['ok' => false, 'error' => '缺少 Google ID Token'], 400);
}

$payload = verifyGoogleIdToken($credential, $clientId);
if ($payload === null) {
    jsonResponse(['ok' => false, 'error' => 'Google 驗證失敗或主機無法連線至 Google 驗證服務'], 401);
}

$googleSub = (string)$payload['sub'];
$email = strtolower(trim((string)$payload['email']));
$displayName = mb_substr(trim((string)($payload['name'] ?? explode('@', $email)[0])), 0, 50, 'UTF-8');
$avatarUrl = isset($payload['picture']) ? substr((string)$payload['picture'], 0, 500) : null;

$pdo = getDb();

// 1. 先查 google_sub
$stmt = $pdo->prepare('SELECT * FROM users WHERE google_sub = ? LIMIT 1');
$stmt->execute([$googleSub]);
$user = $stmt->fetch();

if (!$user) {
    // 2. 若相同 email 已存在，綁定 google_sub 並將 auth_provider 升級為 both
    $stmt2 = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt2->execute([$email]);
    $existingByEmail = $stmt2->fetch();

    if ($existingByEmail) {
        $newProvider = $existingByEmail['auth_provider'] === 'local' ? 'both' : (string)$existingByEmail['auth_provider'];
        $upd = $pdo->prepare(
            'UPDATE users SET google_sub = ?, avatar_url = COALESCE(avatar_url, ?), auth_provider = ?, last_login_at = NOW() WHERE id = ?'
        );
        $upd->execute([$googleSub, $avatarUrl, $newProvider, (int)$existingByEmail['id']]);
        $stmt->execute([$googleSub]);
        $user = $stmt->fetch();
    } else {
        // 3. 自動註冊新會員（固定為 user 角色）
        $ins = $pdo->prepare(
            'INSERT INTO users (google_sub, email, display_name, avatar_url, auth_provider, role, status, xp, level, last_login_at)
             VALUES (?, ?, ?, ?, "google", "user", "active", 0, 1, NOW())'
        );
        $ins->execute([$googleSub, $email, $displayName !== '' ? $displayName : 'CodePulse Player', $avatarUrl]);
        $newId = (int)$pdo->lastInsertId();
        $stmtId = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $stmtId->execute([$newId]);
        $user = $stmtId->fetch();
    }
} else {
    if (($user['status'] ?? '') !== 'active') {
        jsonResponse(['ok' => false, 'error' => '此帳號已被停權，請聯絡網站管理員'], 403);
    }
    $upd = $pdo->prepare('UPDATE users SET last_login_at = NOW(), avatar_url = COALESCE(?, avatar_url) WHERE id = ?');
    $upd->execute([$avatarUrl, (int)$user['id']]);
}

startSecureSession();
session_regenerate_id(true);
$_SESSION['user_id'] = (int)$user['id'];

jsonResponse([
    'ok' => true,
    'user' => formatPublicUser($user),
    'csrf_token' => getCsrfToken(),
]);
