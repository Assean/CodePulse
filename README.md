# CodePulse（代碼脈動）— Phase 1

> **Type the syntax. Feel the flow.**  
> 程式語法與英文單字極速練習器（100% 免費・免綁卡路線）

## 目錄結構

```text
codepulse/
├── index.html                  # 主練習頁（靜態鏡像入口）
├── assets/
│   ├── css/style.css           # 深石板藍 + 霓虹青主題樣式
│   ├── js/
│   │   ├── typing-engine.js    # Fisher-Yates 洗牌、Seeded PRNG、WPM / XP 計算
│   │   ├── sound.js            # Web Audio API 機械鍵盤音效
│   │   └── app.js              # 狀態管理、UI 綁定、fetch 載入題庫、localStorage
│   └── img/logo.svg            # 純 SVG 品牌標誌
├── data/                       # 內建獨立 JSON 題庫（靜態快取）
│   ├── tracks.json             # 軌道總表索引
│   ├── php.json
│   ├── python.json
│   ├── csharp.json
│   ├── en_1200.json
│   └── en_7000.json
├── scripts/
│   └── validate_banks.php      # 題庫格式與重複項檢查 CLI 腳本
├── .htaccess                   # 快取、Gzip 與保護敏感資料夾
└── .gitignore                  # 排除 includes/config.php 等敏感檔
```

## 本機預覽

因瀏覽器安全政策，`fetch('./data/*.json')` 需透過 HTTP 伺服器開啟（不能直接雙擊 `index.html` 用 `file://` 開啟）：

```bash
# 使用 PHP 內建伺服器（或放入 XAMPP htdocs/codepulse/）
php -S localhost:8080

# 或使用 Python
python3 -m http.server 8080
```

接著開啟 `http://localhost:8080` 即可練習。

## 驗證題庫 JSON

```bash
php scripts/validate_banks.php
```

新增軌道只需將新的 JSON 檔放進 `data/`，並在 `data/tracks.json` 新增一筆登記即可，無須修改引擎程式碼。

## 部署至免費靜態鏡像（免綁卡）

- **Cloudflare Pages（推薦）**：將本專案推至 GitHub `codepulse` 儲存庫 → Cloudflare Pages 選擇該 Repo → Framework preset 選 `None`、Build output directory 填 `/` → 部署完成（`codepulse.pages.dev`）。
- **GitHub Pages**：Repository `Settings → Pages` → Source 選 `Deploy from a branch` → 選擇 `main` / `(root)` 儲存即可。
- 因為全部靜態資源與題庫皆使用相對路徑（`./assets/...`、`./data/...`），無論部署在根網域或子目錄都能正常運作。
