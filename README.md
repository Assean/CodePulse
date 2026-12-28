# CodePulse（代碼脈動）— Phase 3

> **Type the syntax. Feel the flow.**  
> 程式語法與英文單字極速練習器｜邊敲邊記．突破極限．即時對戰（100% 免費・免綁卡路線）

## 目前進度（Phase 3 分支）

| 階段 | 狀態 | 核心內容 |
| :--- | :--- | :--- |
| **Phase 1** | ✅ 已完成 | 深色等寬介面、SVG Logo、五大軌道 JSON 題庫、Fisher-Yates 洗牌、計時／字數雙模式、次標題三段切換、Web Audio 音效、`localStorage` 紀錄與 `validate_banks.php` |
| **Phase 2** | ✅ 已完成 | `sql/schema.sql`（MariaDB 相容調整）、`install.php` 一鍵安裝精靈、Google OAuth 2.0＋備援 Email 登入／註冊、防作弊初篩、訪客 PR 同步、Top 50 排行榜、`leaderboard.html` 與 `profile.html` |
| **Phase 3** | ✅ 已完成 | Ably Free Token Auth（零 Composer）、`RealtimeAdapter`（450ms 節流）、Seeded PRNG 同題同步、6 碼開房、`battle.html` 與 `api/battle/` 四支 API |
| **Phase 4** | ⏳ 規劃中 | `admin/` 三層 RBAC 管理後台（`user` / `admin` / `super_admin`）、異常成績複核、`admin_logs` 稽核介面與完整題庫擴充 |

## 專案目錄結構（Phase 1–3）

```text
CodePulse/
├── index.html                    # 主練習頁（靜態鏡像入口）
├── battle.html                   # 1v1 即時好友對戰頁（Phase 3）
├── leaderboard.html              # 全站 Top 50 排行榜頁（Phase 2）
├── profile.html                  # 會員登入／註冊／PR 同步頁（Phase 2）
├── install.php                   # 一次性資料庫安裝精靈（安裝完成後請刪除）
├── assets/
│   ├── css/style.css             # 深石板藍 + 霓虹青主題樣式
│   ├── img/logo.svg              # 純 SVG 脈衝品牌標誌
│   └── js/
│       ├── typing-engine.js      # Fisher-Yates 洗牌、Seeded PRNG、WPM / XP 計算
│       ├── sound.js              # Web Audio API 機械鍵盤音效
│       ├── realtime-adapter.js   # Ably 即時連線抽象層（450ms 節流，Phase 3）
│       └── app.js                # 主練習頁狀態管理、題庫載入與雲端自動送分
├── data/                         # 內建獨立 JSON 題庫（靜態快取）
│   ├── tracks.json               # 軌道索引總表
│   ├── php.json                  # PHP 常用語法（40 詞）
│   ├── python.json               # Python 常用語法（40 詞）
│   ├── csharp.json               # C# 常用語法（40 詞）
│   ├── en_1200.json              # 英文基礎 1200 單（45 詞）
│   └── en_7000.json              # 英文進階 7000 單（45 詞）
├── includes/                     # 後端核心共用（已由 .htaccess 禁止外部直接存取）
│   ├── config.example.php        # 環境設定範本（請勿提交 config.php 至 GitHub）
│   ├── db.php                    # PDO 連線單例
│   └── auth.php                  # Session、CSRF、requireAuth / requireRole、Google Token 驗證
├── api/
│   ├── auth/
│   │   ├── google.php            # Google ID Token 驗證與自動註冊
│   │   ├── register.php          # Email 備援註冊
│   │   ├── login.php             # Email 備援登入
│   │   ├── logout.php            # 登出清除 Session
│   │   └── me.php                # 取得登入狀態、個人 PR 與 CSRF Token
│   ├── scores/
│   │   ├── submit.php            # 成績上傳、防作弊初篩（is_flagged）、PR 與 XP 結算
│   │   ├── sync-local.php        # 合併訪客 localStorage 最佳紀錄至雲端
│   │   └── leaderboard.php       # 依軌道／模式／規格查詢 Top 50 排行榜
│   └── battle/
│       ├── token.php             # 簽發 Ably 短效 TokenRequest（純 PHP HMAC-SHA256）
│       ├── create.php            # 建立 6 碼房間與 32-bit 同步隨機種子 seed
│       ├── join.php              # 加入房間（含滿房／已開賽檢查）
│       └── finish.php            # 鎖定對戰結果與計算排名
├── sql/
│   └── schema.sql                # 完整 8 張資料表 SQL（admin_logs.detail_json 採 LONGTEXT）
├── scripts/
│   └── validate_banks.php        # 題庫格式、重複項與 gloss 長度檢查 CLI 腳本
├── .htaccess                     # Gzip、長效快取與敏感目錄保護
└── .gitignore                    # 排除 includes/config.php 等敏感檔案
```

