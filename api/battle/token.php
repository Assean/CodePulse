<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'error' => '不支援的 HTTP 方法'], 405);
}

$user = requireAuth();
verifyCsrf();

$cfg = loadAppConfig();
$apiKey = trim((string)($cfg['ably_api_key'] ?? ''));

if ($apiKey === '' || strpos($apiKey, ':') === false) {
    jsonResponse([
        'ok' => true,
        'provider' => 'none',
        'message' => '尚未在 includes/config.php 設定 ably_api_key，目前僅提供本機房間建立與同題種子模擬。',
    ]);
}

[$keyName, $keySecret] = explode(':', $apiKey, 2);
$clientId = 'cp_' . (int)$user['id'];
$timestamp = (int)floor(microtime(true) * 1000);
$ttl = 3600000; // 1 hour
$nonce = bin2hex(random_bytes(8));
$capability = json_encode(['codepulse:battle:*' => ['publish', 'subscribe', 'presence']], JSON_UNESCAPED_SLASHES);

// 依照 Ably TokenRequest 規格產生 HMAC-SHA256 簽章（零 Composer 依賴）
$signText = implode("\n", [
    $keyName,
    (string)$ttl,
    $capability,
    $clientId,
    (string)$timestamp,
    $nonce,
    '',
]);

$mac = base64_encode(hash_hmac('sha256', $signText, $keySecret, true));

jsonResponse([
    'ok' => true,
    'provider' => 'ably',
    'token_request' => [
        'keyName' => $keyName,
        'ttl' => $ttl,
        'capability' => $capability,
        'clientId' => $clientId,
        'timestamp' => $timestamp,
        'nonce' => $nonce,
        'mac' => $mac,
    ],
]);
