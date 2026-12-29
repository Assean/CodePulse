# CodePulse（代碼脈動）— Phase 8（完整企業級後台版 `v2.0.0`）

> **Type the syntax. Feel the flow.**  
> 程式語法與英文單字極速練習器｜邊敲邊記．突破極限．即時對戰（100% 免費・免綁卡路線）  
> 網站設計：[seanweb.gt.tc](https://seanweb.gt.tc)

## Phase 8（P8）更新重點

1. **首頁精簡與互動強化（`index.html`）**
   - **移除 3D 軌道星系導覽區**，整體載入更輕量、視覺焦點更集中。
   - 保留 **自動打字＋自動輪播語言與語法** 的互動沙盒（新增五軌道快速切換膠囊按鈕，點擊輸入框即可手動試打）。
   - 新增「限時賽季活動橫幅」（串接 `api/admin/seasons.php?public=1`）與「問題與錯字回報」彈窗表單（串接 `api/admin/feedback.php`）。
   - 保留「為什麼選擇 CodePulse」hover 卡片與預設完整收縮的 FAQ 手風琴。

2. **管理後台新增 9 大模組（共 14 個分頁）**

| 模組分頁 | 對應 API | 開放權限 | 功能說明 |
| :--- | :--- | :--- | :--- |
| **營運概況＆圖表** | `settings.php` + `analytics.php` | `admin` / `super_admin` | 數據統計卡片、近 14 日練習趨勢圖、各軌道熱門度與平均 WPM 長條圖、一鍵**重建排行榜 PR 快取** |
| **題庫管理** | `api/admin/banks.php` | `admin` / `super_admin` | 線上搜尋／新增／刪除五大軌道 JSON 詞彙，自動檢查重複與 12 字釋義上限，並同步更新 `tracks.json` |
| **對戰監控** | `api/admin/battles.php` | `admin` / `super_admin` | 監看房間人數與狀態、手動關閉／刪除房間、一鍵清理 6 小時前殭屍房 |
| **回報回饋** | `api/admin/feedback.php` | `admin` / `super_admin`（公開 `POST`） | 接收玩家回報的題庫錯字／Bug／建議，管理員可切換 `pending / fixed / ignored` 狀態 |
| **異常 IP＆黑名單** | `api/admin/security.php` | `admin` / `super_admin` | 統計高頻送分與異常標記帳號，並管理 `ip_blacklist` 黑名單 |
| **賽季活動** | `api/admin/seasons.php` | `admin` / `super_admin`（公開 `?public=1`） | 建立／刪除限時主題挑戰，前台首頁自動顯示進行中活動 |
| **匯出備份** | `api/admin/export.php` | 僅 `super_admin` | 一鍵匯出 CSV（會員／成績／稽核日誌，含 UTF-8 BOM）與全題庫 JSON 備份包 |
| **系統管理** | `api/admin/system.php` | 僅 `super_admin` | 環境健康診斷（PHP / MySQL 版本、擴充套件、金鑰設定狀態、`.htaccess` 與 `install.php` 資安檢查、各表筆數） |
| **系統更新** | `api/admin/updater.php` | 僅 `super_admin` | 顯示本地與 DB 版本、檢查 GitHub 最新提交、**一鍵執行 `sql/migrations_p8.sql` 增量遷移**、刷新快取版號 |

3. **資料庫增量遷移（`sql/migrations_p8.sql`）**
   - 新增 3 張資料表（相容 MariaDB / MySQL / InfinityFree）：`feedback_tickets`、`ip_blacklist`、`season_challenges`
   - 既有 Phase 1–6 資料庫可直接至後台 **系統更新 → 執行 P8 增量遷移 SQL** 無痛升級（或透過 phpMyAdmin 匯入 `sql/migrations_p8.sql`）

## 部署與驗證提醒

1. **本機 XAMPP 驗證**（`C:\Xampp_5\htdocs\CodePulse`）：
   ```powershell
   Get-ChildItem -Recurse -Filter *.php | ForEach-Object { C:\Xampp_5\php\php.exe -l $_.FullName }
   C:\Xampp_5\php\php.exe scripts\validate_banks.php
   ```
2. **InfinityFree 正式站（`codepulse.gt.tc`）**：
   - 全新安裝直接執行 `install.php`，完成後 **務必刪除 `install.php`**。
   - 既有網站升級覆蓋後，登入 `super_admin` 進入 `admin/index.php` → **系統更新 → 執行 P8 增量遷移 SQL**。
   - 切勿將 `includes/config.php` 提交至公開 GitHub。

## Git 推送指令（Phase 8）

```powershell
git status
git add .
git commit -m "CodePulse Phase 8"
git push origin master

git checkout -b Phase_8
git push -u origin Phase_8
git checkout master
```
