<?php
declare(strict_types=1);

/**
 * CodePulse — 題庫 JSON 驗證 CLI 腳本
 * 用法：php scripts/validate_banks.php
 * 檢查項目：
 *  1. data/tracks.json 是否存在且為合法 JSON
 *  2. 各軌道 JSON 檔案是否存在且語法合法
 *  3. meta / items 必填欄位完整性
 *  4. 重複 id 或重複 term 偵測
 *  5. gloss 長度建議檢查（超過 12 字發出警告）
 */

$rootDir = dirname(__DIR__);
$dataDir = $rootDir . DIRECTORY_SEPARATOR . 'data';
$tracksFile = $dataDir . DIRECTORY_SEPARATOR . 'tracks.json';

if (!is_file($tracksFile)) {
    fwrite(STDERR, "[ERROR] 找不到索引檔：data/tracks.json\n");
    exit(1);
}

$rawIndex = file_get_contents($tracksFile);
$indexData = json_decode((string)$rawIndex, true);
if (!is_array($indexData) || !isset($indexData['tracks']) || !is_array($indexData['tracks'])) {
    fwrite(STDERR, "[ERROR] data/tracks.json 格式不合法或缺少 tracks 陣列\n");
    exit(1);
}

$strLen = static function (string $s): int {
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
};

$errors = 0;
$warnings = 0;

echo "=== CodePulse 題庫驗證開始 ===\n";

foreach ($indexData['tracks'] as $trackMeta) {
    $trackId = (string)($trackMeta['track_id'] ?? '');
    if ($trackId === '') {
        echo "[ERROR] tracks.json 中有項目缺少 track_id\n";
        $errors++;
        continue;
    }

    $filePath = $dataDir . DIRECTORY_SEPARATOR . $trackId . '.json';
    if (!is_file($filePath)) {
        echo "[ERROR] [{$trackId}] 找不到檔案：data/{$trackId}.json\n";
        $errors++;
        continue;
    }

    $payload = json_decode((string)file_get_contents($filePath), true);
    if (!is_array($payload)) {
        echo "[ERROR] [{$trackId}] JSON 解析失敗：data/{$trackId}.json\n";
        $errors++;
        continue;
    }

    // Check meta
    $requiredMeta = ['track_id', 'name', 'track_type', 'version', 'updated_at'];
    if (!isset($payload['meta']) || !is_array($payload['meta'])) {
        echo "[ERROR] [{$trackId}] 缺少 meta 區塊\n";
        $errors++;
        continue;
    }
    foreach ($requiredMeta as $field) {
        if (!isset($payload['meta'][$field]) || trim((string)$payload['meta'][$field]) === '') {
            echo "[ERROR] [{$trackId}] meta 缺少必填欄位：{$field}\n";
            $errors++;
        }
    }

    if (!isset($payload['items']) || !is_array($payload['items']) || count($payload['items']) === 0) {
        echo "[ERROR] [{$trackId}] items 為空或格式不合法\n";
        $errors++;
        continue;
    }

    $trackType = (string)($payload['meta']['track_type'] ?? 'code');
    $seenIds = [];
    $seenTerms = [];

    foreach ($payload['items'] as $idx => $item) {
        if (!is_array($item)) {
            echo "[ERROR] [{$trackId}] items[{$idx}] 不是物件\n";
            $errors++;
            continue;
        }
        foreach (['id', 'term', 'gloss', 'category', 'level'] as $req) {
            if (!array_key_exists($req, $item) || $item[$req] === '' || $item[$req] === null) {
                echo "[ERROR] [{$trackId}] items[{$idx}] 缺少欄位：{$req}\n";
                $errors++;
            }
        }

        $id = $item['id'] ?? null;
        if ($id !== null) {
            if (isset($seenIds[$id])) {
                echo "[ERROR] [{$trackId}] 發現重複 id：{$id}\n";
                $errors++;
            }
            $seenIds[$id] = true;
        }

        $term = trim((string)($item['term'] ?? ''));
        $termKey = $trackType === 'vocab' ? strtolower($term) : $term;
        if ($term !== '') {
            if (isset($seenTerms[$termKey])) {
                echo "[ERROR] [{$trackId}] 發現重複 term：{$term}\n";
                $errors++;
            }
            $seenTerms[$termKey] = true;
        }

        $gloss = trim((string)($item['gloss'] ?? ''));
        if ($strLen($gloss) > 12) {
            echo "[WARN]  [{$trackId}] term '{$term}' 的 gloss 超過 12 字（目前 {$strLen($gloss)} 字）：{$gloss}\n";
            $warnings++;
        }
    }

    $itemCount = count($payload['items']);
    echo "[OK]    [{$trackId}] {$itemCount} 筆詞彙檢查完畢\n";
}

echo "==============================\n";
echo "總計：{$errors} 個錯誤，{$warnings} 個警告\n";

exit($errors > 0 ? 1 : 0);
