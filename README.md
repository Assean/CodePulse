# CodePulse Phase 8.1（v2.1.0）更新說明

本次更新依據後台實戰需求完成 **Phase 8.1 修正版**，核心重點為：**全站檔案型 4 模式維護切換**、**`.zip` 更新包全站更新與一鍵還原**，以及 **7 大系統管理模組**完整就位。

## 1. 全站 4 模式維護切換（前後端真正聯動）
- 狀態儲存於 **`data/maintenance.json`**（非資料庫），即使 MySQL 異常仍可正常運作；若不慎鎖死，以 FTP／檔案管理員刪除該檔即刻恢復。
- 支援 4 種模式：
  - `normal`（正常運作）：所有人皆可正常使用。
  - `maintenance`（維護中）：訪客自動導向 `status.php`，每 60 秒自動重新整理。
  - `updating`（更新中）：訪客顯示「系統更新中」Loading 畫面（套用 `.zip` 更新期間自動切換）。
  - `disabled`（停用）：訪客顯示「網站暫停服務」，不自動重新整理。
- 前後端聯動：
  - 公開狀態端點：`api/system/status.php`（免 DB；若已登入 `admin` / `super_admin` 允許繞過方便驗證）。
  - 前端守衛：`assets/js/maintenance-guard.js`（已載入於 `index.html`、`practice.html`、`battle.html`、`leaderboard.html`）。
  - 訪客畫面：`status.php`（支援 `?preview=maintenance|updating|disabled` 預覽）。
  - API 攔截：`includes/auth.php` 新增 `getSiteMaintenanceState()` 與 `enforceSiteModeForApi()`，已接線至 `api/scores/submit.php`、`api/battle/create.php`、`api/battle/join.php`。

## 2. 更新管理（`.zip` 全站更新 + 自動備份還原）
- 端點：`api/admin/updater.php`（`v2.1.0` / `P8.1`）
- 上傳上限：**8 MB**，採「**先檢查、再套用**」雙步驟流程。
- 安全保護：
  - 防範路徑穿越（Path Traversal）。
  - 永遠保護不覆寫：`includes/config.php`、`install.php`、`data/maintenance.json`、`data/modules.json`、`data/backups/`。
  - 可勾選「是否允許更新核心」決定覆寫範圍。
- 套用期間自動暫切為 `updating` 模式，並將被覆蓋檔案備份至 `data/backups/bak_YYYYMMDD_HHMMSS.zip`（**保留最近 5 次**，目錄內含 deny-all `.htaccess`），支援**一鍵還原**與**刪除備份**。
- 保留既有功能：GitHub 版本檢查、`run_migrations` 執行 `sql/migrations_p8.sql`、靜態資源快取版本刷新。

## 3. 完整 7 大系統管理模組（`super_admin` 專用）
後台 `admin/index.php` 已整合營運分頁與系統分頁，並齊備以下 7 大系統模組：
1. **系統設定**（全站基本設定與運作參數）
2. **備份與匯出**（`api/admin/export.php`：完整 `.zip` 備份資料庫與可選 `data/*.json`、保留最近 10 筆備份紀錄，另保留 CSV／JSON 單項匯出）
3. **模組管理**（`api/admin/modules.php` + `data/modules.json`：一鍵開關 7 個前台與後台功能模組）
4. **系統診斷**（`api/admin/system.php`：逐項檢查 PHP 擴充 `pdo`／`pdo_mysql`／`mbstring`／`json`／`openssl`／`zip`、資料庫版本、`data` 與 `data/backups` 可寫入性、`install.php`、HTTPS、`.htaccess`、OAuth／Ably 金鑰、`app_env`，顯示「正常／注意／異常」標籤）
5. **網站維護**（`api/admin/maintenance.php`：4 模式切換、自訂訊息、預計恢復時間、畫面預覽與緊急復原說明）
6. **更新管理**（`api/admin/updater.php`：`.zip` 更新包檢查與套用、最近 5 次備份還原／刪除、GitHub 檢查與遷移）
7. **故障排查**（`api/admin/troubleshoot.php`：DB 連線測試、5 大 JSON 題庫完整性檢查、ZipArchive 引擎檢查、維護狀態檢視、一鍵強制解除維護模式）

> 另有 **稽核日誌** 分頁供追蹤管理員操作紀錄。

## 4. 部署與驗證提醒
- **解壓覆蓋**：將 `codepulse_phase8_1.zip` 解壓覆蓋至本地 `C:\Xampp_5\htdocs\CodePulse`（**請勿覆蓋你的 `includes/config.php`**）。
- **PHP 語法檢查**（雲端環境無 PHP CLI，請於本地 XAMPP 執行）：
  ```powershell
  Get-ChildItem -Recurse -Filter *.php | ForEach-Object { C:\Xampp_5\php\php.exe -l $_.FullName }
  ```
- **Git 提交與推送**（請確認 `includes/config.php` 未被 `git status` 列出）：
  ```powershell
  git status
  git add .
  git commit -m "CodePulse Phase 8.1"
  git push origin Phase_8
  git checkout master
  git merge Phase_8
  git push origin master
  ```
- **正式環境安全**：上線並確認運作正常後，請刪除主機上的 `install.php`，並確保 `data/backups/.htaccess` 已正確上傳。

---
網站設計：[seanweb.gt.tc](https://seanweb.gt.tc)
