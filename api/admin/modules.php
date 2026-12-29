<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

$path = __DIR__ . '/../../data/modules.json';
$method = $_SERVER['REQUEST_METHOD'];

function readModulesFile(string $path): array
{
    if (!is_file($path)) {
        return [];
    }
    $data = json_decode((string)file_get_contents($path), true);
    return is_array($data) ? $data : [];
}

if ($method === 'GET') {
    requireRole(['admin', 'super_admin']);
    jsonResponse(['ok' => true, 'modules' => readModulesFile($path), 'writable' => is_writable(dirname($path))]);
}

if ($method === 'PATCH' || $method === 'POST') {
    $actor = requireRole(['super_admin']);
    verifyCsrf();
    $body = readJsonInput();
    $key = trim((string)($body['key'] ?? ''));
    $enabled = !empty($body['enabled']);
    $modules = readModulesFile($path);
    if (!isset($modules[$key])) {
        jsonResponse(['ok' => false, 'error' => '找不到該模組'], 404);
    }
    $modules[$key]['enabled'] = $enabled;
    if (file_put_contents($path, json_encode($modules, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n", LOCK_EX) === false) {
        jsonResponse(['ok' => false, 'error' => '無法寫入 data/modules.json'], 500);
    }
    writeAdminLog((int)$actor['id'], 'module_toggle', 'module', $key, ['enabled' => $enabled]);
    jsonResponse(['ok' => true, 'modules' => $modules]);
}

jsonResponse(['ok' => false, 'error' => '不支援的 HTTP 方法'], 405);
