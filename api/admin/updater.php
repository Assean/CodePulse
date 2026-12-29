<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

const CODEPULSE_VERSION = '2.0.0';
const CODEPULSE_PHASE = 'P8';
const GITHUB_REPO = 'Assean/CodePulse';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    requireRole(['super_admin']);
    $pdo = getDb();
    $settings = [];
    foreach ($pdo->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll() as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    $migPath = realpath(__DIR__ . '/../../sql/migrations_p8.sql');
    jsonResponse([
        'ok' => true,
        'local_version' => CODEPULSE_VERSION,
        'local_phase' => CODEPULSE_PHASE,
        'db_version' => (string)($settings['app_version'] ?? '1.x'),
        'asset_cache_ver' => (string)($settings['asset_cache_ver'] ?? ''),
        'migration_file_exists' => $migPath !== false,
        'github_repo' => GITHUB_REPO,
    ]);
}

if ($method === 'POST') {
    $actor = requireRole(['super_admin']);
    verifyCsrf();
    $body = readJsonInput();
    $action = (string)($body['action'] ?? '');

    if ($action === 'check_github') {
        $url = 'https://api.github.com/repos/' . GITHUB_REPO . '/commits/master';
        $raw = false;
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 8,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_USERAGENT => 'CodePulse-Updater/2.0',
            ]);
            $res = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($res !== false && $code === 200) {
                $raw = $res;
            }
        }
        if ($raw === false) {
            jsonResponse([
                'ok' => false,
                'error' => '目前主機無法連線至 GitHub API（免費主機可能封鎖對外連線），請直接至 GitHub 檢視最新版本。',
            ], 502);
        }
        $data = json_decode((string)$raw, true);
        jsonResponse([
            'ok' => true,
            'remote_sha' => substr((string)($data['sha'] ?? ''), 0, 7),
            'remote_message' => (string)($data['commit']['message'] ?? ''),
            'remote_date' => (string)($data['commit']['committer']['date'] ?? ''),
            'html_url' => (string)($data['html_url'] ?? ''),
        ]);
    }

    if ($action === 'run_migrations') {
        $migPath = realpath(__DIR__ . '/../../sql/migrations_p8.sql');
        if ($migPath === false) {
            jsonResponse(['ok' => false, 'error' => '找不到 sql/migrations_p8.sql'], 404);
        }
        $sqlText = (string)file_get_contents($migPath);
        // Split statements safely on semicolon + newline
        $parts = array_filter(array_map('trim', preg_split('/;\s*(\r?\n|$)/', $sqlText)));
        $pdo = getDb();
        $executed = 0;
        foreach ($parts as $stmtSql) {
            if ($stmtSql === '' || str_starts_with($stmtSql, '--')) continue;
            $pdo->exec($stmtSql);
            $executed++;
        }
        writeAdminLog((int)$actor['id'], 'system_migrate', 'sql', 'migrations_p8.sql', ['statements' => $executed]);
        jsonResponse(['ok' => true, 'executed' => $executed, 'version' => CODEPULSE_VERSION]);
    }

    if ($action === 'bump_cache') {
        $newVer = date('YmdHis');
        $stmt = getDb()->prepare(
            "INSERT INTO site_settings (setting_key, setting_value, updated_by)
             VALUES ('asset_cache_ver', ?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)"
        );
        $stmt->execute([$newVer, (int)$actor['id']]);
        writeAdminLog((int)$actor['id'], 'cache_bump', 'site_settings', 'asset_cache_ver', ['ver' => $newVer]);
        jsonResponse(['ok' => true, 'asset_cache_ver' => $newVer]);
    }

    jsonResponse(['ok' => false, 'error' => '未知的更新操作'], 400);
}

jsonResponse(['ok' => false, 'error' => '不支援的 HTTP 方法'], 405);
