<?php
declare(strict_types=1);

/**
 * CodePulse — 一次性安裝精靈（專為 InfinityFree / XAMPP 設計）
 * 完成安裝後請務必刪除此檔案，避免被重複存取。
 */

$configFile = __DIR__ . '/includes/config.php';
$schemaFile = __DIR__ . '/sql/schema.sql';
$alreadyInstalled = is_file($configFile);

$errorMsg = '';
$successMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$alreadyInstalled) {
    $appUrl = rtrim(trim((string)($_POST['app_url'] ?? '')), '/');
    $dbHost = trim((string)($_POST['db_host'] ?? '127.0.0.1'));
    $dbName = trim((string)($_POST['db_name'] ?? ''));
    $dbUser = trim((string)($_POST['db_user'] ?? ''));
    $dbPass = (string)($_POST['db_pass'] ?? '');
    $googleClientId = trim((string)($_POST['google_client_id'] ?? ''));

    $adminName = mb_substr(trim((string)($_POST['admin_name'] ?? 'Admin')), 0, 50, 'UTF-8');
    $adminEmail = strtolower(trim((string)($_POST['admin_email'] ?? '')));
    $adminPass = (string)($_POST['admin_pass'] ?? '');

    if ($dbHost === '' || $dbName === '' || $dbUser === '') {
        $errorMsg = '請填寫完整的 MySQL 連線資訊（Host、Database Name、Username）。';
    } elseif (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
        $errorMsg = '請輸入有效的首位管理員（super_admin）Email。';
    } elseif (strlen($adminPass) < 8) {
        $errorMsg = '管理員密碼至少需要 8 個字元。';
    } elseif (!is_file($schemaFile)) {
        $errorMsg = '找不到 sql/schema.sql，請確認檔案已完整上傳。';
    } else {
        try {
            $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $dbHost, $dbName);
            $pdo = new PDO($dsn, $dbUser, $dbPass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);

            // 執行 schema.sql
            $sqlRaw = (string)file_get_contents($schemaFile);
            $sqlClean = preg_replace('/^\s*--.*$/m', '', $sqlRaw);
            $statements = array_filter(array_map('trim', explode(';', (string)$sqlClean)));
            foreach ($statements as $stmtSql) {
                if ($stmtSql !== '') {
                    $pdo->exec($stmtSql);
                }
            }

            // 建立或升級首位 super_admin 帳號
            $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $check->execute([$adminEmail]);
            $existing = $check->fetch();
            $hash = password_hash($adminPass, PASSWORD_DEFAULT);

            if ($existing) {
                $upd = $pdo->prepare(
                    'UPDATE users SET display_name = ?, password_hash = ?, auth_provider = "both", role = "super_admin", status = "active" WHERE id = ?'
                );
                $upd->execute([$adminName, $hash, (int)$existing['id']]);
            } else {
                $ins = $pdo->prepare(
                    'INSERT INTO users (email, password_hash, display_name, auth_provider, role, status, xp, level)
                     VALUES (?, ?, ?, "local", "super_admin", "active", 0, 1)'
                );
                $ins->execute([$adminEmail, $hash, $adminName]);
            }

            // 寫入 includes/config.php
            $cfgExport = [
                'app_env' => 'production',
                'app_url' => $appUrl !== '' ? $appUrl : 'https://codepulse.gt.tc',
                'db' => [
                    'host' => $dbHost,
                    'name' => $dbName,
                    'user' => $dbUser,
                    'pass' => $dbPass,
                    'charset' => 'utf8mb4',
                ],
                'google_client_id' => $googleClientId,
                'ably_api_key' => '',
                'session_name' => 'codepulse_sess',
            ];
            $configPhp = "<?php\ndeclare(strict_types=1);\n\nreturn " . var_export($cfgExport, true) . ";\n";
            if (!is_dir(dirname($configFile))) {
                mkdir(dirname($configFile), 0755, true);
            }
            if (file_put_contents($configFile, $configPhp) === false) {
                throw new RuntimeException('無法寫入 includes/config.php，請確認目錄寫入權限。');
            }

            $alreadyInstalled = true;
            $successMsg = '安裝完成！資料表已建立、首位 super_admin 已就緒，且 includes/config.php 已寫入。為了安全起見，請立即刪除主機上的 install.php！';
        } catch (Throwable $e) {
            $errorMsg = '安裝失敗：' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-Hant">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>CodePulse 安裝精靈</title>
  <script src="https://cdn.tailwindcss.com/3.4.17"></script>
  <style>
    body { background: #0F172A; color: #E2E8F0; font-family: "Inter", "Noto Sans TC", system-ui, sans-serif; }
  </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">
  <div class="w-full max-w-xl bg-[#1E293B] border border-slate-700/70 rounded-3xl p-6 sm:p-8 shadow-2xl">
    <div class="flex items-center gap-3 mb-6">
      <img src="./assets/img/logo.svg" alt="CodePulse" class="w-10 h-10" />
      <div>
        <h1 class="text-xl font-bold text-[#E2E8F0]">CodePulse 安裝精靈</h1>
        <p class="text-xs text-[#94A3B8]">自動建置 MySQL 資料表、產生設定檔與指定首位 super_admin</p>
      </div>
    </div>

    <?php if ($successMsg !== ''): ?>
      <div class="p-4 rounded-2xl bg-emerald-500/15 border border-emerald-500/40 text-emerald-300 text-sm mb-5">
        <?= htmlspecialchars($successMsg, ENT_QUOTES, 'UTF-8') ?>
      </div>
      <div class="flex flex-wrap gap-3">
        <a href="./index.html" class="px-5 py-2.5 rounded-xl bg-[#22D3EE] text-[#0F172A] font-bold text-sm">前往練習主頁</a>
        <a href="./profile.html" class="px-5 py-2.5 rounded-xl bg-slate-700 text-[#E2E8F0] text-sm">前往登入頁</a>
      </div>
    <?php elseif ($alreadyInstalled): ?>
      <div class="p-4 rounded-2xl bg-amber-500/15 border border-amber-500/40 text-amber-200 text-sm mb-5">
        系統偵測到 <code class="font-mono">includes/config.php</code> 已存在，安裝精靈已自動鎖定。如需重新安裝，請先手動移除該設定檔；若已完成部署，請務必刪除 <code class="font-mono">install.php</code>。
      </div>
      <a href="./index.html" class="inline-block px-5 py-2.5 rounded-xl bg-[#22D3EE] text-[#0F172A] font-bold text-sm">回到 CodePulse</a>
    <?php else: ?>
      <?php if ($errorMsg !== ''): ?>
        <div class="p-4 rounded-2xl bg-rose-500/15 border border-rose-500/40 text-rose-300 text-sm mb-5">
          <?= htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8') ?>
        </div>
      <?php endif; ?>

      <form method="post" class="flex flex-col gap-4 text-sm">
        <h2 class="text-xs font-bold uppercase tracking-wider text-[#22D3EE]">1. MySQL 資料庫連線</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <label class="flex flex-col gap-1">
            <span class="text-xs text-[#94A3B8]">MySQL Host</span>
            <input name="db_host" required value="127.0.0.1" placeholder="sqlXXX.infinityfree.com" class="px-3 py-2 rounded-xl bg-[#0F172A] border border-slate-700 text-[#E2E8F0] focus:border-[#22D3EE] outline-none" />
          </label>
          <label class="flex flex-col gap-1">
            <span class="text-xs text-[#94A3B8]">Database Name</span>
            <input name="db_name" required placeholder="if0_xxxxxxx_codepulse" class="px-3 py-2 rounded-xl bg-[#0F172A] border border-slate-700 text-[#E2E8F0] focus:border-[#22D3EE] outline-none" />
          </label>
          <label class="flex flex-col gap-1">
            <span class="text-xs text-[#94A3B8]">Database Username</span>
            <input name="db_user" required placeholder="if0_xxxxxxx" class="px-3 py-2 rounded-xl bg-[#0F172A] border border-slate-700 text-[#E2E8F0] focus:border-[#22D3EE] outline-none" />
          </label>
          <label class="flex flex-col gap-1">
            <span class="text-xs text-[#94A3B8]">Database Password</span>
            <input name="db_pass" type="password" class="px-3 py-2 rounded-xl bg-[#0F172A] border border-slate-700 text-[#E2E8F0] focus:border-[#22D3EE] outline-none" />
          </label>
        </div>

        <h2 class="text-xs font-bold uppercase tracking-wider text-[#22D3EE] mt-2">2. 網站與 Google OAuth（選填）</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <label class="flex flex-col gap-1">
            <span class="text-xs text-[#94A3B8]">正式網址</span>
            <input name="app_url" value="https://codepulse.gt.tc" class="px-3 py-2 rounded-xl bg-[#0F172A] border border-slate-700 text-[#E2E8F0] focus:border-[#22D3EE] outline-none" />
          </label>
          <label class="flex flex-col gap-1">
            <span class="text-xs text-[#94A3B8]">Google OAuth Client ID（可留空）</span>
            <input name="google_client_id" placeholder="xxxxx.apps.googleusercontent.com" class="px-3 py-2 rounded-xl bg-[#0F172A] border border-slate-700 text-[#E2E8F0] focus:border-[#22D3EE] outline-none" />
          </label>
        </div>

        <h2 class="text-xs font-bold uppercase tracking-wider text-[#22D3EE] mt-2">3. 首位網站管理者（super_admin）</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <label class="flex flex-col gap-1">
            <span class="text-xs text-[#94A3B8]">顯示暱稱</span>
            <input name="admin_name" required value="Sean" class="px-3 py-2 rounded-xl bg-[#0F172A] border border-slate-700 text-[#E2E8F0] focus:border-[#22D3EE] outline-none" />
          </label>
          <label class="flex flex-col gap-1">
            <span class="text-xs text-[#94A3B8]">管理者 Email</span>
            <input name="admin_email" type="email" required placeholder="admin@example.com" class="px-3 py-2 rounded-xl bg-[#0F172A] border border-slate-700 text-[#E2E8F0] focus:border-[#22D3EE] outline-none" />
          </label>
          <label class="flex flex-col gap-1 sm:col-span-2">
            <span class="text-xs text-[#94A3B8]">管理者密碼（至少 8 碼）</span>
            <input name="admin_pass" type="password" required minlength="8" class="px-3 py-2 rounded-xl bg-[#0F172A] border border-slate-700 text-[#E2E8F0] focus:border-[#22D3EE] outline-none" />
          </label>
        </div>

        <button type="submit" class="mt-3 w-full py-3 rounded-xl bg-[#22D3EE] hover:bg-cyan-300 text-[#0F172A] font-bold transition-colors">
          開始安裝並建立資料表
        </button>
      </form>
    <?php endif; ?>
  </div>
</body>
</html>
