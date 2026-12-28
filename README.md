# CodePulse（代碼脈動）— Phase 4（完整版）

> **Type the syntax. Feel the flow.**  
> 程式語法與英文單字極速練習器｜邊敲邊記．突破極限．即時對戰（100% 免費・免綁卡路線）  
> 網站設計：[seanweb.gt.tc](https://seanweb.gt.tc)

## 進度總覽

| 階段 | 狀態 | 核心內容 |
| :--- | :--- | :--- |
| **Phase 1** | ✅ 已完成 | 深色等寬介面、SVG Logo、五大軌道 JSON 題庫、Fisher-Yates 洗牌、計時／字數雙模式、次標題三段切換、Web Audio 音效、`localStorage` 紀錄與 `validate_banks.php` |
| **Phase 2** | ✅ 已完成 | `sql/schema.sql`（MariaDB 相容）、`install.php` 一鍵安裝精靈、Google OAuth 2.0＋備援 Email 登入／註冊、防作弊初篩、訪客 PR 同步、Top 50 排行榜、`leaderboard.html`、`profile.html` |
| **Phase 3** | ✅ 已完成 | Ably Free Token Auth（零 Composer）、`RealtimeAdapter`（450ms 節流）、Seeded PRNG 同題同步、6 碼開房、`battle.html` 與 `api/battle/` 四支 API |
| **Phase 4** | ✅ 已完成 | 產品官網式首頁（`index.html`＋「開始使用」導向 `practice.html`）、全站頁腳 `seanweb.gt.tc` 連結、`admin/index.php` 三層 RBAC 管理後台與 `api/admin/` 五支 API |

## 專案目錄結構（Phase 1–4 完整版）

```text
CodePulse/
├── index.html                    # 產品官網式首頁（按下「開始使用」前往 practice.html）
├── practice.html                 # 主打字練習器
├── battle.html                   # 1v1 即時好友對戰頁
├── leaderboard.html              # 全站 Top 50 排行榜頁
├── profile.html                  # 會員登入／註冊／PR 同步頁
├── install.php                   # 一次性資料庫安裝精靈（安裝完成後請刪除）
├── admin/
│   └── index.php                 # 三層 RBAC 營運管理後台（admin / super_admin）
├── assets/
│   ├── css/style.css             # 深石板藍 + 霓虹青主題樣式
│   ├── img/logo.svg              # 純 SVG 脈衝品牌標誌
│   └── js/
│       ├── typing-engine.js      # Fisher-Yates 洗牌、Seeded PRNG、WPM / XP 計算
│       ├── sound.js              # Web Audio API 機械鍵盤音效
│       ├── realtime-adapter.js   # Ably 即時連線抽象層（450ms 節流）
│       └── app.js                # 練習頁狀態管理、題庫載入與雲端自動送分
├── data/                         # 內建獨立 JSON 題庫（靜態快取）
│   ├── tracks.json
│   ├── php.json
│   ├── python.json
│   ├── csharp.json
│   ├── en_1200.json
│   └── en_7000.json
├── includes/                     # 後端共用（.htaccess 禁止外部存取）
│   ├── config.example.php        # 設定範本（切勿提交 config.php 至公開 GitHub）
│   ├── db.php                    # PDO 連線單例
│   └── auth.php                  # Session、CSRF、requireAuth / requireRole、Google Token 驗證
├── api/
│   ├── auth/                     # google.php / register.php / login.php / logout.php / me.php
│   ├── scores/                   # submit.php / sync-local.php / leaderboard.php
│   ├── battle/                   # token.php / create.php / join.php / finish.php
│   └── admin/                    # users.php / records.php / announcements.php / settings.php / logs.php
├── sql/
│   └── schema.sql                # 完整 8 張資料表 SQL（detail_json 採 LONGTEXT）
├── scripts/
│   └── validate_banks.php        # 題庫格式與重複項檢查 CLI 腳本
├── .htaccess                     # Gzip、長效快取與敏感目錄保護
└── .gitignore                    # 排除 includes/config.php 等敏感檔案
```

## 快速部署步驟

1. 將專案上傳至 XAMPP `htdocs/CodePulse/` 或 InfinityFree `htdocs/`（建議前後端同網域部署）。
2. 瀏覽器開啟 `/install.php`，填寫 MySQL 連線資訊與首位 **`super_admin`** 帳號並完成建表。
3. **安全提醒：安裝完成後請立即刪除 `install.php`！**
4. （選填）於 `includes/config.php` 填入免費的 `google_client_id` 與 `ably_api_key`（皆免綁卡），即可啟用 Google 登入與即時好友對戰。
5. （選填）如需檢查 JSON 題庫：`php scripts/validate_banks.php`。
