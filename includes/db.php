<?php
declare(strict_types=1);

/**
 * CodePulse — PDO 資料庫連線單例
 */

function loadAppConfig(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $configPath = __DIR__ . '/config.php';
    if (!is_file($configPath)) {
        http_response_code(503);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => false,
            'error' => '尚未完成安裝設定，請先執行 install.php 建立 includes/config.php',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $loaded = require $configPath;
    if (!is_array($loaded)) {
        throw new RuntimeException('config.php 格式錯誤');
    }
    $config = $loaded;
    return $config;
}

function getDb(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $cfg = loadAppConfig()['db'];
    $charset = $cfg['charset'] ?? 'utf8mb4';
    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        $cfg['host'],
        $cfg['name'],
        $charset
    );

    $pdo = new PDO($dsn, (string)$cfg['user'], (string)$cfg['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}
