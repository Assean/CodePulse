<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

$cfg = loadAppConfig();
$user = getCurrentUserFromDb();
$csrf = getCsrfToken();

if ($user === null || ($user['status'] ?? '') !== 'active') {
    jsonResponse([
        'ok' => true,
        'authenticated' => false,
        'google_client_id' => (string)($cfg['google_client_id'] ?? ''),
        'csrf_token' => $csrf,
    ]);
}

// 順便附上雲端 PR 供個人頁直接顯示
$stmt = getDb()->prepare(
    'SELECT track_id, mode, mode_value, best_wpm, best_duration_ms, best_accuracy, updated_at
     FROM user_personal_bests
     WHERE user_id = ?
     ORDER BY best_wpm DESC'
);
$stmt->execute([(int)$user['id']]);
$prs = $stmt->fetchAll();

jsonResponse([
    'ok' => true,
    'authenticated' => true,
    'user' => formatPublicUser($user),
    'personal_bests' => $prs,
    'google_client_id' => (string)($cfg['google_client_id'] ?? ''),
    'csrf_token' => $csrf,
]);
