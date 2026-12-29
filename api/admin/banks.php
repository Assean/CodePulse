<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

$allowedTracks = ['php', 'python', 'csharp', 'en_1200', 'en_7000'];
$dataDir = realpath(__DIR__ . '/../../data');
if ($dataDir === false) {
    jsonResponse(['ok' => false, 'error' => '找不到 data 目錄'], 500);
}

$method = $_SERVER['REQUEST_METHOD'];

function readTrackFile(string $dataDir, string $trackId): array
{
    $path = $dataDir . '/' . $trackId . '.json';
    if (!is_file($path)) {
        jsonResponse(['ok' => false, 'error' => '題庫檔案不存在'], 404);
    }
    $decoded = json_decode((string)file_get_contents($path), true);
    if (!is_array($decoded) || !isset($decoded['items']) || !is_array($decoded['items'])) {
        jsonResponse(['ok' => false, 'error' => '題庫 JSON 格式錯誤'], 500);
    }
    return $decoded;
}

function saveTrackAndSync(string $dataDir, string $trackId, array $data): void
{
    $data['meta']['updated_at'] = date('Y-m-d');
    $path = $dataDir . '/' . $trackId . '.json';
    if (file_put_contents($path, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n", LOCK_EX) === false) {
        jsonResponse(['ok' => false, 'error' => '無法寫入題庫檔案，請檢查 data/ 目錄權限'], 500);
    }
    $tracksPath = $dataDir . '/tracks.json';
    if (is_file($tracksPath)) {
        $tracks = json_decode((string)file_get_contents($tracksPath), true);
        if (is_array($tracks) && isset($tracks['tracks']) && is_array($tracks['tracks'])) {
            foreach ($tracks['tracks'] as &$t) {
                if (($t['track_id'] ?? '') === $trackId) {
                    $t['count'] = count($data['items']);
                }
            }
            unset($t);
            $tracks['updated_at'] = date('Y-m-d');
            @file_put_contents($tracksPath, json_encode($tracks, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n", LOCK_EX);
        }
    }
}

if ($method === 'GET') {
    requireRole(['admin', 'super_admin']);
    $trackId = trim((string)($_GET['track'] ?? 'php'));
    if (!in_array($trackId, $allowedTracks, true)) {
        jsonResponse(['ok' => false, 'error' => '不合法的軌道 ID'], 400);
    }
    $q = mb_strtolower(trim((string)($_GET['q'] ?? '')), 'UTF-8');
    $data = readTrackFile($dataDir, $trackId);
    $items = $data['items'];
    if ($q !== '') {
        $items = array_values(array_filter($items, function ($it) use ($q) {
            return mb_strpos(mb_strtolower((string)($it['term'] ?? ''), 'UTF-8'), $q) !== false
                || mb_strpos(mb_strtolower((string)($it['gloss'] ?? ''), 'UTF-8'), $q) !== false
                || mb_strpos(mb_strtolower((string)($it['category'] ?? ''), 'UTF-8'), $q) !== false;
        }));
    }
    jsonResponse([
        'ok' => true,
        'track' => $trackId,
        'meta' => $data['meta'] ?? [],
        'total_count' => count($data['items']),
        'items' => array_slice($items, 0, 200),
        'writable' => is_writable($dataDir . '/' . $trackId . '.json'),
    ]);
}

if ($method === 'POST') {
    $actor = requireRole(['admin', 'super_admin']);
    verifyCsrf();
    $body = readJsonInput();
    $trackId = trim((string)($body['track'] ?? ''));
    $term = trim((string)($body['term'] ?? ''));
    $gloss = trim((string)($body['gloss'] ?? ''));
    $category = trim((string)($body['category'] ?? 'general'));
    $level = max(1, min(3, (int)($body['level'] ?? 1)));

    if (!in_array($trackId, $allowedTracks, true)) {
        jsonResponse(['ok' => false, 'error' => '不合法的軌道 ID'], 400);
    }
    if ($term === '' || $gloss === '') {
        jsonResponse(['ok' => false, 'error' => '詞彙與釋義不可為空'], 400);
    }
    if (mb_strlen($gloss, 'UTF-8') > 12) {
        jsonResponse(['ok' => false, 'error' => '簡短釋義不得超過 12 個字元'], 400);
    }

    $data = readTrackFile($dataDir, $trackId);
    foreach ($data['items'] as $it) {
        if ((string)($it['term'] ?? '') === $term) {
            jsonResponse(['ok' => false, 'error' => '此軌道已存在相同詞彙：' . $term], 409);
        }
    }
    $maxId = 0;
    foreach ($data['items'] as $it) {
        $maxId = max($maxId, (int)($it['id'] ?? 0));
    }
    $newItem = [
        'id' => $maxId + 1,
        'term' => $term,
        'gloss' => $gloss,
        'category' => $category !== '' ? mb_substr($category, 0, 24, 'UTF-8') : 'general',
        'level' => $level,
    ];
    $data['items'][] = $newItem;
    saveTrackAndSync($dataDir, $trackId, $data);
    writeAdminLog((int)$actor['id'], 'bank_add', 'track', $trackId, $newItem);
    jsonResponse(['ok' => true, 'item' => $newItem, 'total_count' => count($data['items'])], 201);
}

if ($method === 'PATCH') {
    $actor = requireRole(['admin', 'super_admin']);
    verifyCsrf();
    $body = readJsonInput();
    $trackId = trim((string)($body['track'] ?? ''));
    $id = (int)($body['id'] ?? 0);
    $term = trim((string)($body['term'] ?? ''));
    $gloss = trim((string)($body['gloss'] ?? ''));
    $category = trim((string)($body['category'] ?? 'general'));
    $level = max(1, min(3, (int)($body['level'] ?? 1)));

    if (!in_array($trackId, $allowedTracks, true) || $id <= 0) {
        jsonResponse(['ok' => false, 'error' => '參數不合法'], 400);
    }
    if ($term === '' || $gloss === '' || mb_strlen($gloss, 'UTF-8') > 12) {
        jsonResponse(['ok' => false, 'error' => '詞彙不可為空，且釋義不得超過 12 字'], 400);
    }

    $data = readTrackFile($dataDir, $trackId);
    $found = false;
    foreach ($data['items'] as &$it) {
        if ((int)($it['id'] ?? 0) !== $id && (string)($it['term'] ?? '') === $term) {
            jsonResponse(['ok' => false, 'error' => '此軌道已存在其他相同詞彙'], 409);
        }
        if ((int)($it['id'] ?? 0) === $id) {
            $it['term'] = $term;
            $it['gloss'] = $gloss;
            $it['category'] = $category !== '' ? mb_substr($category, 0, 24, 'UTF-8') : 'general';
            $it['level'] = $level;
            $found = true;
        }
    }
    unset($it);
    if (!$found) {
        jsonResponse(['ok' => false, 'error' => '找不到該題目 ID'], 404);
    }
    saveTrackAndSync($dataDir, $trackId, $data);
    writeAdminLog((int)$actor['id'], 'bank_edit', 'track', $trackId, ['id' => $id, 'term' => $term]);
    jsonResponse(['ok' => true]);
}

if ($method === 'DELETE') {
    $actor = requireRole(['admin', 'super_admin']);
    verifyCsrf();
    $body = readJsonInput();
    $trackId = trim((string)($body['track'] ?? ''));
    $id = (int)($body['id'] ?? 0);

    if (!in_array($trackId, $allowedTracks, true) || $id <= 0) {
        jsonResponse(['ok' => false, 'error' => '參數不合法'], 400);
    }
    $data = readTrackFile($dataDir, $trackId);
    $before = count($data['items']);
    $data['items'] = array_values(array_filter($data['items'], fn($it) => (int)($it['id'] ?? 0) !== $id));
    if (count($data['items']) === $before) {
        jsonResponse(['ok' => false, 'error' => '找不到該題目 ID'], 404);
    }
    saveTrackAndSync($dataDir, $trackId, $data);
    writeAdminLog((int)$actor['id'], 'bank_delete', 'track', $trackId, ['id' => $id]);
    jsonResponse(['ok' => true, 'total_count' => count($data['items'])]);
}

jsonResponse(['ok' => false, 'error' => '不支援的 HTTP 方法'], 405);
