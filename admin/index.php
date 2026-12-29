<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$user = getCurrentUserFromDb();
$csrf = getCsrfToken();
$isAuthorized = $user !== null
    && ($user['status'] ?? '') === 'active'
    && in_array((string)$user['role'], ['admin', 'super_admin'], true);
$isSuper = $isAuthorized && (string)$user['role'] === 'super_admin';
?>
<!DOCTYPE html>
<html lang="zh-Hant">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>管理後台 v2.0 — CodePulse</title>
  <link rel="icon" type="image/svg+xml" href="../assets/img/logo.svg" />
  <script src="https://cdn.tailwindcss.com/3.4.17"></script>
  <link rel="stylesheet" href="../assets/css/style.css" />
</head>
<body class="bg-aura flex flex-col min-h-screen">

  <header class="w-full border-b border-slate-800/80 bg-[#0F172A]/85 backdrop-blur-md sticky top-0 z-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
      <a href="../index.html" class="flex items-center gap-2.5">
        <img src="../assets/img/logo.svg" alt="CodePulse Logo" class="w-8 h-8" />
        <span class="font-mono-code font-bold text-lg text-[#E2E8F0]">Code<span class="text-[#22D3EE]">Pulse</span></span>
        <span class="text-[11px] font-mono-code px-2 py-0.5 rounded bg-cyan-500/15 text-[#22D3EE] border border-cyan-500/30">Admin P8 • v2.0</span>
      </a>
      <nav class="flex items-center gap-2 text-xs sm:text-sm">
        <a href="../index.html" class="px-3 py-1.5 rounded-xl text-[#94A3B8] hover:text-[#22D3EE]">首頁</a>
        <a href="../practice.html" class="px-3 py-1.5 rounded-xl text-[#94A3B8] hover:text-[#22D3EE]">練習</a>
        <a href="../profile.html" class="px-3 py-1.5 rounded-xl bg-[#1E293B] text-[#E2E8F0] border border-slate-700/60">帳號</a>
      </nav>
    </div>
  </header>

  <main class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 py-8">
    <?php if (!$isAuthorized): ?>
      <div class="max-w-lg mx-auto bg-[#1E293B] border border-slate-700/60 rounded-3xl p-8 text-center">
        <h1 class="text-2xl font-bold text-[#E2E8F0] mb-2">需要管理員權限</h1>
        <p class="text-sm text-[#94A3B8] mb-6">
          <?php if ($user === null): ?>
            你尚未登入，請先前往帳號頁登入管理員帳號（<code class="font-mono-code text-[#22D3EE]">admin</code> 或 <code class="font-mono-code text-[#22D3EE]">super_admin</code>）。
          <?php else: ?>
            目前帳號角色為 <code class="font-mono-code text-[#F59E0B]"><?= htmlspecialchars((string)$user['role'], ENT_QUOTES, 'UTF-8') ?></code>，無權存取管理後台。
          <?php endif; ?>
        </p>
        <div class="flex justify-center gap-3">
          <a href="../profile.html" class="px-5 py-2.5 rounded-xl bg-[#22D3EE] text-[#0F172A] font-bold text-sm">前往登入</a>
          <a href="../index.html" class="px-5 py-2.5 rounded-xl bg-slate-700 text-[#E2E8F0] font-semibold text-sm">返回首頁</a>
        </div>
      </div>
    <?php else: ?>
      <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <div>
          <h1 class="text-2xl font-bold text-[#E2E8F0]">營運管理後台（Phase 8）</h1>
          <p class="text-xs text-[#94A3B8] mt-1">
            目前登入：<span class="text-[#E2E8F0] font-medium"><?= htmlspecialchars((string)$user['display_name'], ENT_QUOTES, 'UTF-8') ?></span>
            （<span class="font-mono-code text-[#22D3EE]"><?= htmlspecialchars((string)$user['role'], ENT_QUOTES, 'UTF-8') ?></span>）
          </p>
        </div>
        <div id="admin-msg" class="hidden text-xs px-3 py-1.5 rounded-xl border"></div>
      </div>

      <!-- Tabs -->
      <div class="flex flex-wrap gap-2 mb-6" id="admin-tabs">
        <button data-tab="overview" class="pill-btn active px-3 py-1.5 rounded-xl text-xs sm:text-sm">營運概況＆圖表</button>
        <button data-tab="banks" class="pill-btn px-3 py-1.5 rounded-xl text-xs sm:text-sm text-[#94A3B8]">題庫管理</button>
        <button data-tab="users" class="pill-btn px-3 py-1.5 rounded-xl text-xs sm:text-sm text-[#94A3B8]">會員管理</button>
        <button data-tab="records" class="pill-btn px-3 py-1.5 rounded-xl text-xs sm:text-sm text-[#94A3B8]">異常成績</button>
        <button data-tab="battles" class="pill-btn px-3 py-1.5 rounded-xl text-xs sm:text-sm text-[#94A3B8]">對戰監控</button>
        <button data-tab="feedback" class="pill-btn px-3 py-1.5 rounded-xl text-xs sm:text-sm text-[#94A3B8]">回報回饋</button>
        <button data-tab="security" class="pill-btn px-3 py-1.5 rounded-xl text-xs sm:text-sm text-[#94A3B8]">異常 IP＆黑名單</button>
        <button data-tab="seasons" class="pill-btn px-3 py-1.5 rounded-xl text-xs sm:text-sm text-[#94A3B8]">賽季活動</button>
        <button data-tab="announcements" class="pill-btn px-3 py-1.5 rounded-xl text-xs sm:text-sm text-[#94A3B8]">系統公告</button>
        <?php if ($isSuper): ?>
          <button data-tab="export" class="pill-btn px-3 py-1.5 rounded-xl text-xs sm:text-sm text-[#94A3B8]">匯出備份</button>
          <button data-tab="system" class="pill-btn px-3 py-1.5 rounded-xl text-xs sm:text-sm text-[#94A3B8]">系統管理</button>
          <button data-tab="updater" class="pill-btn px-3 py-1.5 rounded-xl text-xs sm:text-sm text-[#94A3B8]">系統更新</button>
          <button data-tab="settings" class="pill-btn px-3 py-1.5 rounded-xl text-xs sm:text-sm text-[#94A3B8]">全站設定</button>
          <button data-tab="logs" class="pill-btn px-3 py-1.5 rounded-xl text-xs sm:text-sm text-[#94A3B8]">稽核日誌</button>
        <?php endif; ?>
      </div>

      <!-- 1. Overview & Charts & Leaderboard Rebuild -->
      <section id="tab-overview" class="space-y-5">
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
          <div class="bg-[#1E293B] border border-slate-700/60 rounded-2xl p-5">
            <div class="text-xs text-[#94A3B8]">註冊會員數</div>
            <div id="stat-users" class="font-mono-code text-3xl font-bold text-[#22D3EE] mt-1">-</div>
          </div>
          <div class="bg-[#1E293B] border border-slate-700/60 rounded-2xl p-5">
            <div class="text-xs text-[#94A3B8]">累積練習場次</div>
            <div id="stat-records" class="font-mono-code text-3xl font-bold text-[#10B981] mt-1">-</div>
          </div>
          <div class="bg-[#1E293B] border border-slate-700/60 rounded-2xl p-5">
            <div class="text-xs text-[#94A3B8]">待複核異常成績</div>
            <div id="stat-flagged" class="font-mono-code text-3xl font-bold text-[#F43F5E] mt-1">-</div>
          </div>
          <div class="bg-[#1E293B] border border-slate-700/60 rounded-2xl p-5">
            <div class="text-xs text-[#94A3B8]">建立對戰房數</div>
            <div id="stat-battles" class="font-mono-code text-3xl font-bold text-[#F59E0B] mt-1">-</div>
          </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
          <div class="bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5">
            <div class="flex items-center justify-between mb-4">
              <h2 class="font-bold text-[#E2E8F0]">近 14 日練習次數趨勢</h2>
              <button id="btn-rebuild-pr" type="button" class="px-3 py-1.5 rounded-xl bg-amber-500/20 hover:bg-amber-500/30 border border-amber-500/40 text-amber-300 text-xs font-semibold">重建排行榜 PR 快取</button>
            </div>
            <div id="chart-daily" class="flex items-end gap-1.5 h-36 pt-4"></div>
          </div>
          <div class="bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5">
            <h2 class="font-bold text-[#E2E8F0] mb-4">各軌道熱門度與平均 WPM</h2>
            <div id="chart-tracks" class="space-y-3 text-xs"></div>
          </div>
        </div>
      </section>

      <!-- 2. Word Bank Manager -->
      <section id="tab-banks" class="hidden bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div class="flex flex-wrap gap-2 items-center">
            <select id="bank-track" class="rounded-xl bg-[#0F172A] border border-slate-700 px-3 py-2 text-sm text-[#E2E8F0]">
              <option value="php">PHP</option>
              <option value="python">Python</option>
              <option value="csharp">C#</option>
              <option value="en_1200">英文 1200</option>
              <option value="en_7000">英文 7000</option>
            </select>
            <input id="bank-search" type="text" placeholder="搜尋詞彙 / 釋義 / 分類..." class="rounded-xl bg-[#0F172A] border border-slate-700 px-3 py-2 text-sm text-[#E2E8F0] w-56" />
            <button id="btn-bank-search" class="px-4 py-2 rounded-xl bg-[#22D3EE] text-[#0F172A] font-bold text-sm">載入</button>
          </div>
          <span id="bank-meta" class="text-xs font-mono-code text-[#94A3B8]">-</span>
        </div>

        <form id="form-bank-add" class="grid grid-cols-1 sm:grid-cols-5 gap-2 bg-[#0F172A]/60 p-3 rounded-2xl border border-slate-700/50">
          <input id="bk-term" required placeholder="詞彙 / 語法" class="rounded-xl bg-[#0F172A] border border-slate-700 px-3 py-2 text-sm text-[#E2E8F0]" />
          <input id="bk-gloss" required maxlength="12" placeholder="釋義（≤12字）" class="rounded-xl bg-[#0F172A] border border-slate-700 px-3 py-2 text-sm text-[#E2E8F0]" />
          <input id="bk-cat" placeholder="分類 (如 loop)" class="rounded-xl bg-[#0F172A] border border-slate-700 px-3 py-2 text-sm text-[#E2E8F0]" />
          <select id="bk-lvl" class="rounded-xl bg-[#0F172A] border border-slate-700 px-3 py-2 text-sm text-[#E2E8F0]">
            <option value="1">Level 1</option>
            <option value="2">Level 2</option>
            <option value="3">Level 3</option>
          </select>
          <button type="submit" class="rounded-xl bg-[#10B981] text-[#0F172A] font-bold text-sm py-2">新增詞彙</button>
        </form>

        <div class="overflow-x-auto max-h-[420px]">
          <table class="w-full text-left text-sm">
            <thead class="sticky top-0 bg-[#1E293B]">
              <tr class="text-xs text-[#94A3B8] border-b border-slate-700/60">
                <th class="py-2 pr-3">ID</th>
                <th class="py-2 px-3">詞彙</th>
                <th class="py-2 px-3">釋義</th>
                <th class="py-2 px-3">分類</th>
                <th class="py-2 px-3">等級</th>
                <th class="py-2 pl-3 text-right">操作</th>
              </tr>
            </thead>
            <tbody id="banks-tbody" class="divide-y divide-slate-800/70"></tbody>
          </table>
        </div>
      </section>

      <!-- 3. Users -->
      <section id="tab-users" class="hidden bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6">
        <div class="flex flex-wrap gap-2 mb-4">
          <input id="user-search" type="text" placeholder="搜尋 Email 或暱稱..." class="flex-1 min-w-[200px] rounded-xl bg-[#0F172A] border border-slate-700 px-3.5 py-2 text-sm text-[#E2E8F0]" />
          <button id="btn-user-search" class="px-4 py-2 rounded-xl bg-[#22D3EE] text-[#0F172A] font-bold text-sm">搜尋</button>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead>
              <tr class="text-xs text-[#94A3B8] border-b border-slate-700/60">
                <th class="py-2 pr-3">ID</th>
                <th class="py-2 px-3">顯示名稱 / Email</th>
                <th class="py-2 px-3">角色</th>
                <th class="py-2 px-3">狀態</th>
                <th class="py-2 pl-3 text-right">操作</th>
              </tr>
            </thead>
            <tbody id="users-tbody" class="divide-y divide-slate-800/70"></tbody>
          </table>
        </div>
      </section>

      <!-- 4. Records -->
      <section id="tab-records" class="hidden bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6">
        <div class="flex items-center justify-between gap-2 mb-4">
          <h2 class="font-bold text-[#E2E8F0]">練習成績複核</h2>
          <label class="flex items-center gap-2 text-xs text-[#94A3B8] cursor-pointer">
            <input id="chk-flagged-only" type="checkbox" checked class="accent-[#22D3EE]" /> 僅顯示異常標記
          </label>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead>
              <tr class="text-xs text-[#94A3B8] border-b border-slate-700/60">
                <th class="py-2 pr-3">會員</th>
                <th class="py-2 px-3">軌道/模式</th>
                <th class="py-2 px-3 text-right">WPM</th>
                <th class="py-2 px-3 text-right">準確率</th>
                <th class="py-2 px-3">狀態</th>
                <th class="py-2 pl-3 text-right">操作</th>
              </tr>
            </thead>
            <tbody id="records-tbody" class="divide-y divide-slate-800/70 font-mono-code"></tbody>
          </table>
        </div>
      </section>

      <!-- 5. Battles Monitor -->
      <section id="tab-battles" class="hidden bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div class="flex items-center gap-2">
            <h2 class="font-bold text-[#E2E8F0]">對戰房間監控</h2>
            <select id="battle-filter" class="rounded-xl bg-[#0F172A] border border-slate-700 px-3 py-1.5 text-xs text-[#E2E8F0]">
              <option value="">全部狀態</option>
              <option value="waiting">等待中</option>
              <option value="playing">進行中</option>
              <option value="finished">已結束</option>
              <option value="closed">已關閉</option>
            </select>
          </div>
          <button id="btn-cleanup-battles" class="px-4 py-1.5 rounded-xl bg-amber-500/20 hover:bg-amber-500/30 border border-amber-500/40 text-amber-300 text-xs font-semibold">一鍵清理 6 小時前殭屍房</button>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs sm:text-sm">
            <thead>
              <tr class="text-xs text-[#94A3B8] border-b border-slate-700/60">
                <th class="py-2 pr-3">房號</th>
                <th class="py-2 px-3">房主</th>
                <th class="py-2 px-3">軌道/模式</th>
                <th class="py-2 px-3 text-center">人數</th>
                <th class="py-2 px-3">狀態</th>
                <th class="py-2 px-3">建立時間</th>
                <th class="py-2 pl-3 text-right">操作</th>
              </tr>
            </thead>
            <tbody id="battles-tbody" class="divide-y divide-slate-800/70 font-mono-code"></tbody>
          </table>
        </div>
      </section>

      <!-- 6. Feedback Tickets -->
      <section id="tab-feedback" class="hidden bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6 space-y-4">
        <div class="flex items-center justify-between gap-2">
          <h2 class="font-bold text-[#E2E8F0]">使用者回報與回饋單</h2>
          <select id="fb-filter" class="rounded-xl bg-[#0F172A] border border-slate-700 px-3 py-1.5 text-xs text-[#E2E8F0]">
            <option value="">全部狀態</option>
            <option value="pending">待處理</option>
            <option value="fixed">已修正</option>
            <option value="ignored">已忽略</option>
          </select>
        </div>
        <div id="feedback-list" class="space-y-3"></div>
      </section>

      <!-- 7. Security / Suspicious & IP Blacklist -->
      <section id="tab-security" class="hidden space-y-5">
        <div class="bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6">
          <h2 class="font-bold text-[#E2E8F0] mb-3">異常／高頻送分帳號</h2>
          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
              <thead>
                <tr class="text-xs text-[#94A3B8] border-b border-slate-700/60">
                  <th class="py-2 pr-3">會員</th>
                  <th class="py-2 px-3 text-right">總場次</th>
                  <th class="py-2 px-3 text-right">異常場次</th>
                  <th class="py-2 px-3 text-right">最高 WPM</th>
                  <th class="py-2 pl-3">狀態</th>
                </tr>
              </thead>
              <tbody id="sec-users-tbody" class="divide-y divide-slate-800/70 font-mono-code"></tbody>
            </table>
          </div>
        </div>

        <div class="bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6 space-y-4">
          <h2 class="font-bold text-[#E2E8F0]">IP 黑名單管理</h2>
          <form id="form-ip-block" class="flex flex-wrap gap-2">
            <input id="ip-addr" required placeholder="IPv4 / IPv6 位址" class="rounded-xl bg-[#0F172A] border border-slate-700 px-3 py-2 text-sm text-[#E2E8F0]" />
            <input id="ip-reason" placeholder="封鎖原因" class="flex-1 min-w-[180px] rounded-xl bg-[#0F172A] border border-slate-700 px-3 py-2 text-sm text-[#E2E8F0]" />
            <button type="submit" class="px-4 py-2 rounded-xl bg-rose-500/80 hover:bg-rose-500 text-white font-bold text-sm">加入黑名單</button>
          </form>
          <div id="blacklist-list" class="space-y-2 text-xs"></div>
        </div>
      </section>

      <!-- 8. Seasons / Challenges -->
      <section id="tab-seasons" class="hidden space-y-5">
        <form id="form-season" class="bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6 space-y-3">
          <h2 class="font-bold text-[#E2E8F0]">建立限時賽季／挑戰活動</h2>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <input id="ss-title" required placeholder="活動標題（例如：Python 語法週）" class="rounded-xl bg-[#0F172A] border border-slate-700 px-3.5 py-2 text-sm text-[#E2E8F0]" />
            <select id="ss-track" class="rounded-xl bg-[#0F172A] border border-slate-700 px-3.5 py-2 text-sm text-[#E2E8F0]">
              <option value="php">PHP</option>
              <option value="python">Python</option>
              <option value="csharp">C#</option>
              <option value="en_1200">英文 1200</option>
              <option value="en_7000">英文 7000</option>
            </select>
            <input id="ss-start" type="datetime-local" required class="rounded-xl bg-[#0F172A] border border-slate-700 px-3.5 py-2 text-sm text-[#E2E8F0]" />
            <input id="ss-end" type="datetime-local" required class="rounded-xl bg-[#0F172A] border border-slate-700 px-3.5 py-2 text-sm text-[#E2E8F0]" />
          </div>
          <input id="ss-desc" placeholder="簡短說明（顯示於首頁賽季橫幅）" class="w-full rounded-xl bg-[#0F172A] border border-slate-700 px-3.5 py-2 text-sm text-[#E2E8F0]" />
          <button type="submit" class="px-5 py-2 rounded-xl bg-[#F59E0B] text-[#0F172A] font-bold text-sm">建立活動</button>
        </form>
        <div id="seasons-list" class="space-y-3"></div>
      </section>

      <!-- 9. Announcements -->
      <section id="tab-announcements" class="hidden flex flex-col gap-5">
        <form id="form-ann" class="bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6 space-y-3">
          <h2 class="font-bold text-[#E2E8F0]">發布新系統公告</h2>
          <input id="ann-title" type="text" required placeholder="公告標題" class="w-full rounded-xl bg-[#0F172A] border border-slate-700 px-3.5 py-2 text-sm text-[#E2E8F0]" />
          <textarea id="ann-content" rows="2" required placeholder="公告內容" class="w-full rounded-xl bg-[#0F172A] border border-slate-700 px-3.5 py-2 text-sm text-[#E2E8F0]"></textarea>
          <button type="submit" class="px-5 py-2 rounded-xl bg-[#22D3EE] text-[#0F172A] font-bold text-sm">發布公告</button>
        </form>
        <div id="ann-list" class="space-y-3"></div>
      </section>

      <?php if ($isSuper): ?>
      <!-- 10. Export & Backup -->
      <section id="tab-export" class="hidden bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6 space-y-4">
        <h2 class="font-bold text-[#E2E8F0]">資料匯出與題庫備份（僅限 super_admin）</h2>
        <p class="text-sm text-[#94A3B8]">CSV 檔案內建 UTF-8 BOM，Excel 可直接開啟不亂碼。</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
          <a href="../api/admin/export.php?type=users" class="p-4 rounded-2xl bg-[#0F172A] border border-slate-700/70 hover:border-[#22D3EE]/60 transition-colors">
            <div class="font-bold text-[#22D3EE]">會員名單 CSV</div>
            <div class="text-xs text-[#94A3B8] mt-1">含角色、XP、等級與登入時間</div>
          </a>
          <a href="../api/admin/export.php?type=records" class="p-4 rounded-2xl bg-[#0F172A] border border-slate-700/70 hover:border-[#10B981]/60 transition-colors">
            <div class="font-bold text-[#10B981]">成績紀錄 CSV</div>
            <div class="text-xs text-[#94A3B8] mt-1">最近 5,000 筆練習紀錄</div>
          </a>
          <a href="../api/admin/export.php?type=logs" class="p-4 rounded-2xl bg-[#0F172A] border border-slate-700/70 hover:border-[#F59E0B]/60 transition-colors">
            <div class="font-bold text-[#F59E0B]">稽核日誌 CSV</div>
            <div class="text-xs text-[#94A3B8] mt-1">最近 2,000 筆管理操作</div>
          </a>
          <a href="../api/admin/export.php?type=banks_json" class="p-4 rounded-2xl bg-[#0F172A] border border-slate-700/70 hover:border-cyan-300/60 transition-colors">
            <div class="font-bold text-[#E2E8F0]">全題庫 JSON 備份</div>
            <div class="text-xs text-[#94A3B8] mt-1">打包全部 5 大軌道與 tracks.json</div>
          </a>
        </div>
      </section>

      <!-- 11. System Management / Health Diagnostics -->
      <section id="tab-system" class="hidden bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6 space-y-5">
        <div class="flex items-center justify-between">
          <h2 class="font-bold text-[#E2E8F0]">系統管理與環境健康診斷</h2>
          <button id="btn-refresh-sys" class="px-3 py-1.5 rounded-xl bg-slate-700 text-[#E2E8F0] text-xs font-semibold">重新檢測</button>
        </div>
        <div id="sys-grid" class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs"></div>
      </section>

      <!-- 12. System Updater -->
      <section id="tab-updater" class="hidden bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6 space-y-4">
        <h2 class="font-bold text-[#E2E8F0]">系統更新與資料庫遷移</h2>
        <div id="updater-info" class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs font-mono-code"></div>
        <div class="flex flex-wrap gap-3 pt-2">
          <button id="btn-check-gh" class="px-4 py-2 rounded-xl bg-[#22D3EE] text-[#0F172A] font-bold text-sm">檢查 GitHub 最新版本</button>
          <button id="btn-run-mig" class="px-4 py-2 rounded-xl bg-[#10B981] text-[#0F172A] font-bold text-sm">執行 P8 增量遷移 SQL</button>
          <button id="btn-bump-cache" class="px-4 py-2 rounded-xl bg-slate-700 text-[#E2E8F0] font-semibold text-sm">刷新靜態資源快取版號</button>
        </div>
        <div id="updater-result" class="text-xs text-[#94A3B8] bg-[#0F172A]/70 border border-slate-700/60 rounded-2xl p-4 hidden"></div>
      </section>

      <!-- 13. Settings -->
      <section id="tab-settings" class="hidden bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6">
        <h2 class="font-bold text-[#E2E8F0] mb-4">全站設定（僅限 super_admin）</h2>
        <form id="form-settings" class="space-y-4 max-w-xl">
          <label class="flex items-center justify-between gap-4 p-3 rounded-xl bg-[#0F172A]/70 border border-slate-700/60">
            <span class="text-sm text-[#E2E8F0]">維護模式</span>
            <input id="set-maintenance" type="checkbox" class="accent-[#F43F5E] w-4 h-4" />
          </label>
          <div>
            <label class="block text-xs text-[#94A3B8] mb-1">網站標題</label>
            <input id="set-title" type="text" class="w-full rounded-xl bg-[#0F172A] border border-slate-700 px-3.5 py-2 text-sm text-[#E2E8F0]" />
          </div>
          <button type="submit" class="px-5 py-2 rounded-xl bg-[#22D3EE] text-[#0F172A] font-bold text-sm">儲存設定</button>
        </form>
      </section>

      <!-- 14. Logs -->
      <section id="tab-logs" class="hidden bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6">
        <h2 class="font-bold text-[#E2E8F0] mb-4">管理員稽核日誌（僅限 super_admin）</h2>
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead>
              <tr class="text-[#94A3B8] border-b border-slate-700/60">
                <th class="py-2 pr-3">時間</th>
                <th class="py-2 px-3">操作者</th>
                <th class="py-2 px-3">動作</th>
                <th class="py-2 px-3">目標</th>
                <th class="py-2 pl-3">詳細</th>
              </tr>
            </thead>
            <tbody id="logs-tbody" class="divide-y divide-slate-800/70 font-mono-code"></tbody>
          </table>
        </div>
      </section>
      <?php endif; ?>
    <?php endif; ?>
  </main>

  <footer class="w-full border-t border-slate-800/80 bg-[#0F172A]/80 mt-auto">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-5 flex flex-wrap items-center justify-between gap-3 text-xs text-[#64748B]">
      <span class="font-mono-code text-[#94A3B8]">CodePulse • Admin Console v2.0 (P8)</span>
      <div>
        網站設計：<a href="https://seanweb.gt.tc" target="_blank" rel="noopener noreferrer" class="text-[#22D3EE] hover:text-cyan-300 hover:underline font-medium">seanweb.gt.tc</a>
      </div>
    </div>
  </footer>

  <?php if ($isAuthorized): ?>
  <script>
    (() => {
      "use strict";
      const CSRF = <?= json_encode($csrf) ?>;
      const IS_SUPER = <?= json_encode($isSuper) ?>;
      const elMsg = document.getElementById("admin-msg");

      function esc(str) {
        return String(str ?? "").replace(/[&<>"']/g, s => ({
          "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;"
        }[s]));
      }

      function notify(text, isErr = false) {
        elMsg.textContent = text;
        elMsg.className = `text-xs px-3 py-1.5 rounded-xl border ${
          isErr ? "bg-rose-500/15 border-rose-500/40 text-rose-300" : "bg-emerald-500/15 border-emerald-500/40 text-emerald-300"
        }`;
        elMsg.classList.remove("hidden");
        setTimeout(() => elMsg.classList.add("hidden"), 4500);
      }

      async function req(url, method = "GET", body = null) {
        const opts = { method, headers: {} };
        if (method !== "GET") {
          opts.headers["Content-Type"] = "application/json";
          opts.headers["X-CSRF-Token"] = CSRF;
          if (body !== null) opts.body = JSON.stringify(body);
        }
        const res = await fetch(url, opts);
        const data = await res.json();
        if (!res.ok || !data.ok) throw new Error(data.error || "操作失敗");
        return data;
      }

      // Tabs switching
      const allTabs = ["overview", "banks", "users", "records", "battles", "feedback", "security", "seasons", "announcements", "export", "system", "updater", "settings", "logs"];
      document.querySelectorAll("#admin-tabs button[data-tab]").forEach(btn => {
        btn.addEventListener("click", () => {
          document.querySelectorAll("#admin-tabs button").forEach(b => {
            b.classList.remove("active");
            b.classList.add("text-[#94A3B8]");
          });
          btn.classList.add("active");
          btn.classList.remove("text-[#94A3B8]");
          const t = btn.dataset.tab;
          allTabs.forEach(k => {
            const p = document.getElementById(`tab-${k}`);
            if (p) p.classList.toggle("hidden", k !== t);
          });
          if (t === "overview") { loadOverview(); loadAnalytics(); }
          if (t === "banks") loadBanks();
          if (t === "users") loadUsers();
          if (t === "records") loadRecords();
          if (t === "battles") loadBattles();
          if (t === "feedback") loadFeedback();
          if (t === "security") loadSecurity();
          if (t === "seasons") loadSeasons();
          if (t === "announcements") loadAnnouncements();
          if (t === "system" && IS_SUPER) loadSystem();
          if (t === "updater" && IS_SUPER) window.loadUpdater();
          if (t === "logs" && IS_SUPER) window.loadLogs();
        });
      });

      // 1. Overview & Analytics
      async function loadOverview() {
        try {
          const d = await req("../api/admin/settings.php");
          document.getElementById("stat-users").textContent = d.stats.users;
          document.getElementById("stat-records").textContent = d.stats.records;
          document.getElementById("stat-flagged").textContent = d.stats.flagged;
          document.getElementById("stat-battles").textContent = d.stats.battles;
          if (IS_SUPER) {
            document.getElementById("set-maintenance").checked = d.settings.maintenance_mode === "1";
            document.getElementById("set-title").value = d.settings.site_title || "";
          }
        } catch (e) { notify(e.message, true); }
      }

      async function loadAnalytics() {
        try {
          const d = await req("../api/admin/analytics.php");
          const cDaily = document.getElementById("chart-daily");
          cDaily.innerHTML = "";
          const maxCnt = Math.max(1, ...d.daily.map(x => Number(x.cnt)));
          if (!d.daily.length) {
            cDaily.innerHTML = `<div class="text-xs text-[#64748B]">近 14 日暫無有效練習資料</div>`;
          } else {
            d.daily.forEach(x => {
              const h = Math.max(8, Math.round((Number(x.cnt) / maxCnt) * 100));
              const col = document.createElement("div");
              col.className = "flex-1 flex flex-col items-center gap-1 min-w-[16px]";
              col.innerHTML = `
                <span class="text-[10px] font-mono-code text-[#94A3B8]">${Number(x.cnt)}</span>
                <div class="w-full rounded-t bg-[#22D3EE]/80 hover:bg-[#22D3EE]" style="height:${h}px" title="${esc(x.d)}: ${Number(x.cnt)} 次 (avg ${Number(x.avg_wpm)} WPM)"></div>
                <span class="text-[9px] font-mono-code text-[#64748B]">${esc(String(x.d).slice(5))}</span>
              `;
              cDaily.appendChild(col);
            });
          }

          const cTracks = document.getElementById("chart-tracks");
          cTracks.innerHTML = "";
          const maxT = Math.max(1, ...d.tracks.map(x => Number(x.cnt)));
          if (!d.tracks.length) {
            cTracks.innerHTML = `<div class="text-xs text-[#64748B]">尚無各軌道統計資料</div>`;
          } else {
            d.tracks.forEach(x => {
              const w = Math.max(4, Math.round((Number(x.cnt) / maxT) * 100));
              const row = document.createElement("div");
              row.innerHTML = `
                <div class="flex justify-between font-mono-code mb-1">
                  <span class="text-[#E2E8F0]">${esc(x.track_id)}</span>
                  <span class="text-[#94A3B8]">${Number(x.cnt)} 次 • ${Number(x.avg_wpm)} WPM • ${Number(x.avg_acc)}%</span>
                </div>
                <div class="w-full h-2 rounded-full bg-[#0F172A] overflow-hidden">
                  <div class="h-full bg-[#10B981] rounded-full" style="width:${w}%"></div>
                </div>
              `;
              cTracks.appendChild(row);
            });
          }
        } catch (e) { /* keep quiet if no data yet */ }
      }

      document.getElementById("btn-rebuild-pr").addEventListener("click", async () => {
        if (!confirm("確定重建 user_personal_bests 排行榜快取？")) return;
        try {
          const d = await req("../api/admin/analytics.php", "POST", { action: "rebuild_prs" });
          notify(`已重建 ${d.rebuilt_rows} 筆排行榜 PR`);
        } catch (e) { notify(e.message, true); }
      });

      // 2. Word Banks
      async function loadBanks() {
        const track = document.getElementById("bank-track").value;
        const q = document.getElementById("bank-search").value.trim();
        try {
          const d = await req(`../api/admin/banks.php?track=${encodeURIComponent(track)}${q ? `&q=${encodeURIComponent(q)}` : ""}`);
          document.getElementById("bank-meta").textContent = `總題數: ${d.total_count} • 可寫入: ${d.writable ? "是" : "否"}`;
          const tb = document.getElementById("banks-tbody");
          tb.innerHTML = "";
          d.items.forEach(it => {
            const tr = document.createElement("tr");
            tr.innerHTML = `
              <td class="py-2 pr-3 font-mono-code text-[#64748B]">#${Number(it.id)}</td>
              <td class="py-2 px-3 font-mono-code text-[#E2E8F0] font-semibold">${esc(it.term)}</td>
              <td class="py-2 px-3 text-[#94A3B8]">${esc(it.gloss)}</td>
              <td class="py-2 px-3 font-mono-code text-xs text-[#22D3EE]">${esc(it.category)}</td>
              <td class="py-2 px-3 font-mono-code text-xs text-[#94A3B8]">L${Number(it.level)}</td>
              <td class="py-2 pl-3 text-right">
                <button type="button" class="btn-del-bk px-2.5 py-1 rounded-lg text-xs bg-rose-500/20 text-rose-300">刪除</button>
              </td>
            `;
            tr.querySelector(".btn-del-bk").addEventListener("click", async () => {
              if (!confirm(`確定刪除詞彙「${it.term}」？`)) return;
              try {
                await req("../api/admin/banks.php", "DELETE", { track, id: Number(it.id) });
                notify("已刪除詞彙並同步 tracks.json");
                loadBanks();
              } catch (e) { notify(e.message, true); }
            });
            tb.appendChild(tr);
          });
        } catch (e) { notify(e.message, true); }
      }
      document.getElementById("btn-bank-search").addEventListener("click", loadBanks);
      document.getElementById("bank-track").addEventListener("change", loadBanks);
      document.getElementById("form-bank-add").addEventListener("submit", async e => {
        e.preventDefault();
        try {
          await req("../api/admin/banks.php", "POST", {
            track: document.getElementById("bank-track").value,
            term: document.getElementById("bk-term").value,
            gloss: document.getElementById("bk-gloss").value,
            category: document.getElementById("bk-cat").value || "general",
            level: Number(document.getElementById("bk-lvl").value)
          });
          e.target.reset();
          notify("已新增詞彙並同步 tracks.json");
          loadBanks();
        } catch (err) { notify(err.message, true); }
      });

      // 3. Users
      async function loadUsers() {
        const q = document.getElementById("user-search").value.trim();
        try {
          const d = await req(`../api/admin/users.php${q ? `?q=${encodeURIComponent(q)}` : ""}`);
          const tb = document.getElementById("users-tbody");
          tb.innerHTML = "";
          d.users.forEach(u => {
            const tr = document.createElement("tr");
            const nextStatus = u.status === "active" ? "suspended" : "active";
            tr.innerHTML = `
              <td class="py-2.5 pr-3 font-mono-code text-[#94A3B8]">#${Number(u.id)}</td>
              <td class="py-2.5 px-3"><div class="font-semibold text-[#E2E8F0]"></div><div class="text-xs text-[#64748B]"></div></td>
              <td class="py-2.5 px-3 font-mono-code text-xs text-[#22D3EE]">${esc(u.role)}</td>
              <td class="py-2.5 px-3 text-xs"><span class="px-2 py-0.5 rounded-full ${u.status === "active" ? "bg-emerald-500/20 text-emerald-300" : "bg-rose-500/20 text-rose-300"}">${esc(u.status)}</span></td>
              <td class="py-2.5 pl-3 text-right space-x-2"></td>
            `;
            tr.querySelector("div.font-semibold").textContent = u.display_name;
            tr.querySelector("div.text-xs").textContent = u.email;
            const btnSt = document.createElement("button");
            btnSt.type = "button";
            btnSt.textContent = u.status === "active" ? "停權" : "復原";
            btnSt.className = "px-2.5 py-1 rounded-lg text-xs bg-slate-700 hover:bg-slate-600 text-[#E2E8F0]";
            btnSt.addEventListener("click", async () => {
              try {
                await req("../api/admin/users.php", "PATCH", { user_id: Number(u.id), status: nextStatus });
                notify("已更新帳號狀態");
                loadUsers();
              } catch (e) { notify(e.message, true); }
            });
            tr.querySelector("td:last-child").appendChild(btnSt);
            tb.appendChild(tr);
          });
        } catch (e) { notify(e.message, true); }
      }
      document.getElementById("btn-user-search").addEventListener("click", loadUsers);

      // 4. Records
      async function loadRecords() {
        const flagged = document.getElementById("chk-flagged-only").checked ? "1" : "0";
        try {
          const d = await req(`../api/admin/records.php?flagged=${flagged}`);
          const tb = document.getElementById("records-tbody");
          tb.innerHTML = "";
          d.records.forEach(r => {
            const tr = document.createElement("tr");
            tr.innerHTML = `
              <td class="py-2.5 pr-3 font-sans text-[#E2E8F0]"></td>
              <td class="py-2.5 px-3 text-[#94A3B8]">${esc(r.track_id)} / ${esc(r.mode)}:${Number(r.mode_value)}</td>
              <td class="py-2.5 px-3 text-right text-[#22D3EE] font-bold">${Number(r.wpm).toFixed(1)}</td>
              <td class="py-2.5 px-3 text-right text-[#E2E8F0]">${Number(r.accuracy).toFixed(1)}%</td>
              <td class="py-2.5 px-3">${Number(r.is_flagged) === 1 ? '<span class="text-rose-400">異常</span>' : '<span class="text-emerald-400">正常</span>'}</td>
              <td class="py-2.5 pl-3 text-right space-x-2"></td>
            `;
            tr.querySelector("td:first-child").textContent = r.display_name;
            const ops = tr.querySelector("td:last-child");
            const bToggle = document.createElement("button");
            bToggle.className = "px-2 py-1 rounded bg-slate-700 text-xs text-[#E2E8F0] font-sans";
            bToggle.textContent = Number(r.is_flagged) === 1 ? "解除標記" : "標記異常";
            bToggle.addEventListener("click", async () => {
              try {
                await req("../api/admin/records.php", "PATCH", { record_id: Number(r.id), is_flagged: Number(r.is_flagged) === 1 ? 0 : 1 });
                notify("已更新標記");
                loadRecords();
              } catch (e) { notify(e.message, true); }
            });
            const bDel = document.createElement("button");
            bDel.className = "px-2 py-1 rounded bg-rose-500/20 text-xs text-rose-300 font-sans";
            bDel.textContent = "刪除";
            bDel.addEventListener("click", async () => {
              try {
                await req("../api/admin/records.php", "DELETE", { record_id: Number(r.id) });
                notify("已刪除該筆紀錄");
                loadRecords();
              } catch (e) { notify(e.message, true); }
            });
            ops.append(bToggle, bDel);
            tb.appendChild(tr);
          });
        } catch (e) { notify(e.message, true); }
      }
      document.getElementById("chk-flagged-only").addEventListener("change", loadRecords);

      // 5. Battles Monitor
      async function loadBattles() {
        const st = document.getElementById("battle-filter").value;
        try {
          const d = await req(`../api/admin/battles.php${st ? `?status=${encodeURIComponent(st)}` : ""}`);
          const tb = document.getElementById("battles-tbody");
          tb.innerHTML = "";
          d.rooms.forEach(r => {
            const tr = document.createElement("tr");
            tr.innerHTML = `
              <td class="py-2 pr-3 font-bold text-[#22D3EE]">${esc(r.room_code)}</td>
              <td class="py-2 px-3 font-sans text-[#E2E8F0]">${esc(r.host_name || "-")}</td>
              <td class="py-2 px-3 text-[#94A3B8]">${esc(r.track_id)} / ${esc(r.mode)}:${Number(r.mode_value)}</td>
              <td class="py-2 px-3 text-center text-[#E2E8F0]">${Number(r.player_count)}</td>
              <td class="py-2 px-3 text-xs text-[#F59E0B]">${esc(r.status)}</td>
              <td class="py-2 px-3 text-[#64748B]">${esc(r.created_at)}</td>
              <td class="py-2 pl-3 text-right space-x-1">
                <button class="b-close px-2 py-1 rounded bg-slate-700 text-[#E2E8F0] font-sans text-xs">關閉</button>
                <button class="b-del px-2 py-1 rounded bg-rose-500/20 text-rose-300 font-sans text-xs">刪除</button>
              </td>
            `;
            tr.querySelector(".b-close").addEventListener("click", async () => {
              await req("../api/admin/battles.php", "POST", { action: "close_room", room_id: Number(r.id) });
              notify("已關閉房間");
              loadBattles();
            });
            tr.querySelector(".b-del").addEventListener("click", async () => {
              await req("../api/admin/battles.php", "DELETE", { room_id: Number(r.id) });
              notify("已刪除房間");
              loadBattles();
            });
            tb.appendChild(tr);
          });
        } catch (e) { notify(e.message, true); }
      }
      document.getElementById("battle-filter").addEventListener("change", loadBattles);
      document.getElementById("btn-cleanup-battles").addEventListener("click", async () => {
        try {
          const d = await req("../api/admin/battles.php", "POST", { action: "cleanup_stale", hours: 6 });
          notify(`已關閉 ${d.closed_count} 個過期房間`);
          loadBattles();
        } catch (e) { notify(e.message, true); }
      });

      // 6. Feedback
      async function loadFeedback() {
        const st = document.getElementById("fb-filter").value;
        try {
          const d = await req(`../api/admin/feedback.php${st ? `?status=${encodeURIComponent(st)}` : ""}`);
          const list = document.getElementById("feedback-list");
          list.innerHTML = "";
          if (!d.tickets.length) {
            list.innerHTML = `<div class="text-xs text-[#64748B]">目前沒有回報單。</div>`;
            return;
          }
          d.tickets.forEach(t => {
            const card = document.createElement("div");
            card.className = "bg-[#0F172A]/70 border border-slate-700/60 rounded-2xl p-4 space-y-2 text-xs";
            card.innerHTML = `
              <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="font-bold text-sm text-[#E2E8F0]">${esc(t.subject)} <span class="text-[10px] font-mono-code text-[#22D3EE] ml-1">[${esc(t.category)} ${esc(t.track_id || "")}]</span></div>
                <span class="px-2 py-0.5 rounded-full bg-slate-800 text-[#F59E0B] font-mono-code">${esc(t.status)}</span>
              </div>
              <p class="text-[#94A3B8]">${esc(t.message)}</p>
              <div class="text-[#64748B]">${esc(t.user_name || "訪客")} • ${esc(t.contact_email || "未留信箱")} • ${esc(t.created_at)}</div>
              <div class="flex flex-wrap gap-2 pt-1">
                <button class="fb-fix px-2.5 py-1 rounded bg-emerald-500/20 text-emerald-300">標記已修正</button>
                <button class="fb-ign px-2.5 py-1 rounded bg-slate-700 text-[#94A3B8]">忽略</button>
                <button class="fb-del px-2.5 py-1 rounded bg-rose-500/20 text-rose-300">刪除</button>
              </div>
            `;
            card.querySelector(".fb-fix").addEventListener("click", async () => {
              await req("../api/admin/feedback.php", "PATCH", { id: Number(t.id), status: "fixed" });
              loadFeedback();
            });
            card.querySelector(".fb-ign").addEventListener("click", async () => {
              await req("../api/admin/feedback.php", "PATCH", { id: Number(t.id), status: "ignored" });
              loadFeedback();
            });
            card.querySelector(".fb-del").addEventListener("click", async () => {
              await req("../api/admin/feedback.php", "DELETE", { id: Number(t.id) });
              loadFeedback();
            });
            list.appendChild(card);
          });
        } catch (e) { notify(e.message, true); }
      }
      document.getElementById("fb-filter").addEventListener("change", loadFeedback);

      // 7. Security & Blacklist
      async function loadSecurity() {
        try {
          const d = await req("../api/admin/security.php");
          const tb = document.getElementById("sec-users-tbody");
          tb.innerHTML = "";
          d.suspicious_users.forEach(u => {
            const tr = document.createElement("tr");
            tr.innerHTML = `
              <td class="py-2 pr-3 font-sans text-[#E2E8F0]">${esc(u.display_name)} <span class="text-[#64748B] text-xs">(${esc(u.email)})</span></td>
              <td class="py-2 px-3 text-right">${Number(u.total_runs)}</td>
              <td class="py-2 px-3 text-right text-rose-400 font-bold">${Number(u.flagged_runs)}</td>
              <td class="py-2 px-3 text-right text-[#22D3EE]">${Number(u.max_wpm).toFixed(1)}</td>
              <td class="py-2 pl-3">${esc(u.status)}</td>
            `;
            tb.appendChild(tr);
          });
          const bl = document.getElementById("blacklist-list");
          bl.innerHTML = "";
          d.blacklist.forEach(b => {
            const row = document.createElement("div");
            row.className = "flex items-center justify-between gap-3 p-3 rounded-xl bg-[#0F172A]/70 border border-slate-700/60";
            row.innerHTML = `
              <div><code class="text-rose-300 font-bold">${esc(b.ip_address)}</code> <span class="text-[#94A3B8] ml-2">${esc(b.reason)}</span></div>
              <button class="px-2.5 py-1 rounded bg-slate-700 text-[#E2E8F0]">解除</button>
            `;
            row.querySelector("button").addEventListener("click", async () => {
              await req("../api/admin/security.php", "DELETE", { id: Number(b.id) });
              notify("已解除 IP 封鎖");
              loadSecurity();
            });
            bl.appendChild(row);
          });
        } catch (e) { notify(e.message, true); }
      }
      document.getElementById("form-ip-block").addEventListener("submit", async e => {
        e.preventDefault();
        try {
          await req("../api/admin/security.php", "POST", {
            ip_address: document.getElementById("ip-addr").value,
            reason: document.getElementById("ip-reason").value
          });
          e.target.reset();
          notify("已加入 IP 黑名單");
          loadSecurity();
        } catch (err) { notify(err.message, true); }
      });

      // 8. Seasons
      async function loadSeasons() {
        try {
          const d = await req("../api/admin/seasons.php");
          const list = document.getElementById("seasons-list");
          list.innerHTML = "";
          d.seasons.forEach(s => {
            const card = document.createElement("div");
            card.className = "bg-[#1E293B] border border-slate-700/60 rounded-2xl p-4 flex flex-wrap justify-between items-center gap-3 text-xs";
            card.innerHTML = `
              <div>
                <div class="font-bold text-sm text-[#F59E0B]">${esc(s.title)} <span class="font-mono-code text-[#22D3EE] ml-1">${esc(s.track_id)}</span></div>
                <div class="text-[#94A3B8] mt-1">${esc(s.description)}</div>
                <div class="text-[#64748B] mt-1 font-mono-code">${esc(s.starts_at)} ~ ${esc(s.ends_at)}</div>
              </div>
              <button class="px-3 py-1 rounded-lg bg-rose-500/20 text-rose-300">刪除</button>
            `;
            card.querySelector("button").addEventListener("click", async () => {
              await req("../api/admin/seasons.php", "DELETE", { id: Number(s.id) });
              loadSeasons();
            });
            list.appendChild(card);
          });
        } catch (e) { notify(e.message, true); }
      }
      document.getElementById("form-season").addEventListener("submit", async e => {
        e.preventDefault();
        try {
          await req("../api/admin/seasons.php", "POST", {
            title: document.getElementById("ss-title").value,
            track_id: document.getElementById("ss-track").value,
            description: document.getElementById("ss-desc").value,
            starts_at: document.getElementById("ss-start").value,
            ends_at: document.getElementById("ss-end").value
          });
          e.target.reset();
          notify("已建立賽季活動");
          loadSeasons();
        } catch (err) { notify(err.message, true); }
      });

      // 9. Announcements
      async function loadAnnouncements() {
        try {
          const d = await req("../api/admin/announcements.php");
          const list = document.getElementById("ann-list");
          list.innerHTML = "";
          d.announcements.forEach(a => {
            const card = document.createElement("div");
            card.className = "bg-[#1E293B] border border-slate-700/60 rounded-2xl p-4 flex flex-wrap justify-between gap-3";
            card.innerHTML = `
              <div>
                <div class="font-bold text-[#E2E8F0]"></div>
                <p class="text-xs text-[#94A3B8] mt-1"></p>
                <div class="text-[11px] text-[#64748B] mt-2">${esc(a.created_at)}</div>
              </div>
              <button type="button" class="self-start px-3 py-1 rounded-lg bg-rose-500/20 text-rose-300 text-xs">刪除</button>
            `;
            card.querySelector("div.font-bold").textContent = a.title;
            card.querySelector("p").textContent = a.content;
            card.querySelector("button").addEventListener("click", async () => {
              await req("../api/admin/announcements.php", "DELETE", { id: Number(a.id) });
              notify("已刪除公告");
              loadAnnouncements();
            });
            list.appendChild(card);
          });
        } catch (e) { notify(e.message, true); }
      }
      document.getElementById("form-ann").addEventListener("submit", async e => {
        e.preventDefault();
        try {
          await req("../api/admin/announcements.php", "POST", {
            title: document.getElementById("ann-title").value,
            content: document.getElementById("ann-content").value
          });
          e.target.reset();
          notify("公告已發布");
          loadAnnouncements();
        } catch (err) { notify(err.message, true); }
      });

      // Super Admin Modules
      async function loadSystem() {
        try {
          const d = await req("../api/admin/system.php");
          const g = document.getElementById("sys-grid");
          const secRows = Object.entries(d.security_checks).map(([k, v]) => {
            const bad = (k === "install_php_exists" && v === true) || (k !== "install_php_exists" && v === false);
            return `<div class="flex justify-between"><span>${esc(k)}</span><span class="font-mono-code ${bad ? "text-rose-400 font-bold" : "text-emerald-400"}">${v ? "true" : "false"}</span></div>`;
          }).join("");
          const tblRows = Object.entries(d.table_counts).map(([k, v]) =>
            `<div class="flex justify-between"><span>${esc(k)}</span><span class="font-mono-code text-[#22D3EE]">${v === null ? "未遷移" : Number(v)}</span></div>`
          ).join("");
          g.innerHTML = `
            <div class="p-4 rounded-2xl bg-[#0F172A]/70 border border-slate-700/60 space-y-2">
              <div class="font-bold text-sm text-[#E2E8F0]">執行環境</div>
              <div class="flex justify-between"><span>PHP 版本</span><span class="font-mono-code text-[#22D3EE]">${esc(d.php_version)}</span></div>
              <div class="flex justify-between"><span>MySQL / MariaDB</span><span class="font-mono-code text-[#22D3EE]">${esc(d.mysql_version)}</span></div>
              <div class="flex justify-between"><span>Google OAuth 金鑰</span><span class="font-mono-code">${d.google_oauth_configured ? "已設定" : "未設定"}</span></div>
              <div class="flex justify-between"><span>Ably 即時對戰金鑰</span><span class="font-mono-code">${d.ably_configured ? "已設定" : "未設定"}</span></div>
              <div class="flex justify-between"><span>剩餘空間 (MB)</span><span class="font-mono-code">${d.disk_free_mb ?? "-"}</span></div>
            </div>
            <div class="p-4 rounded-2xl bg-[#0F172A]/70 border border-slate-700/60 space-y-2">
              <div class="font-bold text-sm text-[#E2E8F0]">資安檢查（install.php 應為 false）</div>
              ${secRows}
            </div>
            <div class="p-4 rounded-2xl bg-[#0F172A]/70 border border-slate-700/60 space-y-1.5 md:col-span-2">
              <div class="font-bold text-sm text-[#E2E8F0] mb-2">資料表筆數統計</div>
              <div class="grid grid-cols-2 sm:grid-cols-3 gap-x-6 gap-y-1">${tblRows}</div>
            </div>
          `;
        } catch (e) { notify(e.message, true); }
      }
      if (IS_SUPER) {
        document.getElementById("btn-refresh-sys").addEventListener("click", loadSystem);

        async function loadUpdater() {
          try {
            const d = await req("../api/admin/updater.php");
            document.getElementById("updater-info").innerHTML = `
              <div class="p-3 rounded-xl bg-[#0F172A]/70 border border-slate-700/60"><div class="text-[#64748B]">程式版本</div><div class="text-[#22D3EE] text-lg font-bold">v${esc(d.local_version)}</div></div>
              <div class="p-3 rounded-xl bg-[#0F172A]/70 border border-slate-700/60"><div class="text-[#64748B]">階段</div><div class="text-[#10B981] text-lg font-bold">${esc(d.local_phase)}</div></div>
              <div class="p-3 rounded-xl bg-[#0F172A]/70 border border-slate-700/60"><div class="text-[#64748B]">DB 版號</div><div class="text-[#E2E8F0] text-lg font-bold">v${esc(d.db_version)}</div></div>
              <div class="p-3 rounded-xl bg-[#0F172A]/70 border border-slate-700/60"><div class="text-[#64748B]">快取戳記</div><div class="text-[#F59E0B] text-sm font-bold">${esc(d.asset_cache_ver || "-")}</div></div>
            `;
          } catch (e) { notify(e.message, true); }
        }
        window.loadUpdater = loadUpdater;

        const upRes = document.getElementById("updater-result");
        document.getElementById("btn-check-gh").addEventListener("click", async () => {
          upRes.classList.remove("hidden");
          upRes.textContent = "檢查 GitHub 最新提交中...";
          try {
            const d = await req("../api/admin/updater.php", "POST", { action: "check_github" });
            upRes.innerHTML = `遠端最新：<code class="text-[#22D3EE]">${esc(d.remote_sha)}</code> — ${esc(d.remote_message)}（${esc(d.remote_date)}）`;
          } catch (e) { upRes.textContent = e.message; }
        });
        document.getElementById("btn-run-mig").addEventListener("click", async () => {
          if (!confirm("確定執行 sql/migrations_p8.sql 增量遷移？")) return;
          try {
            const d = await req("../api/admin/updater.php", "POST", { action: "run_migrations" });
            upRes.classList.remove("hidden");
            upRes.textContent = `遷移完成！共執行 ${d.executed} 段 SQL（v${d.version}）。`;
            loadUpdater();
          } catch (e) { notify(e.message, true); }
        });
        document.getElementById("btn-bump-cache").addEventListener("click", async () => {
          try {
            const d = await req("../api/admin/updater.php", "POST", { action: "bump_cache" });
            notify(`快取版號已更新：${d.asset_cache_ver}`);
            loadUpdater();
          } catch (e) { notify(e.message, true); }
        });

        async function loadLogs() {
          try {
            const d = await req("../api/admin/logs.php");
            const tb = document.getElementById("logs-tbody");
            tb.innerHTML = "";
            d.logs.forEach(l => {
              const tr = document.createElement("tr");
              tr.innerHTML = `
                <td class="py-2 pr-3 text-[#64748B]">${esc(l.created_at)}</td>
                <td class="py-2 px-3 font-sans text-[#E2E8F0]"></td>
                <td class="py-2 px-3 text-[#22D3EE]">${esc(l.action)}</td>
                <td class="py-2 px-3 text-[#94A3B8]">${esc(l.target_type)}#${esc(l.target_id || "")}</td>
                <td class="py-2 pl-3 text-[#64748B] max-w-xs truncate"></td>
              `;
              tr.querySelector("td:nth-child(2)").textContent = l.actor_name || "-";
              tr.querySelector("td:nth-child(5)").textContent = l.detail_json || "";
              tb.appendChild(tr);
            });
          } catch (e) { notify(e.message, true); }
        }
        window.loadLogs = loadLogs;

        document.getElementById("form-settings").addEventListener("submit", async e => {
          e.preventDefault();
          try {
            await req("../api/admin/settings.php", "PATCH", {
              maintenance_mode: document.getElementById("set-maintenance").checked ? "1" : "0",
              site_title: document.getElementById("set-title").value
            });
            notify("全站設定已儲存");
          } catch (err) { notify(err.message, true); }
        });
      }

      loadOverview();
      loadAnalytics();
    })();
  </script>
  <?php endif; ?>
</body>
</html>
