<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'error' => '不支援的 HTTP 方法'], 405);
}

$body = readJsonInput();
$displayName = mb_substr(trim((string)($body['display_name'] ?? '')), 0, 50, 'UTF-8');
$email = strtolower(trim((string)($body['email'] ?? '')));
$password = (string)($body['password'] ?? '');

if ($displayName === '') {
    jsonResponse(['ok' => false, 'error' => '請輸入顯示暱稱'], 400);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(['ok' => false, 'error' => 'Email 格式不正確'], 400);
}
if (strlen($password) < 8) {
    jsonResponse(['ok' => false, 'error' => '密碼長度至少需要 8 個字元'], 400);
}

$pdo = getDb();
$check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
$check->execute([$email]);
if ($check->fetch()) {
    jsonResponse(['ok' => false, 'error' => '此 Email 已被註冊，請直接登入'], 409);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$ins = $pdo->prepare(
    'INSERT INTO users (email, password_hash, display_name, auth_provider, role, status, xp, level, last_login_at)
     VALUES (?, ?, ?, "local", "user", "active", 0, 1, NOW())'
);
$ins->execute([$email, $hash, $displayName]);
$userId = (int)$pdo->lastInsertId();

startSecureSession();
session_regenerate_id(true);
$_SESSION['user_id'] = $userId;

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$userId]);
$user = $stmt->fetch();

jsonResponse([
    'ok' => true,
    'user' => formatPublicUser($user),
    'csrf_token' => getCsrfToken(),
], 201);
