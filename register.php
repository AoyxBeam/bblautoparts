<?php
require_once __DIR__ . '/config/config.php';

// ถ้าล็อกอินอยู่แล้วไม่ต้องมาหน้าสมัครสมาชิกอีก
if (current_user() !== null) {
    header('Location: my-account.php');
    exit;
}

$errors = [];
$old    = ['email' => '', 'first_name' => '', 'last_name' => ''];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors['form'] = 'เซสชันหมดอายุ กรุณาลองส่งฟอร์มใหม่อีกครั้ง';
    } elseif (!empty($_POST['website'])) {
        // honeypot: ฟิลด์นี้ซ่อนจากคนจริงด้วย CSS ถ้ามีค่าแปลว่าเป็นบอท ให้เงียบไว้เฉย ๆ
        $success = true;
    } else {
        $email           = (string) ($_POST['email'] ?? '');
        $password        = (string) ($_POST['password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
        $firstName       = (string) ($_POST['first_name'] ?? '');
        $lastName        = (string) ($_POST['last_name'] ?? '');
        $privacyAccepted = isset($_POST['privacy_accepted']);

        $old = ['email' => $email, 'first_name' => $firstName, 'last_name' => $lastName];

        $result = register_user($email, $password, $confirmPassword, $firstName, $lastName, $privacyAccepted);
        if ($result['ok']) {
            $success = true;
        } else {
            $errors = $result['errors'];
        }
    }
}

$pageTitle = 'สมัครสมาชิก | PARTWAY';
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

  <!-- ฟอร์มสมัครสมาชิก -->
  <div class="flex items-center justify-center p-6 md:p-10">
    <div class="w-full max-w-sm py-8">
      <a href="index.php" class="flex items-center gap-2.5 mb-8">
        <div class="w-10 h-10 rounded-xl bg-primary flex items-center justify-center shadow-pop">
          <svg class="w-6 h-6 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94l-3.76 3.76z"/></svg>
        </div>
        <p class="font-display font-extrabold text-xl text-ink">PART<span class="text-primary">WAY</span></p>
      </a>

      <?php if ($success): ?>
        <div class="rounded-2xl border border-ok/20 bg-ok/10 p-5">
          <div class="w-10 h-10 rounded-full bg-ok/15 flex items-center justify-center mb-3">
            <svg class="w-5 h-5 text-ok" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
          </div>
          <h1 class="font-display font-bold text-lg text-ink">สมัครสมาชิกสำเร็จ</h1>
          <p class="text-inksoft text-sm mt-1.5">สร้างบัญชีเรียบร้อยแล้ว กรุณาเข้าสู่ระบบเพื่อเริ่มใช้งาน</p>
          <a href="login.php" class="mt-5 inline-flex h-11 items-center justify-center w-full rounded-xl bg-primary hover:bg-primary-dark text-white font-semibold text-sm transition shadow-pop">
            ไปหน้าเข้าสู่ระบบ
          </a>
        </div>
      <?php else: ?>

        <h1 class="font-display font-bold text-2xl md:text-[28px] text-ink">สมัครสมาชิก</h1>
        <p class="text-inksoft text-sm mt-2">สร้างบัญชีเพื่อสั่งซื้ออะไหล่ ติดตามคำสั่งซื้อ และรับสิทธิพิเศษจาก PARTWAY</p>

        <?php if (!empty($errors['form'])): ?>
          <p class="mt-5 text-sm text-red-600 bg-red-50 border border-red-100 rounded-xl px-4 py-3"><?= esc($errors['form']) ?></p>
        <?php endif; ?>

        <form method="post" action="register.php" class="mt-6 space-y-4" novalidate>
          <?= csrf_field() ?>
          <!-- honeypot: ช่องนี้ซ่อนจากคนจริง บอทเท่านั้นที่จะกรอก -->
          <div class="absolute -left-[9999px]" aria-hidden="true">
            <label>เว็บไซต์ของคุณ<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-[13px] font-semibold text-ink mb-1.5">ชื่อ</label>
              <input type="text" name="first_name" required maxlength="100" value="<?= esc($old['first_name']) ?>"
                class="w-full h-12 rounded-xl border <?= isset($errors['first_name']) ? 'border-red-300' : 'border-line' ?> px-4 text-sm focus:outline-none focus:ring-2 focus:ring-primary/40 focus:border-primary bg-white transition">
              <?php if (isset($errors['first_name'])): ?><p class="text-[12px] text-red-600 mt-1"><?= esc($errors['first_name']) ?></p><?php endif; ?>
            </div>
            <div>
              <label class="block text-[13px] font-semibold text-ink mb-1.5">นามสกุล</label>
              <input type="text" name="last_name" required maxlength="100" value="<?= esc($old['last_name']) ?>"
                class="w-full h-12 rounded-xl border <?= isset($errors['last_name']) ? 'border-red-300' : 'border-line' ?> px-4 text-sm focus:outline-none focus:ring-2 focus:ring-primary/40 focus:border-primary bg-white transition">
              <?php if (isset($errors['last_name'])): ?><p class="text-[12px] text-red-600 mt-1"><?= esc($errors['last_name']) ?></p><?php endif; ?>
            </div>
          </div>

          <div>
            <label class="block text-[13px] font-semibold text-ink mb-1.5">อีเมล</label>
            <input type="email" name="email" required maxlength="190" value="<?= esc($old['email']) ?>" autocomplete="email"
              class="w-full h-12 rounded-xl border <?= isset($errors['email']) ? 'border-red-300' : 'border-line' ?> px-4 text-sm focus:outline-none focus:ring-2 focus:ring-primary/40 focus:border-primary bg-white transition">
            <?php if (isset($errors['email'])): ?><p class="text-[12px] text-red-600 mt-1"><?= esc($errors['email']) ?></p><?php endif; ?>
          </div>

          <div>
            <label class="block text-[13px] font-semibold text-ink mb-1.5">รหัสผ่าน</label>
            <div class="relative">
              <input id="pw1" type="password" name="password" required minlength="8" autocomplete="new-password"
                class="w-full h-12 rounded-xl border <?= isset($errors['password']) ? 'border-red-300' : 'border-line' ?> px-4 pr-11 text-sm focus:outline-none focus:ring-2 focus:ring-primary/40 focus:border-primary bg-white transition">
              <button type="button" onclick="const i=document.getElementById('pw1'); i.type = i.type==='password'?'text':'password';"
                class="absolute right-3.5 top-1/2 -translate-y-1/2 text-inksoft hover:text-ink">
                <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/><circle cx="12" cy="12" r="3"/></svg>
              </button>
            </div>
            <p class="text-[12px] <?= isset($errors['password']) ? 'text-red-600' : 'text-inksoft' ?> mt-1"><?= esc($errors['password'] ?? password_rules_text()) ?></p>
          </div>

          <div>
            <label class="block text-[13px] font-semibold text-ink mb-1.5">ยืนยันรหัสผ่าน</label>
            <div class="relative">
              <input id="pw2" type="password" name="confirm_password" required minlength="8" autocomplete="new-password"
                class="w-full h-12 rounded-xl border <?= isset($errors['confirm_password']) ? 'border-red-300' : 'border-line' ?> px-4 pr-11 text-sm focus:outline-none focus:ring-2 focus:ring-primary/40 focus:border-primary bg-white transition">
              <button type="button" onclick="const i=document.getElementById('pw2'); i.type = i.type==='password'?'text':'password';"
                class="absolute right-3.5 top-1/2 -translate-y-1/2 text-inksoft hover:text-ink">
                <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/><circle cx="12" cy="12" r="3"/></svg>
              </button>
            </div>
            <?php if (isset($errors['confirm_password'])): ?><p class="text-[12px] text-red-600 mt-1"><?= esc($errors['confirm_password']) ?></p><?php endif; ?>
          </div>

          <div>
            <label class="flex items-start gap-2.5 text-[13px] text-inksoft">
              <input type="checkbox" name="privacy_accepted" required
                class="w-4 h-4 mt-0.5 rounded border-line text-primary focus:ring-primary/40 shrink-0">
              <span>
                ฉันได้อ่านและยอมรับ
                <a href="https://www.superpart.co.th/privacy/" target="_blank" rel="noopener noreferrer" class="text-primary hover:text-primary-dark font-medium underline underline-offset-2">นโยบายข้อมูลส่วนบุคคล</a>
                ของ PARTWAY
              </span>
            </label>
            <?php if (isset($errors['privacy'])): ?><p class="text-[12px] text-red-600 mt-1"><?= esc($errors['privacy']) ?></p><?php endif; ?>
          </div>

          <button type="submit" class="w-full h-12 rounded-xl bg-primary hover:bg-primary-dark text-white font-semibold text-sm transition shadow-pop">
            สมัครสมาชิก
          </button>
        </form>

        <p class="text-center text-[13px] text-inksoft mt-6">
          มีบัญชีอยู่แล้ว? <a href="login.php" class="text-primary hover:text-primary-dark font-semibold">เข้าสู่ระบบ</a>
        </p>
      <?php endif; ?>
    </div>
  </div>

  <!-- แผงตกแต่งฝั่งขวา -->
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
      <p class="text-white/60 mt-3 text-[14.5px] leading-relaxed">สมัครสมาชิกเพื่อติดตามคำสั่งซื้อ บันทึกรุ่นรถของคุณ และรับโปรโมชั่นก่อนใคร</p>
    </div>
  </div>
</div>

</body>
</html>
