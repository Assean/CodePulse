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
  <title>管理後台 v2.1 — CodePulse</title>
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
        <span class="text-[11px] font-mono-code px-2 py-0.5 rounded bg-cyan-500/15 text-[#22D3EE] border border-cyan-500/30">Admin P8.1 • v2.1</span>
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
          <h1 class="text-2xl font-bold text-[#E2E8F0]">營運與系統管理後台（Phase 8.1）</h1>
          <p class="text-xs text-[#94A3B8] mt-1">
            目前登入：<span class="text-[#E2E8F0] font-medium"><?= htmlspecialchars((string)$user['display_name'], ENT_QUOTES, 'UTF-8') ?></span>
            （<span class="font-mono-code text-[#22D3EE]"><?= htmlspecialchars((string)$user['role'], ENT_QUOTES, 'UTF-8') ?></span>）
          </p>
        </div>
        <div id="admin-msg" class="hidden text-xs px-3 py-1.5 rounded-xl border"></div>
      </div>

      <!-- Operational Tabs -->
      <div class="space-y-2 mb-6" id="admin-tabs">
        <div class="flex flex-wrap gap-1.5">
          <span class="text-[11px] text-[#64748B] self-center mr-1 font-mono-code">營運：</span>
          <button data-tab="overview" class="pill-btn active px-3 py-1.5 rounded-xl text-xs">營運概況＆圖表</button>
          <button data-tab="banks" class="pill-btn px-3 py-1.5 rounded-xl text-xs text-[#94A3B8]">題庫管理</button>
          <button data-tab="users" class="pill-btn px-3 py-1.5 rounded-xl text-xs text-[#94A3B8]">會員管理</button>
          <button data-tab="records" class="pill-btn px-3 py-1.5 rounded-xl text-xs text-[#94A3B8]">異常成績</button>
          <button data-tab="battles" class="pill-btn px-3 py-1.5 rounded-xl text-xs text-[#94A3B8]">對戰監控</button>
          <button data-tab="feedback" class="pill-btn px-3 py-1.5 rounded-xl text-xs text-[#94A3B8]">回報回饋</button>
          <button data-tab="security" class="pill-btn px-3 py-1.5 rounded-xl text-xs text-[#94A3B8]">異常 IP＆黑名單</button>
          <button data-tab="seasons" class="pill-btn px-3 py-1.5 rounded-xl text-xs text-[#94A3B8]">賽季活動</button>
          <button data-tab="announcements" class="pill-btn px-3 py-1.5 rounded-xl text-xs text-[#94A3B8]">系統公告</button>
        </div>
        <?php if ($isSuper): ?>
        <div class="flex flex-wrap gap-1.5 pt-1 border-t border-slate-800/70">
          <span class="text-[11px] text-[#22D3EE] self-center mr-1 font-mono-code">系統：</span>
          <button data-tab="settings" class="pill-btn px-3 py-1.5 rounded-xl text-xs text-[#94A3B8]">系統設定</button>
          <button data-tab="export" class="pill-btn px-3 py-1.5 rounded-xl text-xs text-[#94A3B8]">備份與匯出</button>
          <button data-tab="modules" class="pill-btn px-3 py-1.5 rounded-xl text-xs text-[#94A3B8]">模組管理</button>
          <button data-tab="system" class="pill-btn px-3 py-1.5 rounded-xl text-xs text-[#94A3B8]">系統診斷</button>
          <button data-tab="maintenance" class="pill-btn px-3 py-1.5 rounded-xl text-xs text-[#94A3B8]">網站維護</button>
          <button data-tab="updater" class="pill-btn px-3 py-1.5 rounded-xl text-xs text-[#94A3B8]">更新管理</button>
          <button data-tab="troubleshoot" class="pill-btn px-3 py-1.5 rounded-xl text-xs text-[#94A3B8]">故障排查</button>
          <button data-tab="logs" class="pill-btn px-3 py-1.5 rounded-xl text-xs text-[#94A3B8]">稽核日誌</button>
        </div>
        <?php endif; ?>
      </div>

      <!-- Operational Panels -->
      <section id="tab-overview" class="space-y-5">
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
          <div class="bg-[#1E293B] border border-slate-700/60 rounded-2xl p-5"><div class="text-xs text-[#94A3B8]">註冊會員數</div><div id="stat-users" class="font-mono-code text-3xl font-bold text-[#22D3EE] mt-1">-</div></div>
          <div class="bg-[#1E293B] border border-slate-700/60 rounded-2xl p-5"><div class="text-xs text-[#94A3B8]">累積練習場次</div><div id="stat-records" class="font-mono-code text-3xl font-bold text-[#10B981] mt-1">-</div></div>
          <div class="bg-[#1E293B] border border-slate-700/60 rounded-2xl p-5"><div class="text-xs text-[#94A3B8]">待複核異常成績</div><div id="stat-flagged" class="font-mono-code text-3xl font-bold text-[#F43F5E] mt-1">-</div></div>
          <div class="bg-[#1E293B] border border-slate-700/60 rounded-2xl p-5"><div class="text-xs text-[#94A3B8]">建立對戰房數</div><div id="stat-battles" class="font-mono-code text-3xl font-bold text-[#F59E0B] mt-1">-</div></div>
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

      <section id="tab-banks" class="hidden bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div class="flex flex-wrap gap-2 items-center">
            <select id="bank-track" class="rounded-xl bg-[#0F172A] border border-slate-700 px-3 py-2 text-sm text-[#E2E8F0]">
              <option value="php">PHP</option><option value="python">Python</option><option value="csharp">C#</option><option value="en_1200">英文 1200</option><option value="en_7000">英文 7000</option>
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
          <select id="bk-lvl" class="rounded-xl bg-[#0F172A] border border-slate-700 px-3 py-2 text-sm text-[#E2E8F0]"><option value="1">Level 1</option><option value="2">Level 2</option><option value="3">Level 3</option></select>
          <button type="submit" class="rounded-xl bg-[#10B981] text-[#0F172A] font-bold text-sm py-2">新增詞彙</button>
        </form>
        <div class="overflow-x-auto max-h-[420px]">
          <table class="w-full text-left text-sm"><thead class="sticky top-0 bg-[#1E293B]"><tr class="text-xs text-[#94A3B8] border-b border-slate-700/60"><th class="py-2 pr-3">ID</th><th class="py-2 px-3">詞彙</th><th class="py-2 px-3">釋義</th><th class="py-2 px-3">分類</th><th class="py-2 px-3">等級</th><th class="py-2 pl-3 text-right">操作</th></tr></thead><tbody id="banks-tbody" class="divide-y divide-slate-800/70"></tbody></table>
        </div>
      </section>

      <section id="tab-users" class="hidden bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6">
        <div class="flex flex-wrap gap-2 mb-4">
          <input id="user-search" type="text" placeholder="搜尋 Email 或暱稱..." class="flex-1 min-w-[200px] rounded-xl bg-[#0F172A] border border-slate-700 px-3.5 py-2 text-sm text-[#E2E8F0]" />
          <button id="btn-user-search" class="px-4 py-2 rounded-xl bg-[#22D3EE] text-[#0F172A] font-bold text-sm">搜尋</button>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-left text-sm"><thead><tr class="text-xs text-[#94A3B8] border-b border-slate-700/60"><th class="py-2 pr-3">ID</th><th class="py-2 px-3">顯示名稱 / Email</th><th class="py-2 px-3">角色</th><th class="py-2 px-3">狀態</th><th class="py-2 pl-3 text-right">操作</th></tr></thead><tbody id="users-tbody" class="divide-y divide-slate-800/70"></tbody></table>
        </div>
      </section>

      <section id="tab-records" class="hidden bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6">
        <div class="flex items-center justify-between gap-2 mb-4">
          <h2 class="font-bold text-[#E2E8F0]">練習成績複核</h2>
          <label class="flex items-center gap-2 text-xs text-[#94A3B8] cursor-pointer"><input id="chk-flagged-only" type="checkbox" checked class="accent-[#22D3EE]" /> 僅顯示異常標記</label>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-left text-sm"><thead><tr class="text-xs text-[#94A3B8] border-b border-slate-700/60"><th class="py-2 pr-3">會員</th><th class="py-2 px-3">軌道/模式</th><th class="py-2 px-3 text-right">WPM</th><th class="py-2 px-3 text-right">準確率</th><th class="py-2 px-3">狀態</th><th class="py-2 pl-3 text-right">操作</th></tr></thead><tbody id="records-tbody" class="divide-y divide-slate-800/70 font-mono-code"></tbody></table>
        </div>
      </section>

      <section id="tab-battles" class="hidden bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div class="flex items-center gap-2"><h2 class="font-bold text-[#E2E8F0]">對戰房間監控</h2><select id="battle-filter" class="rounded-xl bg-[#0F172A] border border-slate-700 px-3 py-1.5 text-xs text-[#E2E8F0]"><option value="">全部狀態</option><option value="waiting">等待中</option><option value="playing">進行中</option><option value="finished">已結束</option><option value="closed">已關閉</option></select></div>
          <button id="btn-cleanup-battles" class="px-4 py-1.5 rounded-xl bg-amber-500/20 hover:bg-amber-500/30 border border-amber-500/40 text-amber-300 text-xs font-semibold">一鍵清理 6 小時前殭屍房</button>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs sm:text-sm"><thead><tr class="text-xs text-[#94A3B8] border-b border-slate-700/60"><th class="py-2 pr-3">房號</th><th class="py-2 px-3">房主</th><th class="py-2 px-3">軌道/模式</th><th class="py-2 px-3 text-center">人數</th><th class="py-2 px-3">狀態</th><th class="py-2 px-3">建立時間</th><th class="py-2 pl-3 text-right">操作</th></tr></thead><tbody id="battles-tbody" class="divide-y divide-slate-800/70 font-mono-code"></tbody></table>
        </div>
      </section>

      <section id="tab-feedback" class="hidden bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6 space-y-4">
        <div class="flex items-center justify-between gap-2"><h2 class="font-bold text-[#E2E8F0]">使用者回報與回饋單</h2><select id="fb-filter" class="rounded-xl bg-[#0F172A] border border-slate-700 px-3 py-1.5 text-xs text-[#E2E8F0]"><option value="">全部狀態</option><option value="pending">待處理</option><option value="fixed">已修正</option><option value="ignored">已忽略</option></select></div>
        <div id="feedback-list" class="space-y-3"></div>
      </section>

      <section id="tab-security" class="hidden space-y-5">
        <div class="bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6">
          <h2 class="font-bold text-[#E2E8F0] mb-3">異常／高頻送分帳號</h2>
          <div class="overflow-x-auto"><table class="w-full text-left text-xs sm:text-sm"><thead><tr class="text-xs text-[#94A3B8] border-b border-slate-700/60"><th class="py-2 pr-3">會員</th><th class="py-2 px-3 text-right">總場次</th><th class="py-2 px-3 text-right">異常場次</th><th class="py-2 px-3 text-right">最高 WPM</th><th class="py-2 pl-3">狀態</th></tr></thead><tbody id="sec-users-tbody" class="divide-y divide-slate-800/70 font-mono-code"></tbody></table></div>
        </div>
        <div class="bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6 space-y-4">
          <h2 class="font-bold text-[#E2E8F0]">IP 黑名單管理</h2>
          <form id="form-ip-block" class="flex flex-wrap gap-2"><input id="ip-addr" required placeholder="IPv4 / IPv6 位址" class="rounded-xl bg-[#0F172A] border border-slate-700 px-3 py-2 text-sm text-[#E2E8F0]" /><input id="ip-reason" placeholder="封鎖原因" class="flex-1 min-w-[180px] rounded-xl bg-[#0F172A] border border-slate-700 px-3 py-2 text-sm text-[#E2E8F0]" /><button type="submit" class="px-4 py-2 rounded-xl bg-rose-500/80 hover:bg-rose-500 text-white font-bold text-sm">加入黑名單</button></form>
          <div id="blacklist-list" class="space-y-2 text-xs"></div>
        </div>
      </section>

      <section id="tab-seasons" class="hidden space-y-5">
        <form id="form-season" class="bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6 space-y-3">
          <h2 class="font-bold text-[#E2E8F0]">建立限時賽季／挑戰活動</h2>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <input id="ss-title" required placeholder="活動標題" class="rounded-xl bg-[#0F172A] border border-slate-700 px-3.5 py-2 text-sm text-[#E2E8F0]" />
            <select id="ss-track" class="rounded-xl bg-[#0F172A] border border-slate-700 px-3.5 py-2 text-sm text-[#E2E8F0]"><option value="php">PHP</option><option value="python">Python</option><option value="csharp">C#</option><option value="en_1200">英文 1200</option><option value="en_7000">英文 7000</option></select>
            <input id="ss-start" type="datetime-local" required class="rounded-xl bg-[#0F172A] border border-slate-700 px-3.5 py-2 text-sm text-[#E2E8F0]" />
            <input id="ss-end" type="datetime-local" required class="rounded-xl bg-[#0F172A] border border-slate-700 px-3.5 py-2 text-sm text-[#E2E8F0]" />
          </div>
          <input id="ss-desc" placeholder="簡短說明" class="w-full rounded-xl bg-[#0F172A] border border-slate-700 px-3.5 py-2 text-sm text-[#E2E8F0]" />
          <button type="submit" class="px-5 py-2 rounded-xl bg-[#F59E0B] text-[#0F172A] font-bold text-sm">建立活動</button>
        </form>
        <div id="seasons-list" class="space-y-3"></div>
      </section>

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
      <!-- 7 System Modules -->

      <!-- S1. 系統設定 -->
      <section id="tab-settings" class="hidden bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6 space-y-4">
        <h2 class="text-xl font-bold text-[#E2E8F0]">系統設定</h2>
        <form id="form-settings" class="space-y-4 max-w-xl">
          <div>
            <label class="block text-xs text-[#94A3B8] mb-1">網站標題</label>
            <input id="set-title" type="text" class="w-full rounded-xl bg-[#0F172A] border border-slate-700 px-3.5 py-2 text-sm text-[#E2E8F0]" />
          </div>
          <label class="flex items-center justify-between gap-4 p-3 rounded-xl bg-[#0F172A]/70 border border-slate-700/60">
            <div><div class="text-sm text-[#E2E8F0]">快速維護開關（建議至「網站維護」選擇完整 4 種模式）</div></div>
            <input id="set-maintenance" type="checkbox" class="accent-[#F43F5E] w-4 h-4" />
          </label>
          <button type="submit" class="px-5 py-2 rounded-xl bg-[#22D3EE] text-[#0F172A] font-bold text-sm">儲存設定</button>
        </form>
      </section>

      <!-- S2. 備份與匯出 -->
      <section id="tab-export" class="hidden space-y-5">
        <div id="bak-status-banner" class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 text-sm text-emerald-300">正在讀取備份紀錄...</div>
        <div class="bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6 space-y-4">
          <h2 class="text-lg font-bold text-[#E2E8F0]">1. 下載完整備份 (.zip)</h2>
          <p class="text-xs text-[#94A3B8]">將匯出全部資料庫資料表 SQL，並可選擇一併打包 <code class="font-mono-code text-[#22D3EE]">data/*.json</code> 題庫與設定檔。</p>
          <label class="flex items-center gap-2 text-xs text-[#E2E8F0] cursor-pointer"><input id="chk-bak-banks" type="checkbox" checked class="accent-[#22D3EE]" /> 也包含 data/ 題庫與狀態 JSON 檔案</label>
          <button id="btn-dl-fullzip" type="button" class="px-5 py-2.5 rounded-xl bg-[#22D3EE] hover:bg-cyan-300 text-[#0F172A] font-bold text-sm">下載完整備份 (.zip)</button>
          <p class="text-xs text-rose-300">備份內含會員帳號與密碼雜湊，請妥善保管，勿上傳至公開空間。</p>
        </div>
        <div class="bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6 space-y-3">
          <h2 class="text-lg font-bold text-[#E2E8F0]">2. 單項 CSV / JSON 匯出</h2>
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <a href="../api/admin/export.php?type=users" class="p-4 rounded-2xl bg-[#0F172A] border border-slate-700/70 hover:border-[#22D3EE]/60"><div class="font-bold text-[#22D3EE]">會員名單 CSV</div><div class="text-xs text-[#94A3B8] mt-1">Excel 可直接開啟</div></a>
            <a href="../api/admin/export.php?type=records" class="p-4 rounded-2xl bg-[#0F172A] border border-slate-700/70 hover:border-[#10B981]/60"><div class="font-bold text-[#10B981]">成績紀錄 CSV</div><div class="text-xs text-[#94A3B8] mt-1">最近 5,000 筆</div></a>
            <a href="../api/admin/export.php?type=logs" class="p-4 rounded-2xl bg-[#0F172A] border border-slate-700/70 hover:border-[#F59E0B]/60"><div class="font-bold text-[#F59E0B]">稽核日誌 CSV</div><div class="text-xs text-[#94A3B8] mt-1">最近 2,000 筆</div></a>
            <a href="../api/admin/export.php?type=banks_json" class="p-4 rounded-2xl bg-[#0F172A] border border-slate-700/70 hover:border-cyan-300/60"><div class="font-bold text-[#E2E8F0]">全題庫 JSON 備份</div><div class="text-xs text-[#94A3B8] mt-1">五大軌道＋tracks.json</div></a>
          </div>
        </div>
        <div class="bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6">
          <h2 class="text-lg font-bold text-[#E2E8F0] mb-3">備份紀錄（最近 10 筆）</h2>
          <div id="bak-history" class="space-y-2 text-xs font-mono-code text-[#94A3B8]"></div>
        </div>
      </section>

      <!-- S3. 模組管理 -->
      <section id="tab-modules" class="hidden bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6 space-y-4">
        <h2 class="text-xl font-bold text-[#E2E8F0]">模組管理</h2>
        <p class="text-xs text-[#94A3B8]">控制全站功能模組啟用狀態（儲存於 <code class="font-mono-code text-[#22D3EE]">data/modules.json</code>）。</p>
        <div id="modules-list" class="grid grid-cols-1 md:grid-cols-2 gap-3"></div>
      </section>

      <!-- S4. 系統診斷 -->
      <section id="tab-system" class="hidden space-y-4">
        <div class="flex items-center justify-between">
          <h2 class="text-xl font-bold text-[#E2E8F0]">系統診斷</h2>
          <button id="btn-refresh-sys" class="px-3.5 py-1.5 rounded-xl bg-slate-700 hover:bg-slate-600 text-[#E2E8F0] text-xs font-semibold">重新檢測</button>
        </div>
        <div id="sys-banner" class="p-4 rounded-2xl border text-sm font-medium">檢查中...</div>
        <div class="bg-[#1E293B] border border-slate-700/60 rounded-3xl overflow-hidden">
          <table class="w-full text-left text-xs sm:text-sm"><tbody id="sys-tbody" class="divide-y divide-slate-800/70"></tbody></table>
        </div>
      </section>

      <!-- S5. 網站維護（四種模式＋預覽＋緊急復原） -->
      <section id="tab-maintenance" class="hidden space-y-5">
        <div id="maint-status-banner" class="p-4 rounded-2xl border text-sm font-semibold">目前狀態：讀取中...</div>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
          <form id="form-maint" class="lg:col-span-7 bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6 space-y-3">
            <h2 class="text-lg font-bold text-[#E2E8F0] mb-2">切換網站模式（全站即時生效）</h2>
            <label class="flex items-start gap-3 p-3.5 rounded-2xl bg-[#0F172A]/70 border border-slate-700/70 cursor-pointer hover:border-emerald-400/50">
              <input type="radio" name="site_mode" value="normal" class="mt-1 accent-[#10B981]" />
              <div><div class="font-bold text-sm text-[#E2E8F0]">正常運作</div><div class="text-xs text-[#94A3B8]">所有人都可以正常使用網站與 API。</div></div>
            </label>
            <label class="flex items-start gap-3 p-3.5 rounded-2xl bg-[#0F172A]/70 border border-slate-700/70 cursor-pointer hover:border-amber-400/50">
              <input type="radio" name="site_mode" value="maintenance" class="mt-1 accent-[#F59E0B]" />
              <div><div class="font-bold text-sm text-[#E2E8F0]">維護中</div><div class="text-xs text-[#94A3B8]">訪客看到「網站維護中」，每分鐘自動重新整理。適合改設定、整理資料。</div></div>
            </label>
            <label class="flex items-start gap-3 p-3.5 rounded-2xl bg-[#0F172A]/70 border border-slate-700/70 cursor-pointer hover:border-cyan-400/50">
              <input type="radio" name="site_mode" value="updating" class="mt-1 accent-[#22D3EE]" />
              <div><div class="font-bold text-sm text-[#E2E8F0]">更新中</div><div class="text-xs text-[#94A3B8]">訪客看到「系統更新中」loading 畫面。適合上傳新程式與套用更新包期間。</div></div>
            </label>
            <label class="flex items-start gap-3 p-3.5 rounded-2xl bg-[#0F172A]/70 border border-slate-700/70 cursor-pointer hover:border-rose-400/50">
              <input type="radio" name="site_mode" value="disabled" class="mt-1 accent-[#F43F5E]" />
              <div><div class="font-bold text-sm text-[#E2E8F0]">停用</div><div class="text-xs text-[#94A3B8]">訪客看到「網站暫停服務」，不會自動重新整理。適合長時間關站。</div></div>
            </label>
            <div>
              <label class="block text-xs text-[#94A3B8] mb-1">顯示給訪客的說明（選填）</label>
              <textarea id="maint-msg" rows="2" placeholder="留空會顯示預設文字。" class="w-full rounded-xl bg-[#0F172A] border border-slate-700 px-3.5 py-2 text-sm text-[#E2E8F0]"></textarea>
            </div>
            <div>
              <label class="block text-xs text-[#94A3B8] mb-1">預計恢復時間（選填）</label>
              <input id="maint-eta" type="text" placeholder="例如：今晚 22:00" class="w-full rounded-xl bg-[#0F172A] border border-slate-700 px-3.5 py-2 text-sm text-[#E2E8F0]" />
            </div>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#22D3EE] hover:bg-cyan-300 text-[#0F172A] font-bold text-sm">套用模式</button>
          </form>

          <div class="lg:col-span-5 space-y-5">
            <div class="bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 space-y-2.5">
              <h3 class="font-bold text-sm text-[#E2E8F0]">預覽訪客看到的畫面</h3>
              <a href="../status.php?preview=maintenance" target="_blank" class="block px-4 py-2.5 rounded-xl bg-[#0F172A] border border-slate-700 hover:border-amber-400/50 text-xs text-[#E2E8F0]">維護中畫面預覽 ↗</a>
              <a href="../status.php?preview=updating" target="_blank" class="block px-4 py-2.5 rounded-xl bg-[#0F172A] border border-slate-700 hover:border-cyan-400/50 text-xs text-[#E2E8F0]">系統更新中畫面預覽 ↗</a>
              <a href="../status.php?preview=disabled" target="_blank" class="block px-4 py-2.5 rounded-xl bg-[#0F172A] border border-slate-700 hover:border-rose-400/50 text-xs text-[#E2E8F0]">網站暫停服務畫面預覽 ↗</a>
            </div>
            <div class="bg-amber-500/10 border border-amber-500/35 rounded-3xl p-5 space-y-2 text-xs text-amber-100 leading-relaxed">
              <div class="font-bold text-amber-300 text-sm">緊急復原說明</div>
              <p>萬一你自己也進不去網站：用 FTP 或主機檔案管理員，把 <code class="font-mono-code text-rose-300">data/maintenance.json</code> 刪掉，網站會立刻恢復。</p>
              <p class="text-amber-200/80">維護狀態儲存在檔案裡，不在資料庫，所以 MySQL 異常時這個機制依然有效；<code class="font-mono-code">profile.html</code> 與 <code class="font-mono-code">admin/index.php</code> 在任何模式下都可開啟。</p>
            </div>
          </div>
        </div>
      </section>

      <!-- S6. 更新管理（ZIP 更新包上傳檢查套用＋備份還原） -->
      <section id="tab-updater" class="hidden space-y-5">
        <div id="updater-info" class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs font-mono-code"></div>
        <div class="bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6 space-y-4">
          <div>
            <h2 class="text-lg font-bold text-[#E2E8F0]">1. 上傳 ZIP 更新包（8 MB 以內）</h2>
            <p class="text-xs text-[#94A3B8] mt-1">先檢查、再套用。套用前自動切換為「更新中」畫面並備份舊檔，出問題可一鍵還原。<code class="font-mono-code text-rose-300">includes/config.php</code>、<code class="font-mono-code text-rose-300">install.php</code>、<code class="font-mono-code text-rose-300">data/maintenance.json</code>、<code class="font-mono-code text-rose-300">data/backups/</code> 永遠不會被覆蓋。</p>
          </div>
          <input id="zip-file" type="file" accept=".zip" class="block w-full text-xs text-[#94A3B8] file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:bg-[#0F172A] file:text-[#22D3EE] file:font-semibold border border-slate-700 rounded-xl p-1.5 bg-[#0F172A]/60" />
          <label class="flex items-start gap-2.5 text-xs text-[#E2E8F0] cursor-pointer">
            <input id="chk-allow-core" type="checkbox" class="mt-0.5 accent-[#22D3EE]" />
            <span>允許更新核心（<code class="font-mono-code text-[#22D3EE]">includes/</code>、<code class="font-mono-code text-[#22D3EE]">api/</code>、<code class="font-mono-code text-[#22D3EE]">admin/</code> 與根目錄檔案；不勾選時僅更新 <code class="font-mono-code">assets/</code> 與 <code class="font-mono-code">data/</code>）</span>
          </label>
          <div class="flex flex-wrap gap-2">
            <button id="btn-zip-inspect" type="button" class="px-5 py-2 rounded-xl bg-[#22D3EE] text-[#0F172A] font-bold text-sm">上傳並檢查</button>
            <button id="btn-zip-apply" type="button" class="hidden px-5 py-2 rounded-xl bg-[#10B981] text-[#0F172A] font-bold text-sm">確認套用更新</button>
          </div>
          <div id="zip-inspect-box" class="hidden bg-[#0F172A]/80 border border-slate-700/60 rounded-2xl p-4 text-xs space-y-2"></div>
        </div>

        <div class="bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6 space-y-3">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-lg font-bold text-[#E2E8F0]">2. 備份與還原（保留最近 5 次）</h2>
            <div class="flex flex-wrap gap-2">
              <button id="btn-check-gh" class="px-3 py-1.5 rounded-xl bg-slate-700 text-[#E2E8F0] text-xs font-semibold">檢查 GitHub 最新版本</button>
              <button id="btn-run-mig" class="px-3 py-1.5 rounded-xl bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 text-xs font-semibold">執行 P8 增量遷移 SQL</button>
              <button id="btn-bump-cache" class="px-3 py-1.5 rounded-xl bg-slate-700 text-[#E2E8F0] text-xs font-semibold">刷新快取版號</button>
            </div>
          </div>
          <div id="updater-result" class="text-xs text-[#94A3B8] bg-[#0F172A]/70 border border-slate-700/60 rounded-2xl p-3 hidden"></div>
          <div id="update-backups-list" class="space-y-2 text-xs"></div>
        </div>
      </section>

      <!-- S7. 故障排查 -->
      <section id="tab-troubleshoot" class="hidden bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <h2 class="text-xl font-bold text-[#E2E8F0]">故障排查</h2>
          <div class="flex gap-2">
            <button id="btn-run-ts" class="px-4 py-1.5 rounded-xl bg-[#22D3EE] text-[#0F172A] font-bold text-xs">重新檢測</button>
            <button id="btn-ts-reset-maint" class="px-4 py-1.5 rounded-xl bg-amber-500/20 border border-amber-500/40 text-amber-300 text-xs font-semibold">強制解除維護模式</button>
          </div>
        </div>
        <div id="ts-list" class="space-y-2 text-xs"></div>
      </section>

      <!-- Logs -->
      <section id="tab-logs" class="hidden bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6">
        <h2 class="font-bold text-[#E2E8F0] mb-4">管理員稽核日誌（僅限 super_admin）</h2>
        <div class="overflow-x-auto"><table class="w-full text-left text-xs"><thead><tr class="text-[#94A3B8] border-b border-slate-700/60"><th class="py-2 pr-3">時間</th><th class="py-2 px-3">操作者</th><th class="py-2 px-3">動作</th><th class="py-2 px-3">目標</th><th class="py-2 pl-3">詳細</th></tr></thead><tbody id="logs-tbody" class="divide-y divide-slate-800/70 font-mono-code"></tbody></table></div>
      </section>
      <?php endif; ?>
    <?php endif; ?>
  </main>

  <footer class="w-full border-t border-slate-800/80 bg-[#0F172A]/80 mt-auto">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-5 flex flex-wrap items-center justify-between gap-3 text-xs text-[#64748B]">
      <span class="font-mono-code text-[#94A3B8]">CodePulse • Admin Console v2.1 (P8.1)</span>
      <div>網站設計：<a href="https://seanweb.gt.tc" target="_blank" rel="noopener noreferrer" class="text-[#22D3EE] hover:text-cyan-300 hover:underline font-medium">seanweb.gt.tc</a></div>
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
        return String(str ?? "").replace(/[&<>"']/g, s => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[s]));
      }
      function notify(text, isErr = false) {
        elMsg.textContent = text;
        elMsg.className = `text-xs px-3 py-1.5 rounded-xl border ${isErr ? "bg-rose-500/15 border-rose-500/40 text-rose-300" : "bg-emerald-500/15 border-emerald-500/40 text-emerald-300"}`;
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
        const text = await res.text();
        let data;
        try { data = JSON.parse(text); } catch {
          throw new Error(`伺服器回傳非 JSON（HTTP ${res.status}），請檢查 PHP 錯誤紀錄或資料庫遷移`);
        }
        if (!res.ok || !data.ok) throw new Error(data.error || "操作失敗");
        return data;
      }

      const allTabs = ["overview", "banks", "users", "records", "battles", "feedback", "security", "seasons", "announcements", "settings", "export", "modules", "system", "maintenance", "updater", "troubleshoot", "logs"];
      document.querySelectorAll("#admin-tabs button[data-tab]").forEach(btn => {
        btn.addEventListener("click", () => {
          document.querySelectorAll("#admin-tabs button").forEach(b => { b.classList.remove("active"); b.classList.add("text-[#94A3B8]"); });
          btn.classList.add("active");
          btn.classList.remove("text-[#94A3B8]");
          const t = btn.dataset.tab;
          allTabs.forEach(k => { const p = document.getElementById(`tab-${k}`); if (p) p.classList.toggle("hidden", k !== t); });
          if (t === "overview") { loadOverview(); loadAnalytics(); }
          if (t === "banks") loadBanks();
          if (t === "users") loadUsers();
          if (t === "records") loadRecords();
          if (t === "battles") loadBattles();
          if (t === "feedback") loadFeedback();
          if (t === "security") loadSecurity();
          if (t === "seasons") loadSeasons();
          if (t === "announcements") loadAnnouncements();
          if (IS_SUPER) {
            if (t === "export") window.loadExportHistory();
            if (t === "modules") window.loadModules();
            if (t === "system") window.loadSystem();
            if (t === "maintenance") window.loadMaintenance();
            if (t === "updater") window.loadUpdater();
            if (t === "troubleshoot") window.loadTroubleshoot();
            if (t === "logs") window.loadLogs();
          }
        });
      });

      // Operational loaders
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
          if (!d.daily.length) cDaily.innerHTML = `<div class="text-xs text-[#64748B]">近 14 日暫無有效練習資料</div>`;
          else d.daily.forEach(x => {
            const h = Math.max(8, Math.round((Number(x.cnt) / maxCnt) * 100));
            const col = document.createElement("div");
            col.className = "flex-1 flex flex-col items-center gap-1 min-w-[16px]";
            col.innerHTML = `<span class="text-[10px] font-mono-code text-[#94A3B8]">${Number(x.cnt)}</span><div class="w-full rounded-t bg-[#22D3EE]/80" style="height:${h}px" title="${esc(x.d)}"></div><span class="text-[9px] font-mono-code text-[#64748B]">${esc(String(x.d).slice(5))}</span>`;
            cDaily.appendChild(col);
          });
          const cTracks = document.getElementById("chart-tracks");
          cTracks.innerHTML = "";
          const maxT = Math.max(1, ...d.tracks.map(x => Number(x.cnt)));
          if (!d.tracks.length) cTracks.innerHTML = `<div class="text-xs text-[#64748B]">尚無各軌道統計資料</div>`;
          else d.tracks.forEach(x => {
            const w = Math.max(4, Math.round((Number(x.cnt) / maxT) * 100));
            const row = document.createElement("div");
            row.innerHTML = `<div class="flex justify-between font-mono-code mb-1"><span class="text-[#E2E8F0]">${esc(x.track_id)}</span><span class="text-[#94A3B8]">${Number(x.cnt)} 次 • ${Number(x.avg_wpm)} WPM</span></div><div class="w-full h-2 rounded-full bg-[#0F172A] overflow-hidden"><div class="h-full bg-[#10B981]" style="width:${w}%"></div></div>`;
            cTracks.appendChild(row);
          });
        } catch (_) {}
      }
      document.getElementById("btn-rebuild-pr").addEventListener("click", async () => {
        if (!confirm("確定重建 user_personal_bests 排行榜快取？")) return;
        try { const d = await req("../api/admin/analytics.php", "POST", { action: "rebuild_prs" }); notify(`已重建 ${d.rebuilt_rows} 筆排行榜 PR`); } catch (e) { notify(e.message, true); }
      });

      async function loadBanks() {
        const track = document.getElementById("bank-track").value;
        const q = document.getElementById("bank-search").value.trim();
        try {
          const d = await req(`../api/admin/banks.php?track=${encodeURIComponent(track)}${q ? `&q=${encodeURIComponent(q)}` : ""}`);
          document.getElementById("bank-meta").textContent = `總題數: ${d.total_count} • 可寫入: ${d.writable ? "是" : "否"}`;
          const tb = document.getElementById("banks-tbody"); tb.innerHTML = "";
          d.items.forEach(it => {
            const tr = document.createElement("tr");
            tr.innerHTML = `<td class="py-2 pr-3 font-mono-code text-[#64748B]">#${Number(it.id)}</td><td class="py-2 px-3 font-mono-code text-[#E2E8F0] font-semibold">${esc(it.term)}</td><td class="py-2 px-3 text-[#94A3B8]">${esc(it.gloss)}</td><td class="py-2 px-3 font-mono-code text-xs text-[#22D3EE]">${esc(it.category)}</td><td class="py-2 px-3 font-mono-code text-xs text-[#94A3B8]">L${Number(it.level)}</td><td class="py-2 pl-3 text-right"><button type="button" class="btn-del-bk px-2.5 py-1 rounded-lg text-xs bg-rose-500/20 text-rose-300">刪除</button></td>`;
            tr.querySelector(".btn-del-bk").addEventListener("click", async () => {
              if (!confirm(`確定刪除詞彙「${it.term}」？`)) return;
              try { await req("../api/admin/banks.php", "DELETE", { track, id: Number(it.id) }); notify("已刪除詞彙"); loadBanks(); } catch (e) { notify(e.message, true); }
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
          await req("../api/admin/banks.php", "POST", { track: document.getElementById("bank-track").value, term: document.getElementById("bk-term").value, gloss: document.getElementById("bk-gloss").value, category: document.getElementById("bk-cat").value || "general", level: Number(document.getElementById("bk-lvl").value) });
          e.target.reset(); notify("已新增詞彙"); loadBanks();
        } catch (err) { notify(err.message, true); }
      });

      async function loadUsers() {
        const q = document.getElementById("user-search").value.trim();
        try {
          const d = await req(`../api/admin/users.php${q ? `?q=${encodeURIComponent(q)}` : ""}`);
          const tb = document.getElementById("users-tbody"); tb.innerHTML = "";
          d.users.forEach(u => {
            const tr = document.createElement("tr");
            const nextStatus = u.status === "active" ? "suspended" : "active";
            tr.innerHTML = `<td class="py-2.5 pr-3 font-mono-code text-[#94A3B8]">#${Number(u.id)}</td><td class="py-2.5 px-3"><div class="font-semibold text-[#E2E8F0]"></div><div class="text-xs text-[#64748B]"></div></td><td class="py-2.5 px-3 font-mono-code text-xs text-[#22D3EE]">${esc(u.role)}</td><td class="py-2.5 px-3 text-xs"><span class="px-2 py-0.5 rounded-full ${u.status === "active" ? "bg-emerald-500/20 text-emerald-300" : "bg-rose-500/20 text-rose-300"}">${esc(u.status)}</span></td><td class="py-2.5 pl-3 text-right"></td>`;
            tr.querySelector("div.font-semibold").textContent = u.display_name;
            tr.querySelector("div.text-xs").textContent = u.email;
            const btnSt = document.createElement("button"); btnSt.type = "button"; btnSt.textContent = u.status === "active" ? "停權" : "復原"; btnSt.className = "px-2.5 py-1 rounded-lg text-xs bg-slate-700 text-[#E2E8F0]";
            btnSt.addEventListener("click", async () => { try { await req("../api/admin/users.php", "PATCH", { user_id: Number(u.id), status: nextStatus }); notify("已更新狀態"); loadUsers(); } catch (e) { notify(e.message, true); } });
            tr.querySelector("td:last-child").appendChild(btnSt); tb.appendChild(tr);
          });
        } catch (e) { notify(e.message, true); }
      }
      document.getElementById("btn-user-search").addEventListener("click", loadUsers);

      async function loadRecords() {
        const flagged = document.getElementById("chk-flagged-only").checked ? "1" : "0";
        try {
          const d = await req(`../api/admin/records.php?flagged=${flagged}`);
          const tb = document.getElementById("records-tbody"); tb.innerHTML = "";
          d.records.forEach(r => {
            const tr = document.createElement("tr");
            tr.innerHTML = `<td class="py-2.5 pr-3 font-sans text-[#E2E8F0]"></td><td class="py-2.5 px-3 text-[#94A3B8]">${esc(r.track_id)} / ${esc(r.mode)}:${Number(r.mode_value)}</td><td class="py-2.5 px-3 text-right text-[#22D3EE] font-bold">${Number(r.wpm).toFixed(1)}</td><td class="py-2.5 px-3 text-right text-[#E2E8F0]">${Number(r.accuracy).toFixed(1)}%</td><td class="py-2.5 px-3">${Number(r.is_flagged) === 1 ? '<span class="text-rose-400">異常</span>' : '<span class="text-emerald-400">正常</span>'}</td><td class="py-2.5 pl-3 text-right space-x-2"></td>`;
            tr.querySelector("td:first-child").textContent = r.display_name;
            const ops = tr.querySelector("td:last-child");
            const bToggle = document.createElement("button"); bToggle.className = "px-2 py-1 rounded bg-slate-700 text-xs text-[#E2E8F0] font-sans"; bToggle.textContent = Number(r.is_flagged) === 1 ? "解除標記" : "標記異常";
            bToggle.addEventListener("click", async () => { await req("../api/admin/records.php", "PATCH", { record_id: Number(r.id), is_flagged: Number(r.is_flagged) === 1 ? 0 : 1 }); loadRecords(); });
            const bDel = document.createElement("button"); bDel.className = "px-2 py-1 rounded bg-rose-500/20 text-xs text-rose-300 font-sans"; bDel.textContent = "刪除";
            bDel.addEventListener("click", async () => { await req("../api/admin/records.php", "DELETE", { record_id: Number(r.id) }); loadRecords(); });
            ops.append(bToggle, bDel); tb.appendChild(tr);
          });
        } catch (e) { notify(e.message, true); }
      }
      document.getElementById("chk-flagged-only").addEventListener("change", loadRecords);

      async function loadBattles() {
        const st = document.getElementById("battle-filter").value;
        try {
          const d = await req(`../api/admin/battles.php${st ? `?status=${encodeURIComponent(st)}` : ""}`);
          const tb = document.getElementById("battles-tbody"); tb.innerHTML = "";
          d.rooms.forEach(r => {
            const tr = document.createElement("tr");
            tr.innerHTML = `<td class="py-2 pr-3 font-bold text-[#22D3EE]">${esc(r.room_code)}</td><td class="py-2 px-3 font-sans text-[#E2E8F0]">${esc(r.host_name || "-")}</td><td class="py-2 px-3 text-[#94A3B8]">${esc(r.track_id)} / ${esc(r.mode)}:${Number(r.mode_value)}</td><td class="py-2 px-3 text-center text-[#E2E8F0]">${Number(r.player_count)}</td><td class="py-2 px-3 text-xs text-[#F59E0B]">${esc(r.status)}</td><td class="py-2 px-3 text-[#64748B]">${esc(r.created_at)}</td><td class="py-2 pl-3 text-right space-x-1"><button class="b-close px-2 py-1 rounded bg-slate-700 text-[#E2E8F0] font-sans text-xs">關閉</button><button class="b-del px-2 py-1 rounded bg-rose-500/20 text-rose-300 font-sans text-xs">刪除</button></td>`;
            tr.querySelector(".b-close").addEventListener("click", async () => { await req("../api/admin/battles.php", "POST", { action: "close_room", room_id: Number(r.id) }); loadBattles(); });
            tr.querySelector(".b-del").addEventListener("click", async () => { await req("../api/admin/battles.php", "DELETE", { room_id: Number(r.id) }); loadBattles(); });
            tb.appendChild(tr);
          });
        } catch (e) { notify(e.message, true); }
      }
      document.getElementById("battle-filter").addEventListener("change", loadBattles);
      document.getElementById("btn-cleanup-battles").addEventListener("click", async () => {
        const d = await req("../api/admin/battles.php", "POST", { action: "cleanup_stale", hours: 6 });
        notify(`已關閉 ${d.closed_count} 個過期房間`); loadBattles();
      });

      async function loadFeedback() {
        const st = document.getElementById("fb-filter").value;
        try {
          const d = await req(`../api/admin/feedback.php${st ? `?status=${encodeURIComponent(st)}` : ""}`);
          const list = document.getElementById("feedback-list"); list.innerHTML = "";
          if (!d.tickets.length) { list.innerHTML = `<div class="text-xs text-[#64748B]">目前沒有回報單。</div>`; return; }
          d.tickets.forEach(t => {
            const card = document.createElement("div"); card.className = "bg-[#0F172A]/70 border border-slate-700/60 rounded-2xl p-4 space-y-2 text-xs";
            card.innerHTML = `<div class="flex flex-wrap justify-between gap-2"><div class="font-bold text-sm text-[#E2E8F0]">${esc(t.subject)} <span class="text-[10px] font-mono-code text-[#22D3EE]">[${esc(t.category)}]</span></div><span class="px-2 py-0.5 rounded-full bg-slate-800 text-[#F59E0B] font-mono-code">${esc(t.status)}</span></div><p class="text-[#94A3B8]">${esc(t.message)}</p><div class="flex gap-2"><button class="fb-fix px-2.5 py-1 rounded bg-emerald-500/20 text-emerald-300">標記已修正</button><button class="fb-ign px-2.5 py-1 rounded bg-slate-700 text-[#94A3B8]">忽略</button><button class="fb-del px-2.5 py-1 rounded bg-rose-500/20 text-rose-300">刪除</button></div>`;
            card.querySelector(".fb-fix").addEventListener("click", async () => { await req("../api/admin/feedback.php", "PATCH", { id: Number(t.id), status: "fixed" }); loadFeedback(); });
            card.querySelector(".fb-ign").addEventListener("click", async () => { await req("../api/admin/feedback.php", "PATCH", { id: Number(t.id), status: "ignored" }); loadFeedback(); });
            card.querySelector(".fb-del").addEventListener("click", async () => { await req("../api/admin/feedback.php", "DELETE", { id: Number(t.id) }); loadFeedback(); });
            list.appendChild(card);
          });
        } catch (e) { notify(e.message, true); }
      }
      document.getElementById("fb-filter").addEventListener("change", loadFeedback);

      async function loadSecurity() {
        try {
          const d = await req("../api/admin/security.php");
          const tb = document.getElementById("sec-users-tbody"); tb.innerHTML = "";
          d.suspicious_users.forEach(u => {
            const tr = document.createElement("tr");
            tr.innerHTML = `<td class="py-2 pr-3 font-sans text-[#E2E8F0]">${esc(u.display_name)}</td><td class="py-2 px-3 text-right">${Number(u.total_runs)}</td><td class="py-2 px-3 text-right text-rose-400 font-bold">${Number(u.flagged_runs)}</td><td class="py-2 px-3 text-right text-[#22D3EE]">${Number(u.max_wpm).toFixed(1)}</td><td class="py-2 pl-3">${esc(u.status)}</td>`;
            tb.appendChild(tr);
          });
          const bl = document.getElementById("blacklist-list"); bl.innerHTML = "";
          d.blacklist.forEach(b => {
            const row = document.createElement("div"); row.className = "flex items-center justify-between gap-3 p-3 rounded-xl bg-[#0F172A]/70 border border-slate-700/60";
            row.innerHTML = `<div><code class="text-rose-300 font-bold">${esc(b.ip_address)}</code> <span class="text-[#94A3B8] ml-2">${esc(b.reason)}</span></div><button class="px-2.5 py-1 rounded bg-slate-700 text-[#E2E8F0]">解除</button>`;
            row.querySelector("button").addEventListener("click", async () => { await req("../api/admin/security.php", "DELETE", { id: Number(b.id) }); loadSecurity(); });
            bl.appendChild(row);
          });
        } catch (e) { notify(e.message, true); }
      }
      document.getElementById("form-ip-block").addEventListener("submit", async e => {
        e.preventDefault();
        try { await req("../api/admin/security.php", "POST", { ip_address: document.getElementById("ip-addr").value, reason: document.getElementById("ip-reason").value }); e.target.reset(); notify("已加入黑名單"); loadSecurity(); } catch (err) { notify(err.message, true); }
      });

      async function loadSeasons() {
        try {
          const d = await req("../api/admin/seasons.php");
          const list = document.getElementById("seasons-list"); list.innerHTML = "";
          d.seasons.forEach(s => {
            const card = document.createElement("div"); card.className = "bg-[#1E293B] border border-slate-700/60 rounded-2xl p-4 flex justify-between items-center gap-3 text-xs";
            card.innerHTML = `<div><div class="font-bold text-sm text-[#F59E0B]">${esc(s.title)} <span class="font-mono-code text-[#22D3EE]">${esc(s.track_id)}</span></div><div class="text-[#94A3B8] mt-1">${esc(s.description)}</div><div class="text-[#64748B] mt-1 font-mono-code">${esc(s.starts_at)} ~ ${esc(s.ends_at)}</div></div><button class="px-3 py-1 rounded-lg bg-rose-500/20 text-rose-300">刪除</button>`;
            card.querySelector("button").addEventListener("click", async () => { await req("../api/admin/seasons.php", "DELETE", { id: Number(s.id) }); loadSeasons(); });
            list.appendChild(card);
          });
        } catch (e) { notify(e.message, true); }
      }
      document.getElementById("form-season").addEventListener("submit", async e => {
        e.preventDefault();
        try { await req("../api/admin/seasons.php", "POST", { title: document.getElementById("ss-title").value, track_id: document.getElementById("ss-track").value, description: document.getElementById("ss-desc").value, starts_at: document.getElementById("ss-start").value, ends_at: document.getElementById("ss-end").value }); e.target.reset(); notify("已建立活動"); loadSeasons(); } catch (err) { notify(err.message, true); }
      });

      async function loadAnnouncements() {
        try {
          const d = await req("../api/admin/announcements.php");
          const list = document.getElementById("ann-list"); list.innerHTML = "";
          d.announcements.forEach(a => {
            const card = document.createElement("div"); card.className = "bg-[#1E293B] border border-slate-700/60 rounded-2xl p-4 flex justify-between gap-3";
            card.innerHTML = `<div><div class="font-bold text-[#E2E8F0]"></div><p class="text-xs text-[#94A3B8] mt-1"></p><div class="text-[11px] text-[#64748B] mt-2">${esc(a.created_at)}</div></div><button class="self-start px-3 py-1 rounded-lg bg-rose-500/20 text-rose-300 text-xs">刪除</button>`;
            card.querySelector("div.font-bold").textContent = a.title; card.querySelector("p").textContent = a.content;
            card.querySelector("button").addEventListener("click", async () => { await req("../api/admin/announcements.php", "DELETE", { id: Number(a.id) }); loadAnnouncements(); });
            list.appendChild(card);
          });
        } catch (e) { notify(e.message, true); }
      }
      document.getElementById("form-ann").addEventListener("submit", async e => {
        e.preventDefault();
        try { await req("../api/admin/announcements.php", "POST", { title: document.getElementById("ann-title").value, content: document.getElementById("ann-content").value }); e.target.reset(); notify("公告已發布"); loadAnnouncements(); } catch (err) { notify(err.message, true); }
      });

      // --- 7 Super Admin System Modules ---
      if (IS_SUPER) {
        // S1. Settings
        document.getElementById("form-settings").addEventListener("submit", async e => {
          e.preventDefault();
          try { await req("../api/admin/settings.php", "PATCH", { maintenance_mode: document.getElementById("set-maintenance").checked ? "1" : "0", site_title: document.getElementById("set-title").value }); notify("全站設定已儲存"); } catch (err) { notify(err.message, true); }
        });

        // S2. Backup & Export
        document.getElementById("btn-dl-fullzip").addEventListener("click", () => {
          const inc = document.getElementById("chk-bak-banks").checked ? "1" : "0";
          window.location.href = `../api/admin/export.php?type=full_zip&include_banks=${inc}`;
          setTimeout(() => window.loadExportHistory(), 1500);
        });
        window.loadExportHistory = async function () {
          try {
            const d = await req("../api/admin/export.php?type=history");
            const banner = document.getElementById("bak-status-banner");
            const list = document.getElementById("bak-history");
            list.innerHTML = "";
            if (!d.history.length) {
              banner.textContent = "尚未建立過完整備份，建議立即下載一份。";
              list.innerHTML = `<div>尚無備份紀錄</div>`;
              return;
            }
            const last = d.history[0];
            banner.textContent = `上次備份：${last.created_at}（${last.tables} 張表，${last.rows} 筆，${last.size_kb} KB）`;
            d.history.forEach(h => {
              const row = document.createElement("div");
              row.className = "flex flex-wrap justify-between gap-2 p-3 rounded-xl bg-[#0F172A]/70 border border-slate-700/60";
              row.innerHTML = `<span class="text-[#E2E8F0]">下載備份・${esc(h.by)}</span><span>${Number(h.tables)} 張表、${Number(h.rows)} 筆、${Number(h.files)} 檔、${Number(h.size_kb)} KB・${esc(h.created_at)}</span>`;
              list.appendChild(row);
            });
          } catch (_) {}
        };

        // S3. Modules
        window.loadModules = async function () {
          try {
            const d = await req("../api/admin/modules.php");
            const box = document.getElementById("modules-list"); box.innerHTML = "";
            Object.entries(d.modules).forEach(([k, m]) => {
              const card = document.createElement("div");
              card.className = "flex items-center justify-between gap-3 p-4 rounded-2xl bg-[#0F172A]/70 border border-slate-700/60";
              card.innerHTML = `<div><div class="font-bold text-sm text-[#E2E8F0]">${esc(m.name)}</div><div class="text-xs text-[#94A3B8] mt-0.5">${esc(m.desc)}</div></div><button class="px-3 py-1.5 rounded-xl text-xs font-bold ${m.enabled ? "bg-emerald-500/20 text-emerald-300 border border-emerald-500/40" : "bg-slate-800 text-[#94A3B8] border border-slate-700"}">${m.enabled ? "啟用中" : "已停用"}</button>`;
              card.querySelector("button").addEventListener("click", async () => {
                try { await req("../api/admin/modules.php", "PATCH", { key: k, enabled: !m.enabled }); notify("已更新模組狀態"); window.loadModules(); } catch (e) { notify(e.message, true); }
              });
              box.appendChild(card);
            });
          } catch (e) { notify(e.message, true); }
        };

        // S4. System Diagnostics
        window.loadSystem = async function () {
          try {
            const d = await req("../api/admin/system.php");
            const banner = document.getElementById("sys-banner");
            if (d.summary.errors > 0) {
              banner.className = "p-4 rounded-2xl border bg-rose-500/15 border-rose-500/40 text-rose-300 text-sm font-semibold";
              banner.textContent = `發現 ${d.summary.errors} 項異常、${d.summary.warnings} 項建議注意`;
            } else if (d.summary.warnings > 0) {
              banner.className = "p-4 rounded-2xl border bg-amber-500/15 border-amber-500/40 text-amber-200 text-sm font-semibold";
              banner.textContent = `沒有嚴重問題，但有 ${d.summary.warnings} 項建議注意`;
            } else {
              banner.className = "p-4 rounded-2xl border bg-emerald-500/15 border-emerald-500/40 text-emerald-300 text-sm font-semibold";
              banner.textContent = "全部檢查項目正常！";
            }
            const tb = document.getElementById("sys-tbody"); tb.innerHTML = "";
            d.items.forEach(it => {
              const badge = it.status === "ok"
                ? `<span class="px-2.5 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 text-xs font-bold">正常</span>`
                : it.status === "warn"
                  ? `<span class="px-2.5 py-0.5 rounded-full bg-amber-500/20 text-amber-300 text-xs font-bold">注意</span>`
                  : `<span class="px-2.5 py-0.5 rounded-full bg-rose-500/20 text-rose-300 text-xs font-bold">異常</span>`;
              const tr = document.createElement("tr");
              tr.innerHTML = `<td class="py-3 px-4 text-[#E2E8F0] w-1/3">${esc(it.label)}</td><td class="py-3 px-4 font-mono-code text-[#94A3B8]">${esc(it.value)}</td><td class="py-3 px-4 text-right">${badge}</td>`;
              tb.appendChild(tr);
            });
          } catch (e) { notify(e.message, true); }
        };
        document.getElementById("btn-refresh-sys").addEventListener("click", window.loadSystem);

        // S5. Site Maintenance (4 Modes)
        const modeLabels = { normal: "正常運作", maintenance: "維護中", updating: "更新中", disabled: "停用" };
        window.loadMaintenance = async function () {
          try {
            const d = await req("../api/admin/maintenance.php");
            const st = d.state;
            const b = document.getElementById("maint-status-banner");
            const cls = st.mode === "normal" ? "bg-emerald-500/15 border-emerald-500/40 text-emerald-300" : st.mode === "updating" ? "bg-cyan-500/15 border-cyan-500/40 text-[#22D3EE]" : st.mode === "maintenance" ? "bg-amber-500/15 border-amber-500/40 text-amber-300" : "bg-rose-500/15 border-rose-500/40 text-rose-300";
            b.className = `p-4 rounded-2xl border text-sm font-semibold ${cls}`;
            b.textContent = `目前狀態：${modeLabels[st.mode] || st.mode}`;
            const radio = document.querySelector(`input[name="site_mode"][value="${st.mode}"]`);
            if (radio) radio.checked = true;
            document.getElementById("maint-msg").value = st.message || "";
            document.getElementById("maint-eta").value = st.eta || "";
          } catch (e) { notify(e.message, true); }
        };
        document.getElementById("form-maint").addEventListener("submit", async e => {
          e.preventDefault();
          const checked = document.querySelector('input[name="site_mode"]:checked');
          try {
            await req("../api/admin/maintenance.php", "POST", { mode: checked ? checked.value : "normal", message: document.getElementById("maint-msg").value, eta: document.getElementById("maint-eta").value });
            notify("已套用網站維護模式");
            window.loadMaintenance();
          } catch (err) { notify(err.message, true); }
        });

        // S6. ZIP Updater
        function renderUpdateBackups(list) {
          const box = document.getElementById("update-backups-list"); box.innerHTML = "";
          if (!list || !list.length) { box.innerHTML = `<div class="text-[#64748B]">尚無更新前自動備份紀錄</div>`; return; }
          list.forEach(b => {
            const row = document.createElement("div");
            row.className = "flex flex-wrap items-center justify-between gap-2 p-3 rounded-xl bg-[#0F172A]/70 border border-slate-700/60";
            row.innerHTML = `<div><span class="font-mono-code font-bold text-[#E2E8F0]">${esc(b.created_at)}</span><span class="text-[#94A3B8] ml-2">更新 ${Number(b.updated)}、新增 ${Number(b.added)} 個檔案・${esc(b.by)}</span></div><div class="flex gap-2"><button class="btn-restore px-2.5 py-1 rounded-lg bg-rose-500/20 border border-rose-500/40 text-rose-300">還原到更新前</button><button class="btn-del-bak px-2.5 py-1 rounded-lg bg-slate-700 text-[#E2E8F0]">刪除</button></div>`;
            row.querySelector(".btn-restore").addEventListener("click", async () => {
              if (!confirm("確定還原至此更新前備份？")) return;
              try { await req("../api/admin/updater.php", "POST", { action: "restore_backup", id: b.id }); notify("已還原到更新前狀態"); window.loadUpdater(); } catch (e) { notify(e.message, true); }
            });
            row.querySelector(".btn-del-bak").addEventListener("click", async () => {
              try { const d = await req("../api/admin/updater.php", "POST", { action: "delete_backup", id: b.id }); renderUpdateBackups(d.backups); } catch (e) { notify(e.message, true); }
            });
            box.appendChild(row);
          });
        }

        window.loadUpdater = async function () {
          try {
            const d = await req("../api/admin/updater.php");
            document.getElementById("updater-info").innerHTML = `
              <div class="p-3 rounded-xl bg-[#0F172A]/70 border border-slate-700/60"><div class="text-[#64748B]">程式版本</div><div class="text-[#22D3EE] text-lg font-bold">v${esc(d.local_version)}</div></div>
              <div class="p-3 rounded-xl bg-[#0F172A]/70 border border-slate-700/60"><div class="text-[#64748B]">階段</div><div class="text-[#10B981] text-lg font-bold">${esc(d.local_phase)}</div></div>
              <div class="p-3 rounded-xl bg-[#0F172A]/70 border border-slate-700/60"><div class="text-[#64748B]">ZIP 引擎</div><div class="text-lg font-bold ${d.zip_supported ? "text-emerald-400" : "text-rose-400"}">${d.zip_supported ? "可用" : "缺失"}</div></div>
              <div class="p-3 rounded-xl bg-[#0F172A]/70 border border-slate-700/60"><div class="text-[#64748B]">快取戳記</div><div class="text-[#F59E0B] text-sm font-bold">${esc(d.asset_cache_ver || "-")}</div></div>`;
            renderUpdateBackups(d.backups);
          } catch (e) { notify(e.message, true); }
        };

        async function uploadZip(action) {
          const inp = document.getElementById("zip-file");
          if (!inp.files || !inp.files[0]) { notify("請先選擇 .zip 更新包", true); return; }
          const fd = new FormData();
          fd.append("action", action);
          fd.append("allow_core", document.getElementById("chk-allow-core").checked ? "1" : "0");
          fd.append("update_zip", inp.files[0]);
          const res = await fetch("../api/admin/updater.php", { method: "POST", headers: { "X-CSRF-Token": CSRF }, body: fd });
          const text = await res.text();
          let d;
          try { d = JSON.parse(text); } catch {
            throw new Error(`上傳端點回傳非 JSON（HTTP ${res.status}），請檢查 PHP 錯誤紀錄`);
          }
          if (!res.ok || !d.ok) throw new Error(d.error || "上傳處理失敗");
          return d;
        }
        document.getElementById("btn-zip-inspect").addEventListener("click", async () => {
          const box = document.getElementById("zip-inspect-box");
          try {
            const d = await uploadZip("inspect");
            box.classList.remove("hidden");
            box.innerHTML = `<div class="text-[#E2E8F0] font-bold">檢查結果：將更新 <span class="text-[#22D3EE]">${Number(d.update_count)}</span> 檔、新增 <span class="text-[#10B981]">${Number(d.add_count)}</span> 檔、略過保護/非允許 <span class="text-[#94A3B8]">${Number(d.skip_count)}</span> 檔</div><div class="font-mono-code text-[#94A3B8] max-h-36 overflow-y-auto">${[...d.to_update.map(f => "更新: " + esc(f)), ...d.to_add.map(f => "新增: " + esc(f))].join("<br/>")}</div>`;
            document.getElementById("btn-zip-apply").classList.toggle("hidden", (d.update_count + d.add_count) === 0);
          } catch (e) { notify(e.message, true); }
        });
        document.getElementById("btn-zip-apply").addEventListener("click", async () => {
          if (!confirm("確定套用此 ZIP 更新包？系統將自動備份被覆蓋檔案並暫時進入「更新中」畫面。")) return;
          try {
            const d = await uploadZip("apply");
            notify(`套用完成！已更新 ${d.backup.updated} 檔、新增 ${d.backup.added} 檔`);
            document.getElementById("btn-zip-apply").classList.add("hidden");
            renderUpdateBackups(d.backups);
          } catch (e) { notify(e.message, true); }
        });

        const upRes = document.getElementById("updater-result");
        document.getElementById("btn-check-gh").addEventListener("click", async () => {
          upRes.classList.remove("hidden"); upRes.textContent = "檢查 GitHub 中...";
          try { const d = await req("../api/admin/updater.php", "POST", { action: "check_github" }); upRes.innerHTML = `遠端最新：<code class="text-[#22D3EE]">${esc(d.remote_sha)}</code> — ${esc(d.remote_message)}`; } catch (e) { upRes.textContent = e.message; }
        });
        document.getElementById("btn-run-mig").addEventListener("click", async () => {
          if (!confirm("確定執行 sql/migrations_p8.sql？")) return;
          try { const d = await req("../api/admin/updater.php", "POST", { action: "run_migrations" }); upRes.classList.remove("hidden"); upRes.textContent = `遷移完成！共執行 ${d.executed} 段 SQL`; } catch (e) { notify(e.message, true); }
        });
        document.getElementById("btn-bump-cache").addEventListener("click", async () => {
          try { const d = await req("../api/admin/updater.php", "POST", { action: "bump_cache" }); notify(`快取版號已更新：${d.asset_cache_ver}`); window.loadUpdater(); } catch (e) { notify(e.message, true); }
        });

        // S7. Troubleshooting
        window.loadTroubleshoot = async function () {
          try {
            const d = await req("../api/admin/troubleshoot.php");
            const box = document.getElementById("ts-list"); box.innerHTML = "";
            d.checks.forEach(c => {
              const color = c.status === "ok" ? "text-emerald-300" : c.status === "warn" ? "text-amber-300" : "text-rose-300";
              const row = document.createElement("div"); row.className = "flex justify-between items-center p-3.5 rounded-2xl bg-[#0F172A]/70 border border-slate-700/60";
              row.innerHTML = `<span class="font-semibold text-[#E2E8F0]">${esc(c.name)}</span><span class="font-mono-code ${color}">${esc(c.detail)}</span>`;
              box.appendChild(row);
            });
          } catch (e) { notify(e.message, true); }
        };
        document.getElementById("btn-run-ts").addEventListener("click", window.loadTroubleshoot);
        document.getElementById("btn-ts-reset-maint").addEventListener("click", async () => {
          try { const d = await req("../api/admin/troubleshoot.php", "POST", { action: "reset_maintenance" }); notify(d.message); window.loadTroubleshoot(); } catch (e) { notify(e.message, true); }
        });

        window.loadLogs = async function () {
          try {
            const d = await req("../api/admin/logs.php");
            const tb = document.getElementById("logs-tbody"); tb.innerHTML = "";
            d.logs.forEach(l => {
              const tr = document.createElement("tr");
              tr.innerHTML = `<td class="py-2 pr-3 text-[#64748B]">${esc(l.created_at)}</td><td class="py-2 px-3 font-sans text-[#E2E8F0]"></td><td class="py-2 px-3 text-[#22D3EE]">${esc(l.action)}</td><td class="py-2 px-3 text-[#94A3B8]">${esc(l.target_type)}#${esc(l.target_id || "")}</td><td class="py-2 pl-3 text-[#64748B] max-w-xs truncate"></td>`;
              tr.querySelector("td:nth-child(2)").textContent = l.actor_name || "-";
              tr.querySelector("td:nth-child(5)").textContent = l.detail_json || "";
              tb.appendChild(tr);
            });
          } catch (e) { notify(e.message, true); }
        };
      }

      loadOverview();
      loadAnalytics();
    })();
  </script>
  <?php endif; ?>
</body>
</html>
