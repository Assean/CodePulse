<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$user = getCurrentUserFromDb();
$isAuthorized = $user !== null
    && ($user['status'] ?? '') === 'active'
    && in_array((string)($user['role'] ?? ''), ['admin', 'super_admin'], true);
$csrf = $isAuthorized ? getCsrfToken() : '';
$role = $isAuthorized ? (string)$user['role'] : '';
?>
<!DOCTYPE html>
<html lang="zh-Hant">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>管理後台 — CodePulse</title>
  <link rel="icon" type="image/svg+xml" href="../assets/img/logo.svg" />
  <script src="https://cdn.tailwindcss.com/3.4.17"></script>
  <link rel="stylesheet" href="../assets/css/style.css" />
</head>
<body class="bg-aura flex flex-col min-h-screen">

  <header class="w-full border-b border-slate-800/80 bg-[#0F172A]/85 backdrop-blur-md sticky top-0 z-30">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
      <a href="../index.html" class="flex items-center gap-2.5">
        <img src="../assets/img/logo.svg" alt="CodePulse" class="w-9 h-9" />
        <div class="flex items-center gap-2">
          <span class="font-mono-code font-bold text-lg text-[#E2E8F0]">Code<span class="text-[#22D3EE]">Pulse</span></span>
          <span class="text-[10px] font-mono-code px-2 py-0.5 rounded bg-amber-500/20 text-amber-300 border border-amber-500/30">ADMIN</span>
        </div>
      </a>
      <nav class="flex items-center gap-2 text-xs sm:text-sm">
        <a href="../practice.html" class="px-3 py-1.5 rounded-xl bg-[#1E293B] hover:bg-[#263449] text-[#94A3B8] hover:text-[#E2E8F0]">練習器</a>
        <a href="../profile.html" class="px-3 py-1.5 rounded-xl bg-[#1E293B] hover:bg-[#263449] text-[#94A3B8] hover:text-[#E2E8F0]">我的帳號</a>
      </nav>
    </div>
  </header>

  <main class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 py-6 sm:py-8">
    <?php if (!$isAuthorized): ?>
      <div class="max-w-md mx-auto bg-[#1E293B] border border-slate-700/60 rounded-3xl p-8 text-center shadow-2xl">
        <h1 class="text-xl font-bold text-[#E2E8F0] mb-2">權限不足（需要管理員身分）</h1>
        <p class="text-sm text-[#94A3B8] mb-6">此後台僅限 <code class="font-mono-code text-[#22D3EE]">admin</code> 與 <code class="font-mono-code text-[#22D3EE]">super_admin</code> 帳號存取。</p>
        <a href="../profile.html" class="inline-block px-6 py-2.5 rounded-xl bg-[#22D3EE] text-[#0F172A] font-bold text-sm">前往登入</a>
      </div>
    <?php else: ?>
      <div id="admin-toast" class="hidden mb-4 p-3 rounded-xl text-sm border"></div>

      <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <div>
          <h1 class="text-2xl font-bold text-[#E2E8F0]">CodePulse 營運管理後台</h1>
          <p class="text-xs text-[#94A3B8] mt-0.5">
            登入身分：<span class="text-[#E2E8F0] font-semibold"><?= htmlspecialchars((string)$user['display_name'], ENT_QUOTES, 'UTF-8') ?></span>
            （<span class="font-mono-code text-[#22D3EE]"><?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?></span>）
          </p>
        </div>
      </div>

      <!-- Tabs -->
      <div class="flex flex-wrap gap-2 mb-5 border-b border-slate-700/60 pb-3" id="admin-tabs">
        <button data-tab="overview" class="pill-btn active px-3.5 py-1.5 rounded-xl text-xs sm:text-sm">營運概況</button>
        <button data-tab="users" class="pill-btn px-3.5 py-1.5 rounded-xl text-xs sm:text-sm text-[#94A3B8]">會員管理</button>
        <button data-tab="records" class="pill-btn px-3.5 py-1.5 rounded-xl text-xs sm:text-sm text-[#94A3B8]">異常成績複核</button>
        <button data-tab="announcements" class="pill-btn px-3.5 py-1.5 rounded-xl text-xs sm:text-sm text-[#94A3B8]">系統公告</button>
        <?php if ($role === 'super_admin'): ?>
          <button data-tab="settings" class="pill-btn px-3.5 py-1.5 rounded-xl text-xs sm:text-sm text-[#94A3B8]">全站設定</button>
          <button data-tab="logs" class="pill-btn px-3.5 py-1.5 rounded-xl text-xs sm:text-sm text-[#94A3B8]">稽核日誌</button>
        <?php endif; ?>
      </div>

      <!-- Overview Panel -->
      <section id="tab-overview" class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="bg-[#1E293B] border border-slate-700/60 rounded-2xl p-5">
          <span class="text-xs text-[#94A3B8]">註冊會員數</span>
          <div id="stat-users" class="font-mono-code text-3xl font-bold text-[#22D3EE] mt-1">--</div>
        </div>
        <div class="bg-[#1E293B] border border-slate-700/60 rounded-2xl p-5">
          <span class="text-xs text-[#94A3B8]">練習紀錄總筆數</span>
          <div id="stat-records" class="font-mono-code text-3xl font-bold text-[#E2E8F0] mt-1">--</div>
        </div>
        <div class="bg-[#1E293B] border border-slate-700/60 rounded-2xl p-5">
          <span class="text-xs text-[#94A3B8]">待複核異常成績</span>
          <div id="stat-flagged" class="font-mono-code text-3xl font-bold text-[#F43F5E] mt-1">--</div>
        </div>
        <div class="bg-[#1E293B] border border-slate-700/60 rounded-2xl p-5">
          <span class="text-xs text-[#94A3B8]">對戰房間總數</span>
          <div id="stat-battles" class="font-mono-code text-3xl font-bold text-[#10B981] mt-1">--</div>
        </div>
      </section>

      <!-- Users Panel -->
      <section id="tab-users" class="hidden bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
          <h2 class="text-lg font-bold text-[#E2E8F0]">會員管理</h2>
          <div class="flex gap-2">
            <input id="user-search" type="text" placeholder="搜尋暱稱或 Email" class="px-3 py-1.5 rounded-xl bg-[#0F172A] border border-slate-700 text-xs sm:text-sm text-[#E2E8F0] outline-none focus:border-[#22D3EE]" />
            <button id="btn-user-search" type="button" class="px-3 py-1.5 rounded-xl bg-[#22D3EE] text-[#0F172A] font-bold text-xs sm:text-sm">搜尋</button>
          </div>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs sm:text-sm">
            <thead>
              <tr class="text-[#94A3B8] border-b border-slate-700/70">
                <th class="py-2 pr-3">ID</th>
                <th class="py-2 px-3">暱稱 / Email</th>
                <th class="py-2 px-3">角色</th>
                <th class="py-2 px-3">狀態</th>
                <th class="py-2 pl-3 text-right">操作</th>
              </tr>
            </thead>
            <tbody id="users-tbody" class="divide-y divide-slate-800/80"></tbody>
          </table>
        </div>
      </section>

      <!-- Records Panel -->
      <section id="tab-records" class="hidden bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
          <h2 class="text-lg font-bold text-[#E2E8F0]">異常成績複核</h2>
          <label class="inline-flex items-center gap-2 text-xs text-[#94A3B8]">
            <input id="chk-flagged-only" type="checkbox" checked class="accent-[#22D3EE]" />
            僅顯示異常標記（is_flagged = 1）
          </label>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs sm:text-sm">
            <thead>
              <tr class="text-[#94A3B8] border-b border-slate-700/70">
                <th class="py-2 pr-3">玩家</th>
                <th class="py-2 px-3">軌道 / 模式</th>
                <th class="py-2 px-3 text-right">WPM</th>
                <th class="py-2 px-3 text-right">正確率</th>
                <th class="py-2 px-3">狀態</th>
                <th class="py-2 pl-3 text-right">操作</th>
              </tr>
            </thead>
            <tbody id="records-tbody" class="divide-y divide-slate-800/80 font-mono-code"></tbody>
          </table>
        </div>
      </section>

      <!-- Announcements Panel -->
      <section id="tab-announcements" class="hidden flex flex-col gap-5">
        <form id="form-ann" class="bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6 flex flex-col gap-3">
          <h2 class="text-lg font-bold text-[#E2E8F0]">新增全站公告</h2>
          <input name="title" required maxlength="120" placeholder="公告標題" class="px-3.5 py-2 rounded-xl bg-[#0F172A] border border-slate-700 text-sm text-[#E2E8F0] outline-none focus:border-[#22D3EE]" />
          <textarea name="content" required rows="3" placeholder="公告內容（將顯示於首頁公告區）" class="px-3.5 py-2 rounded-xl bg-[#0F172A] border border-slate-700 text-sm text-[#E2E8F0] outline-none focus:border-[#22D3EE]"></textarea>
          <div class="flex justify-end">
            <button type="submit" class="px-5 py-2 rounded-xl bg-[#22D3EE] text-[#0F172A] font-bold text-sm">發布公告</button>
          </div>
        </form>
        <div id="ann-list" class="flex flex-col gap-3"></div>
      </section>

      <?php if ($role === 'super_admin'): ?>
      <!-- Settings Panel -->
      <section id="tab-settings" class="hidden bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6">
        <h2 class="text-lg font-bold text-[#E2E8F0] mb-4">全域網站設定（super_admin）</h2>
        <form id="form-settings" class="flex flex-col gap-4 max-w-xl text-sm">
          <label class="flex flex-col gap-1">
            <span class="text-xs text-[#94A3B8]">網站標題</span>
            <input name="site_title" id="set-title" class="px-3.5 py-2 rounded-xl bg-[#0F172A] border border-slate-700 text-[#E2E8F0]" />
          </label>
          <label class="flex items-center gap-2">
            <input type="checkbox" id="set-maint" class="accent-[#F59E0B]" />
            <span>啟用維護模式</span>
          </label>
          <label class="flex flex-col gap-1">
            <span class="text-xs text-[#94A3B8]">啟用軌道（JSON 陣列）</span>
            <input name="enabled_tracks" id="set-tracks" class="px-3.5 py-2 rounded-xl bg-[#0F172A] border border-slate-700 font-mono-code text-[#E2E8F0]" />
          </label>
          <button type="submit" class="self-start px-5 py-2.5 rounded-xl bg-[#22D3EE] text-[#0F172A] font-bold">儲存設定</button>
        </form>
      </section>

      <!-- Logs Panel -->
      <section id="tab-logs" class="hidden bg-[#1E293B] border border-slate-700/60 rounded-3xl p-5 sm:p-6">
        <h2 class="text-lg font-bold text-[#E2E8F0] mb-4">稽核日誌（admin_logs）</h2>
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs font-mono-code">
            <thead>
              <tr class="text-[#94A3B8] border-b border-slate-700/70 font-sans">
                <th class="py-2 pr-3">時間</th>
                <th class="py-2 px-3">操作者</th>
                <th class="py-2 px-3">動作</th>
                <th class="py-2 px-3">目標</th>
                <th class="py-2 pl-3">明細</th>
              </tr>
            </thead>
            <tbody id="logs-tbody" class="divide-y divide-slate-800/80"></tbody>
          </table>
        </div>
      </section>
      <?php endif; ?>
    <?php endif; ?>
  </main>

  <footer class="w-full max-w-6xl mx-auto px-4 sm:px-6 py-5 flex flex-wrap items-center justify-between gap-2 text-xs text-[#64748B] border-t border-slate-800/60">
    <span class="font-mono-code">CodePulse • Type the syntax. Feel the flow.</span>
    <span>網站設計：<a href="https://seanweb.gt.tc" target="_blank" rel="noopener noreferrer" class="text-[#22D3EE] hover:underline font-medium">seanweb.gt.tc</a></span>
  </footer>

  <?php if ($isAuthorized): ?>
  <script>
    (() => {
      "use strict";
      const CSRF = <?= json_encode($csrf) ?>;
      const ACTOR_ROLE = <?= json_encode($role) ?>;
      const toast = document.getElementById("admin-toast");

      function esc(str) {
        return String(str ?? "").replace(/[&<>"']/g, s => ({
          "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;"
        }[s]));
      }

      function notify(msg, isErr = false) {
        toast.textContent = msg;
        toast.className = `mb-4 p-3 rounded-xl text-sm border ${isErr ? "bg-rose-500/15 border-rose-500/40 text-rose-300" : "bg-emerald-500/15 border-emerald-500/40 text-emerald-300"}`;
        toast.classList.remove("hidden");
        setTimeout(() => toast.classList.add("hidden"), 3000);
      }

      async function req(url, method = "GET", body = null) {
        const opts = { method, headers: { "X-CSRF-Token": CSRF } };
        if (body !== null) {
          opts.headers["Content-Type"] = "application/json";
          opts.body = JSON.stringify(body);
        }
        const res = await fetch(url, opts);
        const data = await res.json();
        if (!res.ok || !data.ok) throw new Error(data.error || "操作失敗");
        return data;
      }

      // Tabs
      document.querySelectorAll("#admin-tabs button[data-tab]").forEach(btn => {
        btn.addEventListener("click", () => {
          const tab = btn.dataset.tab;
          document.querySelectorAll("#admin-tabs button").forEach(b => {
            b.classList.toggle("active", b === btn);
            b.classList.toggle("text-[#94A3B8]", b !== btn);
          });
          ["overview", "users", "records", "announcements", "settings", "logs"].forEach(k => {
            const p = document.getElementById(`tab-${k}`);
            if (p) p.classList.toggle("hidden", k !== tab);
          });
          if (tab === "overview" || tab === "settings") loadOverview();
          if (tab === "users") loadUsers();
          if (tab === "records") loadRecords();
          if (tab === "announcements") loadAnnouncements();
          if (tab === "logs") loadLogs();
        });
      });

      async function loadOverview() {
        try {
          const d = await req("../api/admin/settings.php");
          document.getElementById("stat-users").textContent = d.stats.total_users;
          document.getElementById("stat-records").textContent = d.stats.total_records;
          document.getElementById("stat-flagged").textContent = d.stats.flagged_records;
          document.getElementById("stat-battles").textContent = d.stats.total_battles;
          const st = document.getElementById("set-title");
          if (st) {
            st.value = d.settings.site_title || "";
            document.getElementById("set-maint").checked = d.settings.maintenance_mode === "1";
            document.getElementById("set-tracks").value = d.settings.enabled_tracks || "[]";
          }
        } catch (e) { notify(e.message, true); }
      }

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
            const ops = tr.querySelector("td:last-child");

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
            ops.appendChild(btnSt);

            if (ACTOR_ROLE === "super_admin" && u.role !== "super_admin") {
              const targetRole = u.role === "admin" ? "user" : "admin";
              const btnRole = document.createElement("button");
              btnRole.type = "button";
              btnRole.textContent = u.role === "admin" ? "降為 user" : "升為 admin";
              btnRole.className = "px-2.5 py-1 rounded-lg text-xs bg-cyan-500/20 hover:bg-cyan-500/30 text-[#22D3EE]";
              btnRole.addEventListener("click", async () => {
                try {
                  await req("../api/admin/users.php", "PATCH", { user_id: Number(u.id), role: targetRole });
                  notify("已更新角色權限");
                  loadUsers();
                } catch (e) { notify(e.message, true); }
              });
              ops.appendChild(btnRole);
            }
            tb.appendChild(tr);
          });
        } catch (e) { notify(e.message, true); }
      }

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
                notify("已刪除成績");
                loadRecords();
              } catch (e) { notify(e.message, true); }
            });
            ops.append(bToggle, bDel);
            tb.appendChild(tr);
          });
        } catch (e) { notify(e.message, true); }
      }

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
              try {
                await req("../api/admin/announcements.php", "DELETE", { id: Number(a.id) });
                notify("已刪除公告");
                loadAnnouncements();
              } catch (e) { notify(e.message, true); }
            });
            list.appendChild(card);
          });
        } catch (e) { notify(e.message, true); }
      }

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

      document.getElementById("btn-user-search").addEventListener("click", loadUsers);
      document.getElementById("chk-flagged-only").addEventListener("change", loadRecords);
      document.getElementById("form-ann").addEventListener("submit", async e => {
        e.preventDefault();
        const fd = new FormData(e.target);
        try {
          await req("../api/admin/announcements.php", "POST", {
            title: fd.get("title"),
            content: fd.get("content"),
            is_active: 1
          });
          e.target.reset();
          notify("公告已發布");
          loadAnnouncements();
        } catch (err) { notify(err.message, true); }
      });

      const fs = document.getElementById("form-settings");
      if (fs) {
        fs.addEventListener("submit", async e => {
          e.preventDefault();
          try {
            await req("../api/admin/settings.php", "PATCH", {
              site_title: document.getElementById("set-title").value.trim(),
              maintenance_mode: document.getElementById("set-maint").checked ? "1" : "0",
              enabled_tracks: document.getElementById("set-tracks").value.trim()
            });
            notify("全站設定已儲存");
          } catch (err) { notify(err.message, true); }
        });
      }

      loadOverview();
    })();
  </script>
  <?php endif; ?>
</body>
</html>
