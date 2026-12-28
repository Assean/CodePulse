# CodePulse（代碼脈動）— Phase 2

> **Type the syntax. Feel the flow.**  
> 程式語法與英文單字極速練習器｜邊敲邊記．突破極限．即時對戰（100% 免費・免綁卡路線）

## 目前進度（Phase 2 分支）

| 階段 | 狀態 | 核心內容 |
| :--- | :--- | :--- |
| **Phase 1** | ✅ 已完成 | 深色等寬介面、SVG Logo、五大軌道 JSON 題庫、Fisher-Yates 洗牌、計時／字數雙模式、次標題三段切換、Web Audio 音效、`localStorage` 紀錄與 `validate_banks.php` |
| **Phase 2** | ✅ 已完成 | `sql/schema.sql`（MariaDB 相容調整）、`install.php` 一鍵安裝精靈、Google OAuth 2.0＋備援 Email 登入／註冊、防作弊初篩、訪客 PR 同步、Top 50 排行榜、`leaderboard.html` 與 `profile.html` |
| **Phase 3** | ⏳ 下一步 | 即時好友對戰（Ably Free、`battle.html`、`api/battle/`） |
| **Phase 4** | ⏳ 規劃中 | 三層 RBAC 管理後台（`admin/`）與稽核日誌 |

## 專案目錄結構（Phase 1–2）

```text
CodePulse/
├── index.html                  # 主練習頁（靜態鏡像入口）
├── leaderboard.html            # 全站 Top 50 排行榜頁
├── profile.html                # 會員登入／註冊／PR 同步頁
├── install.php                 # 一次性資料庫安裝精靈（安裝完成後請刪除）
├── assets/
│   ├── css/style.css           # 深石板藍 + 霓虹青主題樣式
│   ├── img/logo.svg            # 純 SVG 脈衝品牌標誌
│   └── js/
│       ├── typing-engine.js    # Fisher-Yates 洗牌、Seeded PRNG、WPM / XP 計算
│       ├── sound.js            # Web Audio API 機械鍵盤音效
│       └── app.js              # 主練習頁狀態管理、題庫載入與雲端自動送分
├── data/                       # 內建獨立 JSON 題庫（靜態快取）
│   ├── tracks.json             # 軌道索引總表
│   ├── php.json                # PHP 常用語法（40 詞）
│   ├── python.json             # Python 常用語法（40 詞）
│   ├── csharp.json             # C# 常用語法（40 詞）
│   ├── en_1200.json            # 英文基礎 1200 單（45 詞）
│   └── en_7000.json            # 英文進階 7000 單（45 詞）
├── includes/                   # 後端核心共用（已由 .htaccess 禁止外部直接存取）
│   ├── config.example.php      # 環境設定範本（請勿提交 config.php 至 GitHub）
│   ├── db.php                  # PDO 連線單例
│   └── auth.php                # Session、CSRF、requireAuth / requireRole、Google Token 驗證
├── api/
│   ├── auth/
│   │   ├── google.php          # Google ID Token 驗證與自動註冊
│   │   ├── register.php        # Email 備援註冊
│   │   ├── login.php           # Email 備援登入
│   │   ├── logout.php          # 登出清除 Session
│   │   └── me.php              # 取得登入狀態、個人 PR 與 CSRF Token
│   └── scores/
│       ├── submit.php          # 成績上傳、防作弊初篩（is_flagged）、PR 與 XP 結算
│       ├── sync-local.php      # 合併訪客 localStorage 最佳紀錄至雲端
│       └── leaderboard.php     # 依軌道／模式／規格查詢 Top 50 排行榜
├── sql/
│   └── schema.sql              # 完整 8 張資料表 SQL（admin_logs.detail_json 採 LONGTEXT）
├── scripts/
│   └── validate_banks.php      # 題庫格式、重複項與 gloss 長度檢查 CLI 腳本
├── .htaccess                   # Gzip、長效快取與敏感目錄保護
└── .gitignore                  # 排除 includes/config.php 等敏感檔案
```

## 本機啟動與題庫檢查

因瀏覽器安全政策，`fetch('./data/*.json')` 需透過 HTTP 伺服器開啟（不可直接以 `file://` 雙擊開啟）：

```bash
# 放入 XAMPP htdocs/CodePulse/，或使用 PHP 內建伺服器
php -S localhost:8080

# 檢查五大 JSON 題庫
php scripts/validate_banks.php
```

## Phase 2 部署與帳號設定（XAMPP / InfinityFree）

### 1. 一鍵安裝資料庫
1. 將專案上傳至 `htdocs/`（建議主站與 API 同網域部署，例如 `https://codepulse.gt.tc`，避免 InfinityFree 跨網域攔截與 `__test` 驗證問題）。
2. 在瀏覽器開啟 `https://你的網址/install.php`。
3. 填入 MySQL 連線資訊（InfinityFree 請填控制台顯示的 `sqlXXX.infinityfree.com`）、正式網址與首位 **`super_admin`** 帳號。
4. 安裝精靈會自動匯入 `sql/schema.sql`（已將 `admin_logs.detail_json` 改為 `LONGTEXT` 以相容舊版 MariaDB）並產生 `includes/config.php`。
5. **安全提醒：安裝完成後請立即刪除主機上的 `install.php`！**

### 2. Google OAuth 2.0 登入（免綁卡）
1. 至 Google Cloud Console 建立專案並設定 OAuth 同意畫面（應用程式名稱：`CodePulse`，無須啟用 Billing）。
2. 建立「網頁應用程式」類型 OAuth 2.0 Client ID，授權 JavaScript 來源填入 `https://codepulse.gt.tc` 與 `http://localhost`。
3. 將 Client ID 填入 `includes/config.php` 的 `google_client_id`。
4. *註：若免費主機限制對外 HTTPS 連線導致 Google 驗證失敗，仍可直接使用內建 Email＋密碼備援註冊與登入。*

## API 總覽（Phase 2）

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

## 免費靜態鏡像部署（純練習免登入版）

- **Cloudflare Pages**：連接 GitHub `CodePulse` → Framework preset 選 `None`、Build output directory 填 `/` → 部署完成（`codepulse.pages.dev`）。
- **GitHub Pages**：`Settings → Pages` → Source 選 `Deploy from a branch`（選擇分支 / `(root)`）。
- 在純靜態鏡像上仍可完整進行單人練習與 `localStorage` 紀錄。

## 安全提醒

- 確認 `includes/config.php` 已列在 `.gitignore` 且未提交至公開儲存庫。
- 安裝完成後務必刪除 `install.php`。
- 確認 `.htaccess` 已生效，外部無法直接存取 `/includes`、`/sql`、`/scripts` 與 `config.php`。
