<?php
require_once __DIR__ . '/config/config.php';

$user = current_user();
$summary = cart_summary();
$items = $summary['items'];

$flash = $_SESSION['cart_flash'] ?? null;
unset($_SESSION['cart_flash']);

$pageTitle = 'ตะกร้าสินค้า | PARTWAY';
?>
<!DOCTYPE html>
<html lang="th">
<?php include __DIR__ . '/includes/head.php'; ?>
<body class="bg-white text-ink antialiased">

  <?php include __DIR__ . '/includes/topbar.php'; ?>
  <?php include __DIR__ . '/includes/header.php'; ?>
  <?php include __DIR__ . '/includes/mobile-nav.php'; ?>

  <main class="max-w-6xl mx-auto px-4 md:px-6 py-8 md:py-12">
    <h1 class="font-display font-bold text-xl md:text-2xl text-ink">ตะกร้าสินค้า</h1>

    <?php if (!empty($flash['error'])): ?>
      <p class="mt-4 text-sm text-red-600 bg-red-50 border border-red-100 rounded-xl px-4 py-3"><?= esc($flash['error']) ?></p>
    <?php elseif (!empty($flash['message'])): ?>
      <p class="mt-4 text-sm text-ok bg-ok/10 border border-ok/20 rounded-xl px-4 py-3"><?= esc($flash['message']) ?></p>
    <?php endif; ?>

    <?php if (empty($items)): ?>
      <div class="text-center py-20">
        <div class="w-16 h-16 rounded-full bg-cream flex items-center justify-center mx-auto text-inksoft">
          <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path stroke-linecap="round" stroke-linejoin="round" d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 002-1.61L23 6H6"/></svg>
        </div>
        <h2 class="font-display font-bold text-lg text-ink mt-5">ตะกร้าของคุณว่างเปล่า</h2>
        <p class="text-inksoft text-sm mt-1.5">เลือกซื้ออะไหล่แท้คุณภาพดีได้เลย</p>
        <a href="index.php" class="inline-flex h-11 px-6 items-center mt-6 rounded-xl bg-primary hover:bg-primary-dark text-white font-semibold text-sm transition shadow-pop">เลือกซื้อสินค้า</a>
      </div>
    <?php else: ?>

      <div class="grid lg:grid-cols-3 gap-8 mt-6">
        <!-- รายการสินค้า -->
        <div class="lg:col-span-2 space-y-3">
          <?php foreach ($items as $item): $p = $item['product']; ?>
            <div class="flex gap-4 border border-line rounded-2xl p-3.5">
              <a href="product.php?id=<?= (int) $p['id'] ?>" class="w-20 h-20 md:w-24 md:h-24 rounded-xl bg-cream overflow-hidden shrink-0">
                <img src="<?= htmlspecialchars($p['image_url']) ?>" alt="<?= esc($p['name']) ?>" class="w-full h-full object-cover">
              </a>
              <div class="flex-1 min-w-0">
                <div class="flex items-start justify-between gap-3">
                  <div class="min-w-0">
                    <p class="text-[11px] text-inksoft"><?= esc($p['brand']) ?> · <?= esc($p['category']) ?></p>
                    <a href="product.php?id=<?= (int) $p['id'] ?>" class="text-[13.5px] md:text-sm font-medium text-ink hover:text-primary line-clamp-2"><?= esc($p['name']) ?></a>
                  </div>
                  <form method="post" action="cart-action.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="remove">
                    <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                    <input type="hidden" name="redirect" value="cart.php">
                    <button type="submit" class="inline-flex items-center gap-2 rounded-full border border-line bg-white px-3 py-1 text-[13px] font-medium text-red-600 hover:bg-red-600 hover:text-white transition" aria-label="ลบสินค้า">
                      <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                      <span>ลบ</span>
                    </button>
                  </form>
                </div>
                <div class="flex items-end justify-between mt-2.5 flex-wrap gap-2">
                  <form method="post" action="cart-action.php" class="flex items-center h-9 rounded-lg border border-line overflow-hidden">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                    <input type="hidden" name="redirect" value="cart.php">
                    <button type="submit" name="qty" value="<?= max(0, $item['qty'] - 1) ?>" class="w-8 h-full text-ink hover:bg-cream transition font-semibold">−</button>
                    <input type="number" name="qty" value="<?= (int) $item['qty'] ?>" min="1" max="<?= (int) $p['stock_qty'] ?>"
                      onchange="this.form.submit()"
                      class="w-11 h-full text-center text-sm font-semibold border-x border-line focus:outline-none">
                    <button type="submit" name="qty" value="<?= min($p['stock_qty'], $item['qty'] + 1) ?>" class="w-8 h-full text-ink hover:bg-cream transition font-semibold">+</button>
                  </form>
                  <div class="text-right">
                    <p class="font-display font-bold text-primary text-[15px]"><?= format_price($item['line_total']) ?></p>
                    <p class="text-[11px] text-inksoft"><?= format_price($p['price']) ?> × <?= $item['qty'] ?></p>
                  </div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>

          <form method="post" action="cart-action.php" class="pt-1">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="clear">
            <input type="hidden" name="redirect" value="cart.php">
            <button type="submit" class="text-[12.5px] text-inksoft hover:text-red-600 transition">ล้างตะกร้าทั้งหมด</button>
          </form>
        </div>

        <!-- สรุปยอด / โค้ดส่วนลด / แต้มสะสม -->
        <div class="space-y-4">
          <div class="border border-line rounded-2xl p-5">
            <h2 class="font-display font-semibold text-ink mb-3.5">โค้ดส่วนลด</h2>
            <?php if ($summary['coupon']): ?>
              <div class="flex items-center justify-between gap-2 bg-primary-50 rounded-xl px-3.5 py-2.5">
                <div>
                  <p class="text-[13px] font-bold text-primary font-mono"><?= esc($summary['coupon']['code']) ?></p>
                  <p class="text-[11.5px] text-primary/80">ลด <?= format_price($summary['coupon_discount']) ?></p>
                </div>
                <form method="post" action="cart-action.php">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="remove_coupon">
                  <input type="hidden" name="redirect" value="cart.php">
                  <button type="submit" class="text-[12px] text-primary underline hover:text-primary-dark">ยกเลิก</button>
                </form>
              </div>
            <?php else: ?>
              <form method="post" action="cart-action.php" class="flex gap-2">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="apply_coupon">
                <input type="hidden" name="redirect" value="cart.php">
                <input type="text" name="code" placeholder="กรอกโค้ดส่วนลด" class="flex-1 h-11 rounded-xl border border-line px-4 text-sm font-mono uppercase focus:outline-none focus:ring-2 focus:ring-primary/40 focus:border-primary transition">
                <button type="submit" class="h-11 px-4 rounded-xl bg-ink text-white text-sm font-semibold hover:bg-ink/90 transition shrink-0">ใช้โค้ด</button>
              </form>
            <?php endif; ?>
          </div>

          <div class="border border-line rounded-2xl p-5">
            <h2 class="font-display font-semibold text-ink mb-1">แต้มสะสม</h2>
            <?php if (!$user): ?>
              <p class="text-[12.5px] text-inksoft mt-2"><a href="login.php" class="text-primary font-semibold underline">เข้าสู่ระบบ</a> เพื่อใช้แต้มสะสมแลกส่วนลด</p>
            <?php else: ?>
              <p class="text-[12.5px] text-inksoft mb-3">คุณมี <span class="font-bold text-ink"><?= number_format((int) $user['points']) ?></span> แต้ม (1 แต้ม = <?= format_price(get_points_redeem_value()) ?>)</p>
              <?php if ($summary['points_used'] > 0): ?>
                <div class="flex items-center justify-between gap-2 bg-primary-50 rounded-xl px-3.5 py-2.5">
                  <div>
                    <p class="text-[13px] font-bold text-primary">ใช้ <?= number_format($summary['points_used']) ?> แต้ม</p>
                    <p class="text-[11.5px] text-primary/80">ลด <?= format_price($summary['points_discount']) ?></p>
                  </div>
                  <form method="post" action="cart-action.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="remove_points">
                    <input type="hidden" name="redirect" value="cart.php">
                    <button type="submit" class="text-[12px] text-primary underline hover:text-primary-dark">ยกเลิก</button>
                  </form>
                </div>
              <?php elseif ((int) $user['points'] > 0): ?>
                <form method="post" action="cart-action.php" class="flex gap-2">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="apply_points">
                  <input type="hidden" name="redirect" value="cart.php">
                  <input type="number" name="points" min="1" max="<?= (int) $user['points'] ?>" value="<?= (int) $user['points'] ?>" class="flex-1 h-11 rounded-xl border border-line px-4 text-sm focus:outline-none focus:ring-2 focus:ring-primary/40 focus:border-primary transition">
                  <button type="submit" class="h-11 px-4 rounded-xl bg-ink text-white text-sm font-semibold hover:bg-ink/90 transition shrink-0">ใช้แต้ม</button>
                </form>
              <?php endif; ?>
            <?php endif; ?>
          </div>

          <div class="border border-line rounded-2xl p-5">
            <h2 class="font-display font-semibold text-ink mb-3.5">สรุปยอดสั่งซื้อ</h2>
            <div class="space-y-2 text-[13.5px]">
              <div class="flex justify-between"><span class="text-inksoft">ยอดรวมสินค้า</span><span class="font-medium text-ink"><?= format_price($summary['subtotal']) ?></span></div>
              <?php if ($summary['coupon_discount'] > 0): ?>
                <div class="flex justify-between text-primary"><span>ส่วนลดจากโค้ด</span><span>-<?= format_price($summary['coupon_discount']) ?></span></div>
              <?php endif; ?>
              <?php if ($summary['points_discount'] > 0): ?>
                <div class="flex justify-between text-primary"><span>ส่วนลดจากแต้มสะสม</span><span>-<?= format_price($summary['points_discount']) ?></span></div>
              <?php endif; ?>
              <div class="flex justify-between pt-2 border-t border-line"><span class="text-inksoft">ค่าจัดส่ง</span><span class="text-inksoft">คำนวณในขั้นตอนถัดไป</span></div>
            </div>
            <div class="flex justify-between items-baseline mt-3 pt-3 border-t border-line">
              <span class="font-semibold text-ink">ยอดชำระโดยประมาณ</span>
              <span class="font-display font-bold text-xl text-primary"><?= format_price($summary['total_before_shipping']) ?></span>
            </div>

            <?php if ($user): ?>
              <a href="checkout.php" class="mt-5 h-12 w-full rounded-xl bg-primary hover:bg-primary-dark text-white font-semibold text-sm flex items-center justify-center gap-2 transition shadow-pop">
                ดำเนินการสั่งซื้อ
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 5l7 7-7 7"/></svg>
              </a>
            <?php else: ?>
              <a href="login.php?redirect=<?= urlencode('checkout.php') ?>" class="mt-5 h-12 w-full rounded-xl bg-primary hover:bg-primary-dark text-white font-semibold text-sm flex items-center justify-center gap-2 transition shadow-pop">
                เข้าสู่ระบบเพื่อสั่งซื้อ
              </a>
            <?php endif; ?>
          </div>
        </div>
      </div>

    <?php endif; ?>
  </main>

  <?php include __DIR__ . '/includes/footer.php'; ?>
  <script src="assets/js/main.js"></script>
</body>
</html>