## 本機啟動與題庫檢查

```bash
# 放入 XAMPP htdocs/CodePulse/，或使用 PHP 內建伺服器
php -S localhost:8080

# 檢查五大 JSON 題庫
php scripts/validate_banks.php
```

## 部署與設定步驟

### 1. 資料庫安裝（`install.php`）
1. 上傳至 `htdocs/`（建議同網域部署，如 `https://codepulse.gt.tc`，避免 InfinityFree CORS 與 `__test` 攔截）。
2. 開啟 `https://你的網址/install.php`，填入 MySQL 連線資訊與首位 **`super_admin`** 帳號。
3. 安裝完成後**務必刪除主機上的 `install.php`**。

### 2. Google OAuth 2.0 登入（免綁卡）
1. 至 Google Cloud Console 建立 OAuth 2.0 Client ID（無須啟用 Billing），授權來源填 `https://codepulse.gt.tc` 與 `http://localhost`。
2. 填入 `includes/config.php` 的 `google_client_id`（免費主機若封鎖對外 HTTPS，仍可使用 Email＋密碼備援登入）。

### 3. 即時好友對戰（Ably Free）
1. 前往 [Ably](https://www.google.com/search?q=https%3A%2F%2Fably.com%2F) 申請免費方案（免信用卡、無期限：每月 500 MAUs、600 萬則訊息、500 同時連線）。
2. 建立 App 並複製 API Key（格式：`keyName:keySecret`，需含 `publish` / `subscribe` / `presence` 權限）。
3. 填入 `includes/config.php` 的 `ably_api_key`（**切勿放前端或提交至公開 GitHub**）。
4. `api/battle/token.php` 以純 PHP `HMAC-SHA256` 簽發短效 `TokenRequest`（零 Composer 依賴）。
5. 透過 32-bit 隨機種子 `seed` 驅動 `Seeded PRNG` 洗牌，確保雙方題目順序 100% 一致，進度廣播節流為 **450ms** 一次。

## API 總覽（Phase 2–3）

| 方法與路徑 | 權限 | 說明 |
| :--- | :--- | :--- |
| `POST /api/auth/google.php` | 公開 | 驗證 Google ID Token，登入或自動建立 `user` 會員 |
| `POST /api/auth/register.php` | 公開 | 備援 Email＋密碼註冊 |
| `POST /api/auth/login.php` | 公開 | 備援 Email＋密碼登入 |
| `POST /api/auth/logout.php` | 公開 | 登出並清除 Session Cookie |
| `GET /api/auth/me.php` | 公開 | 取得登入狀態、使用者資料、個人 PR 與 CSRF Token |
| `POST /api/scores/submit.php` | 已登入 + CSRF | 寫入成績、防作弊初篩（`is_flagged`）、更新 PR 與 XP |
| `POST /api/scores/sync-local.php` | 已登入 + CSRF | 合併訪客 `localStorage` 最佳紀錄至雲端 |
| `GET /api/scores/leaderboard.php` | 公開 | 查詢特定軌道／模式／規格之 Top 50 排行榜 |
| `POST /api/battle/token.php` | 已登入 + CSRF | 簽發 Ably 短效 `TokenRequest` |
| `POST /api/battle/create.php` | 已登入 + CSRF | 建立 6 碼房間並產生同步 `seed` |
| `POST /api/battle/join.php` | 已登入 + CSRF | 加入房間（含滿房與已開賽防併發檢查） |
| `POST /api/battle/finish.php` | 已登入 + CSRF | 寫入對戰成績並計算勝負排名 |

## 安全提醒

- 確認 `includes/config.php` 已列在 `.gitignore` 且未提交至公開儲存庫。
- 安裝完成後務必刪除 `install.php`。
- 確認 `.htaccess` 已生效，外部無法直接存取 `/includes`、`/sql`、`/scripts` 與 `config.php`。
