<?php
require_once __DIR__ . '/config/config.php';

$user = require_login('login.php');
$orders = list_orders_for_user((int) $user['id']);

$pageTitle = 'คำสั่งซื้อของฉัน | PARTWAY';
?>
<!DOCTYPE html>
<html lang="th">
<?php include __DIR__ . '/includes/head.php'; ?>
<body class="bg-white text-ink antialiased">

  <?php include __DIR__ . '/includes/topbar.php'; ?>
  <?php include __DIR__ . '/includes/header.php'; ?>
  <?php include __DIR__ . '/includes/mobile-nav.php'; ?>

  <main class="max-w-4xl mx-auto px-4 md:px-6 py-8 md:py-12">
    <div class="flex items-center justify-between mb-6">
      <h1 class="font-display font-bold text-xl md:text-2xl text-ink">คำสั่งซื้อของฉัน</h1>
      <p class="text-[13px] text-inksoft">แต้มสะสม: <span class="font-bold text-ink"><?= number_format((int) $user['points']) ?></span></p>
    </div>

    <?php if (empty($orders)): ?>
      <div class="text-center py-20">
        <p class="text-inksoft">คุณยังไม่มีคำสั่งซื้อ</p>
        <a href="index.php" class="inline-flex h-11 px-6 items-center mt-6 rounded-xl bg-primary hover:bg-primary-dark text-white font-semibold text-sm transition shadow-pop">เลือกซื้อสินค้า</a>
      </div>
    <?php else: ?>
      <div class="space-y-3">
        <?php foreach ($orders as $o): ?>
          <a href="order.php?id=<?= (int) $o['id'] ?>" class="flex items-center justify-between gap-3 border border-line rounded-2xl p-4 hover:shadow-card transition">
            <div>
              <p class="font-semibold text-ink text-sm">#<?= esc($o['order_no']) ?></p>
              <p class="text-[12px] text-inksoft mt-0.5"><?= esc($o['created_at']) ?> UTC · <?= $o['shipping_method'] === 'express' ? 'ด่วนพิเศษ' : 'มาตรฐาน' ?></p>
            </div>
            <div class="text-right shrink-0">
              <p class="font-display font-bold text-primary"><?= format_price($o['total']) ?></p>
              <span class="inline-block mt-1 text-[11px] font-semibold px-2 py-0.5 rounded-full <?= order_status_badge_class($o['status']) ?>"><?= esc(order_status_label($o['status'])) ?></span>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </main>

  <?php include __DIR__ . '/includes/footer.php'; ?>
  <script src="assets/js/main.js"></script>
</body>
</html>
