<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

const CODEPULSE_VERSION = '2.1.0';
const CODEPULSE_PHASE = 'P8.1';
const GITHUB_REPO = 'Assean/CodePulse';
const MAX_ZIP_BYTES = 8 * 1024 * 1024; // 8 MB

$rootDir = realpath(__DIR__ . '/../../');
$backupsDir = $rootDir . '/data/backups';
$historyFile = $backupsDir . '/history.json';
if (!is_dir($backupsDir)) {
    @mkdir($backupsDir, 0755, true);
}

function readUpdateHistory(string $file): array
{
    if (!is_file($file)) return [];
    $d = json_decode((string)file_get_contents($file), true);
    return is_array($d) ? $d : [];
}

function saveUpdateHistory(string $file, array $list): void
{
    @file_put_contents($file, json_encode(array_values($list), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n", LOCK_EX);
}

function isProtectedPath(string $rel): bool
{
    $norm = str_replace('\\', '/', ltrim($rel, '/'));
    $blockedExact = ['includes/config.php', 'install.php', 'data/maintenance.json', 'data/modules.json'];
    if (in_array(strtolower($norm), $blockedExact, true)) return true;
    if (str_starts_with(strtolower($norm), 'data/backups/')) return true;
    if (str_contains($norm, '../') || str_starts_with($norm, '/')) return true;
    return false;
}

function isAllowedEntry(string $rel, bool $allowCore): bool
{
    if (isProtectedPath($rel)) return false;
    $norm = str_replace('\\', '/', ltrim($rel, '/'));
    // Strip optional top-level "CodePulse/" wrapper folder
    if (str_starts_with($norm, 'CodePulse/')) {
        $norm = substr($norm, strlen('CodePulse/'));
    }
    if ($norm === '' || str_ends_with($norm, '/')) return false;
    if (isProtectedPath($norm)) return false;
    if (str_starts_with($norm, 'assets/') || str_starts_with($norm, 'data/')) return true;
    if ($allowCore) return true;
    return false;
}

function normalizeZipEntry(string $name): string
{
    $norm = str_replace('\\', '/', ltrim($name, '/'));
    if (str_starts_with($norm, 'CodePulse/')) {
        $norm = substr($norm, strlen('CodePulse/'));
    }
    return $norm;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    requireRole(['super_admin']);
    $settings = [];
    foreach (getDb()->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll() as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    jsonResponse([
        'ok' => true,
        'local_version' => CODEPULSE_VERSION,
        'local_phase' => CODEPULSE_PHASE,
        'db_version' => (string)($settings['app_version'] ?? '1.x'),
        'asset_cache_ver' => (string)($settings['asset_cache_ver'] ?? ''),
        'zip_supported' => class_exists('ZipArchive'),
        'backups' => readUpdateHistory($historyFile),
    ]);
}

if ($method === 'POST') {
    $actor = requireRole(['super_admin']);
    verifyCsrf();

    // Multipart ZIP upload: inspect or apply
    if (!empty($_FILES['update_zip'])) {
        if (!class_exists('ZipArchive')) {
            jsonResponse(['ok' => false, 'error' => '主機未啟用 ZipArchive 擴充套件'], 500);
        }
        $action = (string)($_POST['action'] ?? 'inspect');
        $allowCore = (string)($_POST['allow_core'] ?? '0') === '1';
        $file = $_FILES['update_zip'];
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            jsonResponse(['ok' => false, 'error' => '檔案上傳失敗'], 400);
        }
        if ((int)$file['size'] > MAX_ZIP_BYTES) {
            jsonResponse(['ok' => false, 'error' => '更新包超過 8 MB 限制'], 400);
        }
        if (strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION)) !== 'zip') {
            jsonResponse(['ok' => false, 'error' => '僅接受 .zip 更新包'], 400);
        }

        $zip = new ZipArchive();
        if ($zip->open((string)$file['tmp_name']) !== true) {
            jsonResponse(['ok' => false, 'error' => '無法讀取 ZIP 檔案'], 400);
        }

        $toUpdate = [];
        $toAdd = [];
        $skipped = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $rawName = (string)$zip->getNameIndex($i);
            if (str_ends_with($rawName, '/')) continue;
            $norm = normalizeZipEntry($rawName);
            if (!isAllowedEntry($rawName, $allowCore)) {
                $skipped[] = $norm;
                continue;
            }
            if (is_file($rootDir . '/' . $norm)) $toUpdate[] = $norm;
            else $toAdd[] = $norm;
        }

        if ($action === 'inspect') {
            $zip->close();
            jsonResponse([
                'ok' => true,
                'mode' => 'inspect',
                'update_count' => count($toUpdate),
                'add_count' => count($toAdd),
                'skip_count' => count($skipped),
                'to_update' => array_slice($toUpdate, 0, 50),
                'to_add' => array_slice($toAdd, 0, 50),
                'skipped' => array_slice($skipped, 0, 20),
            ]);
        }

        if ($action === 'apply') {
            if (count($toUpdate) === 0 && count($toAdd) === 0) {
                $zip->close();
                jsonResponse(['ok' => false, 'error' => '沒有符合條件的可更新檔案'], 400);
            }

            // 暫時切換為 updating 模式
            $maintPath = $rootDir . '/data/maintenance.json';
            $prevMaint = is_file($maintPath) ? (string)file_get_contents($maintPath) : null;
            @file_put_contents($maintPath, json_encode([
                'mode' => 'updating',
                'message' => '系統正在套用 ZIP 更新包，請稍候片刻。',
                'eta' => '',
                'updated_at' => date('Y-m-d H:i:s'),
                'updated_by' => (string)$actor['display_name'],
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n", LOCK_EX);

            // 自動備份將被覆蓋的舊檔案
            $bakId = 'bak_' . date('Ymd_His');
            $bakFile = $backupsDir . '/' . $bakId . '.zip';
            $bakZip = new ZipArchive();
            $bakMeta = ['id' => $bakId, 'created_at' => date('Y-m-d H:i:s'), 'by' => (string)$actor['display_name'], 'updated' => count($toUpdate), 'added' => count($toAdd), 'added_files' => $toAdd];
            if ($bakZip->open($bakFile, ZipArchive::OVERWRITE) === true) {
                foreach ($toUpdate as $rel) {
                    $bakZip->addFile($rootDir . '/' . $rel, $rel);
                }
                $bakZip->close();
            }

            // 寫入新檔案
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $rawName = (string)$zip->getNameIndex($i);
                if (str_ends_with($rawName, '/')) continue;
                if (!isAllowedEntry($rawName, $allowCore)) continue;
                $norm = normalizeZipEntry($rawName);
                $dest = $rootDir . '/' . $norm;
                $destDir = dirname($dest);
                if (!is_dir($destDir)) @mkdir($destDir, 0755, true);
                $content = $zip->getFromIndex($i);
                if ($content !== false) {
                    file_put_contents($dest, $content, LOCK_EX);
                }
            }
            $zip->close();

            // 保留最近 5 次備份
            $history = readUpdateHistory($historyFile);
            array_unshift($history, $bakMeta);
            while (count($history) > 5) {
                $old = array_pop($history);
                @unlink($backupsDir . '/' . ($old['id'] ?? '') . '.zip');
            }
            saveUpdateHistory($historyFile, $history);

            // 還原更新前網站模式
            if ($prevMaint !== null) @file_put_contents($maintPath, $prevMaint, LOCK_EX);
            else @unlink($maintPath);

            writeAdminLog((int)$actor['id'], 'zip_update_apply', 'updater', $bakId, ['updated' => count($toUpdate), 'added' => count($toAdd)]);
            jsonResponse(['ok' => true, 'backup' => $bakMeta, 'backups' => $history]);
        }

        $zip->close();
        jsonResponse(['ok' => false, 'error' => '未知的上傳動作'], 400);
    }

    // JSON actions: restore / delete backup / check_github / run_migrations / bump_cache
    $body = readJsonInput();
    $action = (string)($body['action'] ?? '');

    if ($action === 'restore_backup') {
        $bakId = basename((string)($body['id'] ?? ''));
        $history = readUpdateHistory($historyFile);
        $entry = null;
        foreach ($history as $h) {
            if (($h['id'] ?? '') === $bakId) { $entry = $h; break; }
        }
        $bakPath = $backupsDir . '/' . $bakId . '.zip';
        if (!$entry || !is_file($bakPath)) {
            jsonResponse(['ok' => false, 'error' => '找不到該備份檔'], 404);
        }
        $zip = new ZipArchive();
        if ($zip->open($bakPath) !== true) {
            jsonResponse(['ok' => false, 'error' => '無法開啟備份壓縮檔'], 500);
        }
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $rel = normalizeZipEntry((string)$zip->getNameIndex($i));
            if (isProtectedPath($rel)) continue;
            $dest = $rootDir . '/' . $rel;
            if (!is_dir(dirname($dest))) @mkdir(dirname($dest), 0755, true);
            $content = $zip->getFromIndex($i);
            if ($content !== false) file_put_contents($dest, $content, LOCK_EX);
        }
        $zip->close();
        foreach (($entry['added_files'] ?? []) as $af) {
            $af = normalizeZipEntry((string)$af);
            if (!isProtectedPath($af) && is_file($rootDir . '/' . $af)) @unlink($rootDir . '/' . $af);
        }
        writeAdminLog((int)$actor['id'], 'zip_update_restore', 'updater', $bakId, []);
        jsonResponse(['ok' => true, 'restored_id' => $bakId]);
    }

    if ($action === 'delete_backup') {
        $bakId = basename((string)($body['id'] ?? ''));
        $history = readUpdateHistory($historyFile);
        $history = array_values(array_filter($history, fn($h) => ($h['id'] ?? '') !== $bakId));
        @unlink($backupsDir . '/' . $bakId . '.zip');
        saveUpdateHistory($historyFile, $history);
        jsonResponse(['ok' => true, 'backups' => $history]);
    }

    if ($action === 'check_github') {
        $url = 'https://api.github.com/repos/' . GITHUB_REPO . '/commits/master';
        $raw = false;
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 8,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_USERAGENT => 'CodePulse-Updater/2.1',
            ]);
            $res = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($res !== false && $code === 200) $raw = $res;
        }
        if ($raw === false) {
            jsonResponse(['ok' => false, 'error' => '目前主機無法連線至 GitHub API，請直接使用上方 ZIP 更新包功能。'], 502);
        }
        $data = json_decode((string)$raw, true);
        jsonResponse([
            'ok' => true,
            'remote_sha' => substr((string)($data['sha'] ?? ''), 0, 7),
            'remote_message' => (string)($data['commit']['message'] ?? ''),
            'remote_date' => (string)($data['commit']['committer']['date'] ?? ''),
        ]);
    }

    if ($action === 'run_migrations') {
        $migPath = realpath(__DIR__ . '/../../sql/migrations_p8.sql');
        if ($migPath === false) jsonResponse(['ok' => false, 'error' => '找不到 sql/migrations_p8.sql'], 404);
        $sqlText = (string)file_get_contents($migPath);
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
        jsonResponse(['ok' => true, 'asset_cache_ver' => $newVer]);
    }

    jsonResponse(['ok' => false, 'error' => '未知的更新操作'], 400);
}

jsonResponse(['ok' => false, 'error' => '不支援的 HTTP 方法'], 405);
