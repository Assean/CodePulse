# CodePulse（代碼脈動）— Phase 6（完整收尾版 v1.2.0）

> **Type the syntax. Feel the flow.**  
> 程式語法與英文單字極速練習器｜邊敲邊記．突破極限．即時對戰（100% 免費・免綁卡路線）  
> 網站設計：[seanweb.gt.tc](https://seanweb.gt.tc)

## Phase 6 更新重點

1. **英文題庫全面擴充（`v1.2.0`）**
   - `data/en_1200.json`：45 → **120 題**（保留原始 ID 1–45，無重複詞彙、釋義 ≤ 12 字）
   - `data/en_7000.json`：45 → **120 題**（保留原始 ID 1–45，無重複詞彙、釋義 ≤ 12 字）
   - 搭配先前擴充的 `php.json`（110 題）、`python.json`（110 題）、`csharp.json`（110 題），全站合計 **570 題**
   - `data/tracks.json` 已同步更新版本號為 `1.2.0`、更新日期 `2026-12-29`

2. **3D 軌道星系互動入口首頁（`index.html`）**
   - 以零外部 3D CDN 依賴的純 HTML5 Canvas 3D 投影引擎實作可拖曳旋轉的粒子球體與 5 顆軌道節點（PHP / Python / C# / 英文 1200 / 英文 7000）
   - 支援視角篩選（全部軌道 / 程式語法 / 英文單字）、自動旋轉開關、點擊節點切換右側預覽卡片
   - `assets/js/app.js` 新增 `?track=<id>` 網址參數支援，點擊節點或軌道卡片可直接跳轉並載入指定軌道練習
   - 保留公告列（`./api/admin/announcements.php?public=1`）、`開始使用` 按鈕與全站頁腳 `網站設計：seanweb.gt.tc` 可點擊連結
   - *備註：由於參考網站 `https://eugenius.com/3d/?view=industries` 阻擋自動瀏覽存取（顯示 `Your request was blocked.`），本版採自建深石板藍＋霓虹青 3D 星系視覺；若之後提供參考截圖，可再進一步微調互動細節。*

3. **驗證與正式環境部署指引**
   - 補齊 XAMPP 本機 PHP 語法檢查與題庫驗證指令
   - 補齊 InfinityFree（`codepulse.gt.tc`）正式部署與資安檢查清單
   - 補齊免費第三方金鑰（Google OAuth 2.0 / Ably Free Package）與 Cloudflare Pages 鏡像站設定步驟

## 進度總覽

| 階段 | 狀態 | 核心內容 |
| :--- | :--- | :--- |
| **Phase 1** | ✅ 已完成 | 深色等寬介面、SVG Logo、五大軌道 JSON 題庫、Fisher-Yates 洗牌、計時／字數雙模式、次標題三段切換、Web Audio 音效、`localStorage` 紀錄與 `validate_banks.php` |
| **Phase 2** | ✅ 已完成 | `sql/schema.sql`（MariaDB 相容）、`install.php` 一鍵安裝精靈、Google OAuth 2.0＋備援 Email 登入／註冊、防作弊初篩、訪客 PR 同步、Top 50 排行榜、`leaderboard.html`、`profile.html` |
| **Phase 3** | ✅ 已完成 | Ably Free Token Auth（零 Composer）、`RealtimeAdapter`（450ms 節流）、Seeded PRNG 同題同步、6 碼開房、`battle.html` 與 `api/battle/` 四支 API |
| **Phase 4** | ✅ 已完成 | 產品官網式首頁（`index.html`＋「開始使用」導向 `practice.html`）、全站頁腳 `seanweb.gt.tc` 連結、`admin/index.php` 三層 RBAC 管理後台與 `api/admin/` 五支 API |
| **Phase 4.1** | ✅ 已完成 | 擴充 `php.json`、`python.json`、`csharp.json` 至各 110 題（共 330 題程式語法） |
| **Phase 6** | ✅ 已完成 | 擴充 `en_1200.json`、`en_7000.json` 至各 120 題（全站合計 570 題）、3D 軌道星系互動入口首頁、`?track=` 參數導向、本機驗證與正式部署指南 |

## 題庫數量統計（`v1.2.0`）

| 軌道 ID | 名稱 | 類型 | 檔案 | 題數 |
| :--- | :--- | :--- | :--- | :--- |
| `php` | PHP 常用語法 | `code` | `data/php.json` | 110 |
| `python` | Python 常用語法 | `code` | `data/python.json` | 110 |
| `csharp` | C# 常用語法 | `code` | `data/csharp.json` | 110 |
| `en_1200` | 英文基礎 1200 單 | `vocab` | `data/en_1200.json` | 120 |
| `en_7000` | 英文進階 7000 單 | `vocab` | `data/en_7000.json` | 120 |
| **合計** | — | — | — | **570** |

## 1. 本機 XAMPP 驗證指令（Windows PowerShell）

在專案目錄 `C:\Xampp_5\htdocs\CodePulse` 執行：

```powershell
# 1) 全站 PHP 語法檢查（需確認 C:\Xampp_5\php\php.exe 存在）
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { C:\Xampp_5\php\php.exe -l $_.FullName }

# 2) 題庫格式與重複項檢查
C:\Xampp_5\php\php.exe scripts\validate_banks.php
```

> 備註：`csharp.json` 中 `Where`（LINQ 方法）與 `where`（泛型條件限制）為區分大小寫的兩個獨立語法，無完全相同之重複詞彙。

## 2. InfinityFree 正式部署檢查清單（`codepulse.gt.tc`）

1. **上傳檔案**：將專案所有檔案上傳至主機的 `htdocs/`（保留 `.htaccess`，**不要**把本機的 `includes/config.php` 提交到 GitHub）。
2. **執行安裝精靈**：以瀏覽器開啟 `https://codepulse.gt.tc/install.php`，填入 InfinityFree MySQL 主機、資料庫名稱、帳號與密碼，自動建立 8 張資料表與首位 `super_admin`。
3. **刪除安裝檔（重要）**：安裝完成並確認可登入 `admin/index.php` 後，**立即刪除 `install.php`**。
4. **資安保護檢查**：以瀏覽器測試以下網址，確認皆回傳 `403 Forbidden`（不可直接讀取）：
   - `https://codepulse.gt.tc/includes/config.php`
   - `https://codepulse.gt.tc/sql/schema.sql`
   - `https://codepulse.gt.tc/scripts/validate_banks.php`

## 3. 免費第三方金鑰設定（100% 免綁信用卡）

編輯主機上的 `includes/config.php`（請勿 push 至公開儲存庫）：

```php
// Google Identity Services OAuth 2.0 Client ID（Google Cloud Console 建立，不需啟用 Billing）
'google_client_id' => '你的-client-id.apps.googleusercontent.com',

// Ably Free Package API Key（免綁卡，建議僅開 publish / subscribe / presence 權限）
'ably_api_key' => '你的-ably-app.key:secret',
```

- **Google OAuth 設定重點**：在「已授權的 JavaScript 來源」加入 `https://codepulse.gt.tc`（與本機測試用 `http://localhost`）。
- **Ably 實測**：完成設定後，開兩個無痕分頁或兩台裝置進入 `battle.html`，建立 6 碼房間並測試 `3-2-1` 倒數與即時進度條同步。

## 4. （選配）Cloudflare Pages 靜態練習鏡像站

若想將純前端練習介面同步鏡像至 `codepulse.pages.dev`：
1. 在 Cloudflare Pages 連結 `https://github.com/Assean/CodePulse`（框架預設選 `None`，輸出目錄填 `/` 或留空）。
2. 靜態鏡像可免登入直接載入 `index.html`、`practice.html` 與 `data/*.json` 進行練習；登入、排行榜與 1v1 對戰仍導向同源 PHP/MySQL 主站 `codepulse.gt.tc`。

## 5. Git 推送指令參考（建立 Phase 6 分支）

```powershell
git status
git add .
git commit -m "CodePulse Phase 6"
git push origin master
git checkout -b Phase_6
git push -u origin Phase_6
git checkout master
```
