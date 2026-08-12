<?php
require_once __DIR__ . '/config/config.php';

$user = require_login('login.php?redirect=' . urlencode('checkout.php'));

$summary = cart_summary();
$items = $summary['items'];
if (empty($items)) {
    header('Location: cart.php');
    exit;
}

$feeStandard = get_shipping_fee('standard', $summary['total_before_shipping']);
$feeExpress  = get_shipping_fee('express', $summary['total_before_shipping']);

$errors = [];
$old = [
    'shipping_method'   => 'standard',
    'recipient_name'    => trim($user['first_name'] . ' ' . $user['last_name']),
    'recipient_phone'   => '',
    'recipient_address' => '',
    'map_url'           => '',
    'payment_method'    => 'bank_transfer',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors['form'] = 'เซสชันหมดอายุ กรุณาลองส่งฟอร์มใหม่อีกครั้ง';
    } else {
        $old = [
            'shipping_method'   => ($_POST['shipping_method'] ?? '') === 'express' ? 'express' : 'standard',
            'recipient_name'    => trim((string) ($_POST['recipient_name'] ?? '')),
            'recipient_phone'   => trim((string) ($_POST['recipient_phone'] ?? '')),
            'recipient_address' => trim((string) ($_POST['recipient_address'] ?? '')),
            'map_url'           => trim((string) ($_POST['map_url'] ?? '')),
            'payment_method'    => ($_POST['payment_method'] ?? '') === 'promptpay' ? 'promptpay' : 'bank_transfer',
        ];

        $errors = validate_checkout_input($old);
        if (empty($errors)) {
            $result = create_order_from_cart($user, $old);
            if ($result['ok']) {
                header('Location: order.php?id=' . $result['order_id'] . '&new=1');
                exit;
            }
            $errors['form'] = $result['error'];
        }
    }
}

