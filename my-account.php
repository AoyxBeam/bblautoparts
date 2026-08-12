<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/helpers.php';

$user = require_login('login.php'); // ไม่ได้ล็อกอินจะถูกเด้งไปหน้า login.php ทันที

$pageTitle = 'บัญชีของฉัน | PARTWAY';
?>
<!DOCTYPE html>
<html lang="th">
<?php include __DIR__ . '/includes/head.php'; ?>
<body class="bg-white text-ink antialiased">

  <?php include __DIR__ . '/includes/topbar.php'; ?>
  <?php include __DIR__ . '/includes/header.php'; ?>
  <?php include __DIR__ . '/includes/mobile-nav.php'; ?>

  <main class="max-w-3xl mx-auto px-4 md:px-6 py-12 md:py-16">
    <div class="rounded-2xl border border-line bg-cream/50 p-6 md:p-8 shadow-card">
      <div class="flex items-center gap-4">
        <div class="w-14 h-14 rounded-2xl bg-primary/10 text-primary flex items-center justify-center font-display font-bold text-xl shrink-0">
          <?= esc(mb_substr($user['first_name'], 0, 1)) ?>
        </div>
        <div>
          <h1 class="font-display font-bold text-xl md:text-2xl text-ink"><?= esc($user['first_name'] . ' ' . $user['last_name']) ?></h1>
          <p class="text-inksoft text-sm mt-0.5"><?= esc($user['email']) ?></p>
        </div>
      </div>

      <div class="grid sm:grid-cols-3 gap-4 mt-8">
        <div class="rounded-xl border border-line bg-white p-4">
          <p class="text-[12px] text-inksoft">สมัครสมาชิกเมื่อ</p>
          <p class="font-semibold text-ink mt-1"><?= esc($user['created_at']) ?> UTC</p>
        </div>
        <div class="rounded-xl border border-line bg-white p-4">
          <p class="text-[12px] text-inksoft">แต้มสะสม</p>
          <p class="font-semibold text-primary mt-1"><?= number_format((int) $user['points']) ?> แต้ม</p>
        </div>
        <div class="rounded-xl border border-line bg-white p-4">
          <p class="text-[12px] text-inksoft">ประเภทผู้ใช้</p>
          <p class="font-semibold text-ink mt-1"><?= $user['role'] === 'admin' ? 'ผู้ดูแลระบบ' : 'สมาชิกทั่วไป' ?></p>
        </div>
      </div>

      <div class="flex flex-wrap gap-3 mt-8">
        <a href="my-orders.php" class="inline-flex items-center gap-2 h-11 px-5 rounded-xl bg-primary hover:bg-primary-dark text-white font-semibold text-sm transition shadow-pop">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
          คำสั่งซื้อของฉัน
        </a>
        <a href="logout.php" class="inline-flex items-center gap-2 h-11 px-5 rounded-xl border border-line hover:bg-cream text-ink font-semibold text-sm transition">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
          ออกจากระบบ
        </a>
      </div>
    </div>
  </main>

  <?php include __DIR__ . '/includes/footer.php'; ?>
  <script src="assets/js/main.js"></script>
</body>
</html>
