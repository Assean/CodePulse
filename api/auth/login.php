<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'error' => '不支援的 HTTP 方法'], 405);
}

$body = readJsonInput();
$email = strtolower(trim((string)($body['email'] ?? '')));
$password = (string)($body['password'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    jsonResponse(['ok' => false, 'error' => '請輸入正確的 Email 與密碼'], 400);
}

$pdo = getDb();
$stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || empty($user['password_hash']) || !password_verify($password, (string)$user['password_hash'])) {
    jsonResponse(['ok' => false, 'error' => '帳號或密碼錯誤'], 401);
}

if (($user['status'] ?? '') !== 'active') {
    jsonResponse(['ok' => false, 'error' => '此帳號已被停權，請聯絡網站管理員'], 403);
}

$upd = $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?');
$upd->execute([(int)$user['id']]);

startSecureSession();
session_regenerate_id(true);
$_SESSION['user_id'] = (int)$user['id'];

jsonResponse([
    'ok' => true,
    'user' => formatPublicUser($user),
    'csrf_token' => getCsrfToken(),
]);