$pageTitle = 'ดำเนินการสั่งซื้อ | PARTWAY';
?>
<!DOCTYPE html>
<html lang="th">
<?php include __DIR__ . '/includes/head.php'; ?>
<body class="bg-white text-ink antialiased">

  <?php include __DIR__ . '/includes/topbar.php'; ?>
  <?php include __DIR__ . '/includes/header.php'; ?>
  <?php include __DIR__ . '/includes/mobile-nav.php'; ?>

  <main class="max-w-6xl mx-auto px-4 md:px-6 py-8 md:py-12">
    <nav class="text-[12.5px] text-inksoft flex items-center gap-1.5 mb-6">
      <a href="cart.php" class="hover:text-primary">ตะกร้าสินค้า</a><span>/</span><span class="text-ink">ดำเนินการสั่งซื้อ</span>
    </nav>
    <h1 class="font-display font-bold text-xl md:text-2xl text-ink mb-6">ดำเนินการสั่งซื้อ</h1>

    <?php if (!empty($errors['form'])): ?>
      <p class="mb-5 text-sm text-red-600 bg-red-50 border border-red-100 rounded-xl px-4 py-3"><?= esc($errors['form']) ?></p>
    <?php endif; ?>

    <form method="post" action="checkout.php" novalidate>
      <?= csrf_field() ?>
      <div class="grid lg:grid-cols-3 gap-8">
        <div class="lg:col-span-2 space-y-6">

          <!-- วิธีจัดส่ง -->
          <div class="border border-line rounded-2xl p-5">
            <h2 class="font-display font-semibold text-ink mb-4">วิธีจัดส่ง</h2>
            <div class="grid sm:grid-cols-2 gap-3">
              <label class="relative flex flex-col gap-1 border-2 rounded-xl p-4 cursor-pointer transition <?= $old['shipping_method'] === 'standard' ? 'border-primary bg-primary-50' : 'border-line' ?>">
                <input type="radio" name="shipping_method" value="standard" onchange="updateShippingUI()" <?= $old['shipping_method'] === 'standard' ? 'checked' : '' ?> class="absolute top-4 right-4 w-4 h-4 accent-primary">
                <span class="font-semibold text-ink text-sm">จัดส่งมาตรฐาน</span>
                <span class="text-[12.5px] text-inksoft">ใช้เวลา 2-4 วันทำการ</span>
                <span class="text-[13px] font-bold text-primary mt-1"><?= format_price($feeStandard) ?></span>
              </label>
              <label class="relative flex flex-col gap-1 border-2 rounded-xl p-4 cursor-pointer transition <?= $old['shipping_method'] === 'express' ? 'border-primary bg-primary-50' : 'border-line' ?>">
                <input type="radio" name="shipping_method" value="express" onchange="updateShippingUI()" <?= $old['shipping_method'] === 'express' ? 'checked' : '' ?> class="absolute top-4 right-4 w-4 h-4 accent-primary">
                <span class="font-semibold text-ink text-sm">ด่วนพิเศษ</span>
                <span class="text-[12.5px] text-inksoft">จัดส่งภายใน 3 ชั่วโมง</span>
                <span class="text-[13px] font-bold text-primary mt-1"><?= format_price($feeExpress) ?></span>
              </label>
            </div>
            <?php if (isset($errors['shipping_method'])): ?><p class="text-[12px] text-red-600 mt-2"><?= esc($errors['shipping_method']) ?></p><?php endif; ?>
          </div>

          <!-- ข้อมูลผู้รับ -->
          <div class="border border-line rounded-2xl p-5">
            <h2 class="font-display font-semibold text-ink mb-4">ข้อมูลผู้รับสินค้า</h2>
            <div class="space-y-4">
              <div>
                <label class="block text-[13px] font-semibold text-ink mb-1.5">ชื่อ-นามสกุลผู้รับ</label>
                <input type="text" name="recipient_name" required value="<?= esc($old['recipient_name']) ?>"
                  class="w-full h-12 rounded-xl border <?= isset($errors['recipient_name']) ? 'border-red-300' : 'border-line' ?> px-4 text-sm focus:outline-none focus:ring-2 focus:ring-primary/40 focus:border-primary transition">
                <?php if (isset($errors['recipient_name'])): ?><p class="text-[12px] text-red-600 mt-1"><?= esc($errors['recipient_name']) ?></p><?php endif; ?>
              </div>
              <div>
                <label class="block text-[13px] font-semibold text-ink mb-1.5">เบอร์โทรศัพท์ผู้รับ</label>
                <input type="text" name="recipient_phone" required value="<?= esc($old['recipient_phone']) ?>" placeholder="08xxxxxxxx"
                  class="w-full h-12 rounded-xl border <?= isset($errors['recipient_phone']) ? 'border-red-300' : 'border-line' ?> px-4 text-sm focus:outline-none focus:ring-2 focus:ring-primary/40 focus:border-primary transition">
                <?php if (isset($errors['recipient_phone'])): ?><p class="text-[12px] text-red-600 mt-1"><?= esc($errors['recipient_phone']) ?></p><?php endif; ?>
              </div>
              <div>
                <label class="block text-[13px] font-semibold text-ink mb-1.5">ที่อยู่จัดส่ง</label>
                <textarea name="recipient_address" required rows="3"
                  class="w-full rounded-xl border <?= isset($errors['recipient_address']) ? 'border-red-300' : 'border-line' ?> px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-primary/40 focus:border-primary transition"><?= esc($old['recipient_address']) ?></textarea>
                <?php if (isset($errors['recipient_address'])): ?><p class="text-[12px] text-red-600 mt-1"><?= esc($errors['recipient_address']) ?></p><?php endif; ?>
              </div>
              <div id="mapUrlField" class="<?= $old['shipping_method'] === 'express' ? '' : 'hidden' ?>">
                <label class="block text-[13px] font-semibold text-ink mb-1.5">ลิงก์ Google Maps ตำแหน่งจัดส่ง</label>
                <input type="url" name="map_url" value="<?= esc($old['map_url']) ?>" placeholder="https://maps.app.goo.gl/…"
                  class="w-full h-12 rounded-xl border <?= isset($errors['map_url']) ? 'border-red-300' : 'border-line' ?> px-4 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-primary/40 focus:border-primary transition">
                <p class="text-[12px] text-inksoft mt-1">จำเป็นสำหรับบริการด่วนพิเศษ เพื่อให้พนักงานส่งของหาที่อยู่เจอแม่นยำ</p>
                <?php if (isset($errors['map_url'])): ?><p class="text-[12px] text-red-600 mt-1"><?= esc($errors['map_url']) ?></p><?php endif; ?>
              </div>
            </div>
          </div>

          <!-- วิธีชำระเงิน -->
          <div class="border border-line rounded-2xl p-5">
            <h2 class="font-display font-semibold text-ink mb-4">วิธีชำระเงิน</h2>
            <div class="space-y-2.5">
              <label class="flex items-center gap-3 border-2 rounded-xl p-4 cursor-pointer transition <?= $old['payment_method'] === 'bank_transfer' ? 'border-primary bg-primary-50' : 'border-line' ?>">
                <input type="radio" name="payment_method" value="bank_transfer" <?= $old['payment_method'] === 'bank_transfer' ? 'checked' : '' ?> class="w-4 h-4 accent-primary shrink-0">
                <span class="text-sm font-semibold text-ink">โอนเงินผ่านบัญชีธนาคาร</span>
              </label>
              <label class="flex items-center gap-3 border-2 rounded-xl p-4 cursor-pointer transition <?= $old['payment_method'] === 'promptpay' ? 'border-primary bg-primary-50' : 'border-line' ?>">
                <input type="radio" name="payment_method" value="promptpay" <?= $old['payment_method'] === 'promptpay' ? 'checked' : '' ?> class="w-4 h-4 accent-primary shrink-0">
                <span class="text-sm font-semibold text-ink">สแกนจ่ายพร้อมเพย์ (PromptPay QR)</span>
              </label>
            </div>
            <p class="text-[12px] text-inksoft mt-3">หลังยืนยันคำสั่งซื้อ ระบบจะแสดงรายละเอียดการชำระเงินให้แนบสลิปในขั้นตอนถัดไป</p>
          </div>
        </div>

        <!-- สรุปยอด -->
        <div class="space-y-4">
          <div class="border border-line rounded-2xl p-5">
            <h2 class="font-display font-semibold text-ink mb-3.5">สรุปคำสั่งซื้อ</h2>
            <div class="space-y-2.5 max-h-56 overflow-y-auto pr-1">
              <?php foreach ($items as $item): ?>
                <div class="flex items-center gap-2.5 text-[12.5px]">
                  <div class="w-10 h-10 rounded-lg bg-cream overflow-hidden shrink-0">
                    <img src="<?= htmlspecialchars($item['product']['image_url']) ?>" alt="" class="w-full h-full object-cover">
                  </div>
                  <span class="flex-1 line-clamp-1 text-ink"><?= esc($item['product']['name']) ?> ×<?= $item['qty'] ?></span>
                  <span class="font-semibold text-ink shrink-0"><?= format_price($item['line_total']) ?></span>
                </div>
              <?php endforeach; ?>
            </div>
            <div class="space-y-2 text-[13.5px] mt-4 pt-4 border-t border-line">
              <div class="flex justify-between"><span class="text-inksoft">ยอดรวมสินค้า</span><span class="font-medium text-ink"><?= format_price($summary['subtotal']) ?></span></div>
              <?php if ($summary['coupon_discount'] > 0): ?>
                <div class="flex justify-between text-primary"><span>ส่วนลดโค้ด (<?= esc($summary['coupon']['code']) ?>)</span><span>-<?= format_price($summary['coupon_discount']) ?></span></div>
              <?php endif; ?>
              <?php if ($summary['points_discount'] > 0): ?>
                <div class="flex justify-between text-primary"><span>ส่วนลดแต้มสะสม</span><span>-<?= format_price($summary['points_discount']) ?></span></div>
              <?php endif; ?>
              <div class="flex justify-between"><span class="text-inksoft">ค่าจัดส่ง</span><span id="shippingFeeDisplay" class="font-medium text-ink" data-standard="<?= $feeStandard ?>" data-express="<?= $feeExpress ?>"><?= format_price($old['shipping_method'] === 'express' ? $feeExpress : $feeStandard) ?></span></div>
            </div>
            <div class="flex justify-between items-baseline mt-3 pt-3 border-t border-line">
              <span class="font-semibold text-ink">ยอดชำระทั้งหมด</span>
              <span id="totalDisplay" class="font-display font-bold text-xl text-primary" data-base="<?= $summary['total_before_shipping'] ?>"><?= format_price($summary['total_before_shipping'] + ($old['shipping_method'] === 'express' ? $feeExpress : $feeStandard)) ?></span>
            </div>
            <button type="submit" class="mt-5 h-12 w-full rounded-xl bg-primary hover:bg-primary-dark text-white font-semibold text-sm transition shadow-pop">ยืนยันคำสั่งซื้อ</button>
          </div>
        </div>
      </div>
    </form>
  </main>

  <?php include __DIR__ . '/includes/footer.php'; ?>
  <script src="assets/js/main.js"></script>
  <script>
    function updateShippingUI() {
      const express = document.querySelector('input[name="shipping_method"]:checked').value === 'express';
      document.getElementById('mapUrlField').classList.toggle('hidden', !express);
      document.querySelectorAll('input[name="shipping_method"]').forEach(r => {
        const label = r.closest('label');
        label.classList.toggle('border-primary', r.checked);
        label.classList.toggle('bg-primary-50', r.checked);
        label.classList.toggle('border-line', !r.checked);
      });
      const feeEl = document.getElementById('shippingFeeDisplay');
      const fee = parseFloat(express ? feeEl.dataset.express : feeEl.dataset.standard);
      feeEl.textContent = '฿' + Math.round(fee).toLocaleString();
      const totalEl = document.getElementById('totalDisplay');
      const base = parseFloat(totalEl.dataset.base);
      totalEl.textContent = '฿' + Math.round(base + fee).toLocaleString();
    }
    document.querySelectorAll('input[name="payment_method"]').forEach(r => {
      r.addEventListener('change', () => {
        document.querySelectorAll('input[name="payment_method"]').forEach(x => {
          const label = x.closest('label');
          label.classList.toggle('border-primary', x.checked);
          label.classList.toggle('bg-primary-50', x.checked);
          label.classList.toggle('border-line', !x.checked);
        });
      });
    });
  </script>
</body>
</html>
