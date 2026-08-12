<?php
require_once __DIR__ . '/config/config.php';

if (current_user() !== null) {
    header('Location: my-account.php');
    exit;
}

$error = null;
$email = '';
$redirectAfter = 'my-account.php';
if (isset($_GET['redirect']) && is_string($_GET['redirect']) && str_starts_with($_GET['redirect'], '/') === false && !str_contains($_GET['redirect'], '://')) {
    $redirectAfter = $_GET['redirect']; // จำกัดให้ redirect ได้เฉพาะ path ภายในเว็บนี้เท่านั้น ป้องกัน open redirect
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $error = 'เซสชันหมดอายุ กรุณาลองใหม่อีกครั้ง';
    } else {
        $email    = (string) ($_POST['email'] ?? '');
        $password = (string) ($_POST['password'] ?? '');

        $result = attempt_login($email, $password);
        if ($result['ok']) {
            login_session_start($result['user']);
            header('Location: ' . $redirectAfter);
            exit;
        }
        $error = $result['error'];
    }
}

$pageTitle = 'เข้าสู่ระบบ | PARTWAY';
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= esc($pageTitle) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Kanit:wght@500;600;700;800&family=Noto+Sans+Thai:wght@400;500;600;700&family=Roboto+Mono:wght@500;600&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script src="assets/js/tailwind-config.js"></script>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-cream text-ink antialiased">

<div class="min-h-screen grid lg:grid-cols-2">

  <div class="flex items-center justify-center p-6 md:p-10">
    <div class="w-full max-w-sm">
      <a href="index.php" class="flex items-center gap-2.5 mb-10">
        <div class="w-10 h-10 rounded-xl bg-primary flex items-center justify-center shadow-pop">
          <svg class="w-6 h-6 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/></svg>
        </div>
        <p class="font-display font-extrabold text-xl text-ink">PART<span class="text-primary">WAY</span></p>
      </a>

      <h1 class="font-display font-bold text-2xl md:text-[28px] text-ink">เข้าสู่ระบบ</h1>
      <p class="text-inksoft text-sm mt-2">ยินดีต้อนรับกลับมา เข้าสู่ระบบเพื่อสั่งซื้อและติดตามคำสั่งซื้อของคุณ</p>

      <?php if ($error): ?>
        <p class="mt-5 text-sm text-red-600 bg-red-50 border border-red-100 rounded-xl px-4 py-3"><?= esc($error) ?></p>
      <?php endif; ?>

      <?php if (isset($_GET['registered'])): ?>
        <p class="mt-5 text-sm text-ok bg-ok/10 border border-ok/20 rounded-xl px-4 py-3">สมัครสมาชิกสำเร็จ กรุณาเข้าสู่ระบบ</p>
      <?php endif; ?>

      <form method="post" action="login.php<?= $redirectAfter !== 'my-account.php' ? '?redirect=' . urlencode($redirectAfter) : '' ?>" class="mt-8 space-y-4" novalidate>
        <?= csrf_field() ?>
        <div>
          <label class="block text-[13px] font-semibold text-ink mb-1.5">อีเมล</label>
          <input type="email" name="email" required autocomplete="email" value="<?= esc($email) ?>"
            class="w-full h-12 rounded-xl border border-line px-4 text-sm focus:outline-none focus:ring-2 focus:ring-primary/40 focus:border-primary bg-white transition">
        </div>
        <div>
          <label class="block text-[13px] font-semibold text-ink mb-1.5">รหัสผ่าน</label>
          <div class="relative">
            <input id="pw" type="password" name="password" required autocomplete="current-password"
              class="w-full h-12 rounded-xl border border-line px-4 pr-11 text-sm focus:outline-none focus:ring-2 focus:ring-primary/40 focus:border-primary bg-white transition">
            <button type="button" onclick="const i=document.getElementById('pw'); i.type = i.type==='password'?'text':'password';"
              class="absolute right-3.5 top-1/2 -translate-y-1/2 text-inksoft hover:text-ink">
              <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
        </div>
        <button type="submit" class="w-full h-12 rounded-xl bg-primary hover:bg-primary-dark text-white font-semibold text-sm transition shadow-pop">
          เข้าสู่ระบบ
        </button>
      </form>

      <p class="text-center text-[13px] text-inksoft mt-8">
        ยังไม่มีบัญชี? <a href="register.php" class="text-primary hover:text-primary-dark font-semibold">สมัครสมาชิก</a>
      </p>
    </div>
  </div>

  <div class="hidden lg:flex relative bg-steel overflow-hidden items-center justify-center p-14">
    <div class="absolute inset-0 diag-grid opacity-70"></div>
    <div class="absolute -right-24 -top-24 w-[420px] h-[420px] rounded-full bg-primary/25 blur-3xl"></div>
    <div class="absolute -left-16 bottom-0 w-64 h-64 rounded-full bg-primary/10 blur-3xl"></div>

    <div class="relative max-w-md text-white">
      <span class="inline-flex items-center gap-2 text-[12px] font-semibold tracking-wide bg-white/10 border border-white/15 rounded-full px-3.5 py-1.5">
        <svg class="w-3.5 h-3.5 text-primary-light" fill="currentColor" viewBox="0 0 20 20"><path d="M10 1l2.39 6.09L19 8.27l-4.9 4.35L15.9 19 10 15.5 4.1 19l1.8-6.38L1 8.27l6.61-1.18L10 1z"/></svg>
        สมาชิก PARTWAY
      </span>
      <h2 class="font-display font-bold text-3xl leading-tight mt-5">อะไหล่แท้ทุกยี่ห้อ<br>พร้อมสิทธิพิเศษสำหรับสมาชิก</h2>
      <p class="text-white/60 mt-3 text-[14.5px] leading-relaxed">เข้าสู่ระบบเพื่อดูประวัติการสั่งซื้อ รายการโปรด และรับสิทธิพิเศษเฉพาะสมาชิก</p>
    </div>
  </div>
</div>

</body>
</html>
