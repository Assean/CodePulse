<?php
declare(strict_types=1);

$preview = (string)($_GET['preview'] ?? '');
$data = ['mode' => 'normal', 'message' => '', 'eta' => ''];
$path = __DIR__ . '/data/maintenance.json';
if (is_file($path)) {
    $loaded = json_decode((string)file_get_contents($path), true);
    if (is_array($loaded)) {
        $data = array_merge($data, $loaded);
    }
}

$mode = in_array($preview, ['maintenance', 'updating', 'disabled'], true)
    ? $preview
    : (string)($data['mode'] ?? 'normal');

if ($mode === 'normal' && $preview === '') {
    header('Location: ./index.html');
    exit;
}

if ($preview === '') {
    http_response_code(503);
    header('Retry-After: 60');
}

$meta = [
    'maintenance' => [
        'title' => '網站維護中',
        'badge' => 'MAINTENANCE',
        'accent' => '#F59E0B',
        'desc' => '我們正在調整系統設定與整理資料，完成後將立即恢復服務，本頁面每分鐘會自動重新整理。',
        'refresh' => true,
    ],
    'updating' => [
        'title' => '系統更新中',
        'badge' => 'UPDATING',
        'accent' => '#22D3EE',
        'desc' => '正在安全套用新版本檔案與更新內容，通常只需數分鐘，請稍候片刻。',
        'refresh' => true,
    ],
    'disabled' => [
        'title' => '網站暫停服務',
        'badge' => 'SUSPENDED',
        'accent' => '#F43F5E',
        'desc' => '本網站目前已暫停對外服務，如有需要請稍後再訪或聯絡管理員。',
        'refresh' => false,
    ],
];
$cur = $meta[$mode] ?? $meta['maintenance'];
$customMsg = trim((string)($data['message'] ?? ''));
$eta = trim((string)($data['eta'] ?? ''));
?>
<!DOCTYPE html>
<html lang="zh-Hant">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <?php if ($cur['refresh'] && $preview === ''): ?>
    <meta http-equiv="refresh" content="60" />
  <?php endif; ?>
  <title><?= htmlspecialchars($cur['title'], ENT_QUOTES, 'UTF-8') ?> — CodePulse</title>
  <link rel="icon" type="image/svg+xml" href="./assets/img/logo.svg" />
  <script src="https://cdn.tailwindcss.com/3.4.17"></script>
  <link rel="stylesheet" href="./assets/css/style.css" />
</head>
<body class="bg-aura min-h-screen flex flex-col items-center justify-center p-6 text-center">
  <?php if ($preview !== ''): ?>
    <div class="mb-4 px-3 py-1 rounded-full bg-slate-800 border border-slate-700 text-xs text-[#94A3B8]">
      預覽模式：訪客看到的「<?= htmlspecialchars($cur['title'], ENT_QUOTES, 'UTF-8') ?>」畫面
    </div>
  <?php endif; ?>

  <div class="max-w-lg w-full bg-[#1E293B] border border-slate-700/70 rounded-3xl p-8 sm:p-10 shadow-2xl">
    <div class="mx-auto w-14 h-14 rounded-2xl flex items-center justify-center mb-5" style="background: <?= $cur['accent'] ?>20; border: 1px solid <?= $cur['accent'] ?>55;">
      <?php if ($mode === 'updating'): ?>
        <div class="w-7 h-7 rounded-full border-2 border-t-transparent animate-spin" style="border-color: <?= $cur['accent'] ?>; border-top-color: transparent;"></div>
      <?php else: ?>
        <span class="font-mono-code text-xl font-bold" style="color: <?= $cur['accent'] ?>;"><?= $mode === 'disabled' ? '!' : '⚙' ?></span>
      <?php endif; ?>
    </div>

    <div class="inline-block text-[11px] font-mono-code px-2.5 py-0.5 rounded-full mb-3" style="background: <?= $cur['accent'] ?>20; color: <?= $cur['accent'] ?>;">
      <?= $cur['badge'] ?>
    </div>

    <h1 class="text-3xl font-extrabold text-[#E2E8F0] mb-3"><?= htmlspecialchars($cur['title'], ENT_QUOTES, 'UTF-8') ?></h1>
    <p class="text-sm text-[#94A3B8] leading-relaxed">
      <?= nl2br(htmlspecialchars($customMsg !== '' ? $customMsg : $cur['desc'], ENT_QUOTES, 'UTF-8')) ?>
    </p>

    <?php if ($eta !== ''): ?>
      <div class="mt-5 px-4 py-2.5 rounded-xl bg-[#0F172A]/80 border border-slate-700/60 text-xs text-[#E2E8F0] font-mono-code">
        預計恢復時間：<span style="color: <?= $cur['accent'] ?>;"><?= htmlspecialchars($eta, ENT_QUOTES, 'UTF-8') ?></span>
      </div>
    <?php endif; ?>

    <div class="mt-7 flex flex-wrap justify-center gap-3 text-xs">
      <a href="./profile.html" class="px-4 py-2 rounded-xl bg-[#0F172A] border border-slate-700 text-[#94A3B8] hover:text-[#22D3EE]">管理員登入</a>
      <a href="./admin/index.php" class="px-4 py-2 rounded-xl bg-[#0F172A] border border-slate-700 text-[#94A3B8] hover:text-[#22D3EE]">管理後台</a>
    </div>
  </div>

  <div class="mt-6 text-xs text-[#64748B]">
    網站設計：<a href="https://seanweb.gt.tc" target="_blank" rel="noopener noreferrer" class="text-[#22D3EE] hover:underline">seanweb.gt.tc</a>
  </div>
</body>
</html>
