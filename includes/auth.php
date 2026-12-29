<?php
declare(strict_types=1);

/**
 * CodePulse — Session、CSRF、RBAC 權限守衛與共用工具
 */

require_once __DIR__ . '/db.php';

// 確保 /api/ 端點不會把 PHP HTML 錯誤 (<br /><b>...) 直接回傳給前端 fetch().json()
if (strpos((string)($_SERVER['SCRIPT_NAME'] ?? ''), '/api/') !== false) {
    ini_set('display_errors', '0');
    set_exception_handler(static function (Throwable $e): void {
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
        }
        $msg = '伺服器內部錯誤';
        if ($e instanceof PDOException && str_contains($e->getMessage(), '1146')) {
            $msg = '資料表尚未建立，請先到「更新管理」執行資料庫遷移（sql/migrations_p8.sql）';
        }
        echo json_encode(['ok' => false, 'error' => $msg], JSON_UNESCAPED_UNICODE);
        exit;
    });
}

function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $cfg = loadAppConfig();
    $sessionName = (string)($cfg['session_name'] ?? 'codepulse_sess');
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443')
        || (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');

    session_name($sessionName);
    session_set_cookie_params([
        'lifetime' => 60 * 60 * 24 * 7,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $isHttps,
    ]);
    session_start();
}

function getCsrfToken(): string
{
    startSecureSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['csrf_token'];
}

function verifyCsrf(): void
{
    startSecureSession();
    $headerToken = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $sessionToken = (string)($_SESSION['csrf_token'] ?? '');
    if ($sessionToken === '' || !hash_equals($sessionToken, $headerToken)) {
        jsonResponse(['ok' => false, 'error' => 'CSRF 驗證失敗，請重新整理頁面後再試'], 403);
    }
}

function jsonResponse(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function readJsonInput(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        jsonResponse(['ok' => false, 'error' => '無效的 JSON 請求內容'], 400);
    }
    return $data;
}

function getCurrentUserFromDb(): ?array
{
    startSecureSession();
    $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
    if ($userId <= 0) {
        return null;
    }

    $stmt = getDb()->prepare(
        'SELECT id, google_sub, email, display_name, avatar_url, auth_provider, role, status, xp, level, created_at, last_login_at
         FROM users WHERE id = ? LIMIT 1'
    );
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function requireAuth(): array
{
    $user = getCurrentUserFromDb();
    if ($user === null) {
        jsonResponse(['ok' => false, 'error' => '請先登入帳號'], 401);
    }
    if (($user['status'] ?? '') !== 'active') {
        jsonResponse(['ok' => false, 'error' => '此帳號已被停權，請聯絡網站管理員'], 403);
    }
    return $user;
}

function requireRole(array $allowedRoles): array
{
    $user = requireAuth();
    // 一律以資料庫即時查詢到的最新 role 為準
    if (!in_array((string)$user['role'], $allowedRoles, true)) {
        jsonResponse(['ok' => false, 'error' => '權限不足'], 403);
    }
    return $user;
}

function formatPublicUser(array $user): array
{
    return [
        'id' => (int)$user['id'],
        'email' => (string)$user['email'],
        'display_name' => (string)$user['display_name'],
        'avatar_url' => $user['avatar_url'] !== null ? (string)$user['avatar_url'] : null,
        'auth_provider' => (string)$user['auth_provider'],
        'role' => (string)$user['role'],
        'xp' => (int)$user['xp'],
        'level' => (int)$user['level'],
    ];
}

function nextLevelXp(int $level): int
{
    return (int)floor(100 * $level * 1.15);
}

function computeLevelFromXp(int $totalXp): int
{
    $level = 1;
    $remaining = max(0, $totalXp);
    while (true) {
        $need = nextLevelXp($level);
        if ($remaining >= $need) {
            $remaining -= $need;
            $level++;
        } else {
            return $level;
        }
    }
}

function writeAdminLog(int $actorUserId, string $action, string $targetType, ?string $targetId = null, array $detail = []): void
{
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $stmt = getDb()->prepare(
        'INSERT INTO admin_logs (actor_user_id, action, target_type, target_id, detail_json, ip_address)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $actorUserId,
        $action,
        $targetType,
        $targetId,
        json_encode($detail, JSON_UNESCAPED_UNICODE),
        $ip,
    ]);
}

/**
 * 透過 Google 官方 tokeninfo 端點驗證 ID Token（零 Composer 依賴）。
 * 注意：若主機封鎖對外 HTTPS 連線（部分免費主機限制），會回傳 null 並請改用 Email 備援登入。
 */
function verifyGoogleIdToken(string $idToken, string $expectedClientId): ?array
{
    if ($idToken === '' || $expectedClientId === '') {
        return null;
    }

    $url = 'https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($idToken);
    $raw = false;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $res = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($res !== false && $code === 200) {
            $raw = $res;
        }
    } elseif (ini_get('allow_url_fopen')) {
        $ctx = stream_context_create(['http' => ['timeout' => 8], 'ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
        $res = @file_get_contents($url, false, $ctx);
        if ($res !== false) {
            $raw = $res;
        }
    }

    if ($raw === false) {
        return null;
    }

    $payload = json_decode((string)$raw, true);
    if (!is_array($payload)) {
        return null;
    }

    $iss = (string)($payload['iss'] ?? '');
    $aud = (string)($payload['aud'] ?? '');
    $exp = (int)($payload['exp'] ?? 0);
    $emailVerified = ($payload['email_verified'] ?? '') === 'true' || ($payload['email_verified'] ?? false) === true;

    if (!in_array($iss, ['accounts.google.com', 'https://accounts.google.com'], true)) {
        return null;
    }
    if (!hash_equals($expectedClientId, $aud)) {
        return null;
    }
    if ($exp < time()) {
        return null;
    }
    if (!$emailVerified || empty($payload['sub']) || empty($payload['email'])) {
        return null;
    }

    return $payload;
}

function getSiteMaintenanceState(): array
{
    $path = __DIR__ . '/../data/maintenance.json';
    $default = ['mode' => 'normal', 'message' => '', 'eta' => '', 'updated_at' => null, 'updated_by' => null];
    if (!is_file($path)) {
        return $default;
    }
    $loaded = json_decode((string)file_get_contents($path), true);
    if (!is_array($loaded)) {
        return $default;
    }
    $mode = (string)($loaded['mode'] ?? 'normal');
    if (!in_array($mode, ['normal', 'maintenance', 'updating', 'disabled'], true)) {
        $mode = 'normal';
    }
    $loaded['mode'] = $mode;
    return array_merge($default, $loaded);
}

function enforceSiteModeForApi(?array $user = null): void
{
    $state = getSiteMaintenanceState();
    if ($state['mode'] === 'normal') {
        return;
    }
    if ($user !== null && in_array((string)($user['role'] ?? ''), ['admin', 'super_admin'], true)) {
        return;
    }
    jsonResponse([
        'ok' => false,
        'error' => '網站目前處於 ' . $state['mode'] . ' 模式，暫停受理請求',
        'site_mode' => $state['mode'],
    ], 503);
}
