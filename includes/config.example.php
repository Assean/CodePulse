<?php
declare(strict_types=1);

/**
 * CodePulse 環境設定範本
 * 請複製為 includes/config.php（或使用 install.php 自動產生）
 * 切勿將 includes/config.php 提交至公開 GitHub 儲存庫！
 */

return [
    'app_env' => 'production', // local | production
    'app_url' => 'https://codepulse.gt.tc',

    // MySQL 連線設定（InfinityFree 請填入主機控制台的 MySQL Hostname）
    'db' => [
        'host' => '127.0.0.1',
        'name' => 'codepulse_db',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],

    // Google Identity Services OAuth 2.0 Client ID（免綁卡、免 Billing）
    'google_client_id' => '',

    // Ably API Key（預留給 Phase 3 即時對戰 Token Auth，私鑰僅留後端）
    'ably_api_key' => '',

    // Session 名稱
    'session_name' => 'codepulse_sess',
];
