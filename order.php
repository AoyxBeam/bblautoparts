<?php
require_once __DIR__ . '/config/config.php';

$user = require_login('login.php');

$orderId = (int) ($_GET['id'] ?? 0);
$order = $orderId ? get_order($orderId) : null;

if (!$order || ((int) $order['user_id'] !== (int) $user['id'] && !is_admin())) {
    http_response_code(404);
    $pageTitle = 'ไม่พบคำสั่งซื้อ | PARTWAY';
    ?>
    <!DOCTYPE html>
    <html lang="th">
    <?php include __DIR__ . '/includes/head.php'; ?>
    <body class="bg-white text-ink antialiased">
      <?php include __DIR__ . '/includes/topbar.php'; ?>
      <?php include __DIR__ . '/includes/header.php'; ?>
      <?php include __DIR__ . '/includes/mobile-nav.php'; ?>
      <main class="max-w-3xl mx-auto px-4 py-20 text-center">
        <h1 class="font-display font-bold text-2xl text-ink">ไม่พบคำสั่งซื้อนี้</h1>
        <a href="my-orders.php" class="inline-flex h-11 px-6 items-center mt-6 rounded-xl bg-primary hover:bg-primary-dark text-white font-semibold text-sm transition shadow-pop">คำสั่งซื้อของฉัน</a>
      </main>
      <?php include __DIR__ . '/includes/footer.php'; ?>
    </body>
    </html>
    <?php
    exit;
}

$uploadError = null;
$isNew = isset($_GET['new']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'upload_slip') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $uploadError = 'เซสชันหมดอายุ กรุณาลองใหม่อีกครั้ง';
    } else {
        $result = upload_order_slip($order['id'], $_FILES['slip'] ?? [], $_POST);
        if ($result['ok']) {
            header('Location: order.php?id=' . $order['id'] . '&uploaded=1');
            exit;
        }
        $uploadError = $result['error'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel_order') {
    if (csrf_verify($_POST['csrf_token'] ?? null) && $order['status'] === 'pending_payment' && (int) $order['user_id'] === (int) $user['id']) {
        cancel_order($order['id'], 'ยกเลิกโดยลูกค้า');
        header('Location: order.php?id=' . $order['id'] . '&cancelled=1');
        exit;
    }
}

// รีเฟรชข้อมูลล่าสุดหลังทำ action
$order = get_order($order['id']);

$bankName    = get_store_setting('bank_name');
$bankAccNo   = get_store_setting('bank_account_no');
$bankAccName = get_store_setting('bank_account_name');
$promptpayId = get_store_setting('promptpay_id');
$promptpayQr = 'https://promptpay.io/' . rawurlencode((string) $promptpayId) . '/' . number_format((float) $order['total'], 2, '.', '');

$orderTimeline = [
    'pending_payment'      => 'รอชำระเงิน',
    'pending_verification' => 'รอตรวจสอบสลิป',
    'paid'                 => 'ชำระเงินแล้ว',
    'shipped'              => 'จัดส่งแล้ว',
    'completed'            => 'สำเร็จ',
];
$timelineKeys = array_keys($orderTimeline);
$currentTimelineIndex = array_search($order['status'], $timelineKeys, true);

$pageTitle = 'คำสั่งซื้อ #' . esc($order['order_no']) . ' | PARTWAY';
?>
<!DOCTYPE html>
<html lang="th">
<?php include __DIR__ . '/includes/head.php'; ?>
<body class="bg-white text-ink antialiased">

  <?php include __DIR__ . '/includes/topbar.php'; ?>
  <?php include __DIR__ . '/includes/header.php'; ?>
  <?php include __DIR__ . '/includes/mobile-nav.php'; ?>

  <main id="orderPageRoot" data-order-id="<?= (int) $order['id'] ?>" data-bank-name="<?= esc($bankName) ?>" data-bank-account-no="<?= esc($bankAccNo) ?>" data-bank-account-name="<?= esc($bankAccName) ?>" data-promptpay-id="<?= esc($promptpayId) ?>" class="max-w-6xl mx-auto px-4 md:px-6 py-8 md:py-12">
    <nav class="text-[12.5px] text-inksoft flex items-center gap-1.5 mb-6">
      <a href="my-orders.php" class="hover:text-primary">คำสั่งซื้อของฉัน</a><span>/</span><span class="text-ink">#<?= esc($order['order_no']) ?></span>
    </nav>

    <div id="orderMessageArea">
      <?php if ($isNew): ?>
        <div class="mb-6 rounded-[32px] border border-ok/20 bg-ok/10 text-ok text-sm font-medium px-5 py-4 flex items-center gap-3">
          <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
          สั่งซื้อสำเร็จ! กรุณาชำระเงินตามรายละเอียดด้านล่าง
        </div>
      <?php elseif (isset($_GET['uploaded'])): ?>
        <div class="mb-6 rounded-[32px] border border-ok/20 bg-ok/10 text-ok text-sm font-medium px-5 py-4">แนบสลิปเรียบร้อยแล้ว ทางร้านกำลังตรวจสอบการชำระเงิน</div>
      <?php elseif (isset($_GET['cancelled'])): ?>
        <div class="mb-6 rounded-[32px] border border-line bg-cream text-ink text-sm font-medium px-5 py-4">ยกเลิกคำสั่งซื้อเรียบร้อยแล้ว</div>
      <?php endif; ?>
    </div>

    <section class="grid lg:grid-cols-[minmax(0,1fr)_320px] gap-8">
      <div class="space-y-6">
        <div class="rounded-[32px] border border-line bg-cream/80 p-6">
          <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
            <div>
              <p class="text-xs uppercase tracking-[0.3em] text-inksoft mb-2">คำสั่งซื้อ</p>
              <h1 class="font-display font-bold text-2xl text-ink">#<?= esc($order['order_no']) ?></h1>
              <p class="text-sm text-inksoft mt-1">สั่งซื้อเมื่อ <?= esc($order['created_at']) ?> UTC</p>
            </div>
            <div class="flex flex-col gap-3 items-start sm:items-end">
              <span id="orderStatusBadge" class="inline-flex items-center rounded-full border border-line bg-white px-4 py-2 text-sm font-semibold text-ink <?= order_status_badge_class($order['status']) ?>"><?= esc(order_status_label($order['status'])) ?></span>
              <div class="text-right">
                <p class="text-sm text-inksoft">ยอดชำระทั้งหมด</p>
                <p class="font-display font-bold text-3xl text-primary"><?= format_price($order['total']) ?></p>
              </div>
            </div>
          </div>

          <div class="mt-6 overflow-x-auto">
            <div class="flex min-w-[720px] items-center gap-4">
              <?php foreach ($orderTimeline as $statusKey => $statusLabel): ?>
                <?php $stepIndex = array_search($statusKey, $timelineKeys, true); ?>
                <div class="flex items-center gap-4">
                  <div class="flex items-center justify-center h-10 w-10 rounded-full border <?= $stepIndex <= $currentTimelineIndex ? 'border-primary bg-primary text-white' : 'border-line bg-white text-inksoft' ?> font-semibold"><?= $stepIndex + 1 ?></div>
                  <div class="min-w-[144px] text-sm <?= $stepIndex <= $currentTimelineIndex ? 'text-ink' : 'text-inksoft' ?>">
                    <p class="font-semibold"><?= esc($statusLabel) ?></p>
                  </div>
                </div>
                <?php if ($statusKey !== end($timelineKeys)): ?>
                  <div class="h-px flex-1 bg-line"></div>
                <?php endif; ?>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

        <?php if (!empty($order['admin_note']) && $order['status'] === 'rejected'): ?>
          <div class="rounded-[32px] border border-red-100 bg-red-50 p-5 text-red-600 text-sm">
            <p class="font-semibold">สลิปไม่ผ่านการตรวจสอบ</p>
            <p class="mt-2"><?= esc($order['admin_note']) ?></p>
          </div>
        <?php endif; ?>

        <?php if (in_array($order['status'], ['pending_payment', 'rejected'], true)): ?>
          <div id="orderPaymentCard" class="rounded-[32px] border border-line bg-white p-6">
            <h2 class="font-display font-semibold text-ink mb-4">ชำระเงิน</h2>

            <?php if ($order['payment_method'] === 'bank_transfer'): ?>
              <div class="rounded-3xl border border-line/80 bg-cream/80 p-5 text-sm text-inksoft space-y-2">
                <p class="font-semibold text-ink">โอนเงินเข้าบัญชี</p>
                <p class="text-base font-bold text-ink"><?= esc($bankName) ?></p>
                <p class="font-mono text-lg font-bold text-primary"><?= esc($bankAccNo) ?></p>
                <p class="text-sm">ชื่อบัญชี: <?= esc($bankAccName) ?></p>
              </div>
            <?php else: ?>
              <div class="rounded-3xl border border-line/80 bg-cream/80 p-5 text-center">
                <p class="text-sm text-inksoft mb-4">สแกน QR เพื่อชำระผ่านพร้อมเพย์</p>
                <img src="<?= htmlspecialchars($promptpayQr) ?>" alt="PromptPay QR" class="mx-auto w-56 h-56 rounded-3xl border border-line bg-white p-3">
                <p class="text-[13px] text-inksoft mt-4">พร้อมเพย์: <?= esc($promptpayId) ?></p>
              </div>
            <?php endif; ?>

            <form id="slipUploadForm" method="post" action="order-api.php?id=<?= (int) $order['id'] ?>" enctype="multipart/form-data" class="mt-6 space-y-3">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="upload_slip">
              <label class="block text-sm font-semibold text-ink">แนบสลิปการโอนเงิน</label>
              <input type="file" name="slip" accept=".jpg,.jpeg,.png,.webp,.pdf" required class="w-full text-sm border border-line rounded-2xl px-4 py-3 file:mr-4 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-primary file:text-white file:text-sm file:font-semibold">

              <div class="grid gap-4">
                <div>
                  <label class="block text-sm font-semibold text-ink mb-2">ยอดเงินที่โอน</label>
                  <input type="text" name="declared_amount" value="<?= esc($_POST['declared_amount'] ?? '') ?>" placeholder="เช่น 1,234.00" class="w-full h-11 rounded-xl border border-line px-4 text-sm focus:outline-none focus:ring-2 focus:ring-primary/40 focus:border-primary transition">
                </div>
                <?php if ($order['payment_method'] === 'bank_transfer'): ?>
                  <div>
                    <label class="block text-sm font-semibold text-ink mb-2">ชื่อธนาคารที่โอน</label>
                    <input type="text" name="declared_bank_name" value="<?= esc($_POST['declared_bank_name'] ?? '') ?>" class="w-full h-11 rounded-xl border border-line px-4 text-sm focus:outline-none focus:ring-2 focus:ring-primary/40 focus:border-primary transition">
                  </div>
                  <div>
                    <label class="block text-sm font-semibold text-ink mb-2">เลขบัญชีที่โอน</label>
                    <input type="text" name="declared_account_no" value="<?= esc($_POST['declared_account_no'] ?? '') ?>" class="w-full h-11 rounded-xl border border-line px-4 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-primary/40 focus:border-primary transition">
                  </div>
                  <div>
                    <label class="block text-sm font-semibold text-ink mb-2">ชื่อบัญชีที่โอน</label>
                    <input type="text" name="declared_account_name" value="<?= esc($_POST['declared_account_name'] ?? '') ?>" class="w-full h-11 rounded-xl border border-line px-4 text-sm focus:outline-none focus:ring-2 focus:ring-primary/40 focus:border-primary transition">
                  </div>
                <?php endif; ?>
              </div>

              <?php if ($uploadError): ?>
                <p class="text-sm text-red-600"><?= esc($uploadError) ?></p>
              <?php endif; ?>
              <button type="submit" class="w-full h-12 rounded-2xl bg-primary hover:bg-primary-dark text-white font-semibold text-sm transition shadow-pop">ส่งสลิปให้ร้านตรวจสอบ</button>
            </form>

            <?php if ($order['status'] === 'pending_payment'): ?>
              <form id="cancelOrderForm" method="post" action="order-api.php?id=<?= (int) $order['id'] ?>" class="mt-3 text-center" onsubmit="return confirm('ยืนยันยกเลิกคำสั่งซื้อนี้?')">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="cancel_order">
                <button id="cancelOrderButton" type="submit" class="text-sm text-inksoft hover:text-red-600 underline">ยกเลิกคำสั่งซื้อ</button>
              </form>
            <?php endif; ?>
          </div>
        <?php elseif ($order['status'] === 'pending_verification'): ?>
          <div class="rounded-[32px] border border-amber-200 bg-amber-50 p-6 text-amber-700">
            <p class="font-semibold text-lg">ได้รับสลิปแล้ว</p>
            <p class="mt-2 text-sm">กำลังรอร้านค้าตรวจสอบ</p>
            <?php if (!empty($order['payment_slip'])): ?>
              <a href="<?= htmlspecialchars(order_slip_url($order['payment_slip'])) ?>" target="_blank" class="inline-flex items-center justify-center w-full rounded-2xl border border-amber-200 bg-white px-4 py-3 text-sm text-amber-700 hover:bg-amber-50 transition mt-4">ดูสลิปที่แนบไว้</a>
            <?php endif; ?>
          </div>
        <?php elseif (in_array($order['status'], ['paid', 'shipped', 'completed'], true)): ?>
          <div class="rounded-[32px] border border-line bg-white p-6">
            <p class="font-semibold text-ok">ชำระเงินเรียบร้อยแล้ว <?= $order['points_earned'] > 0 ? '(ได้รับ ' . number_format($order['points_earned']) . ' แต้มสะสม)' : '' ?></p>
          </div>
        <?php elseif ($order['status'] === 'cancelled'): ?>
          <div class="rounded-[32px] border border-line bg-cream p-6 text-inksoft text-sm">คำสั่งซื้อนี้ถูกยกเลิกแล้ว</div>
        <?php endif; ?>

        <div class="rounded-[32px] border border-line bg-white p-6">
          <h2 class="font-display font-semibold text-ink mb-4">รายการสินค้า</h2>
          <div class="space-y-4">
            <?php foreach ($order['items'] as $item): ?>
              <div class="grid grid-cols-[80px_minmax(0,1fr)_auto] items-center gap-4 rounded-3xl border border-line/80 bg-cream/50 p-4">
                <div class="h-20 w-20 rounded-3xl overflow-hidden bg-white">
                  <?php if ($item['product_image']): ?><img src="<?= htmlspecialchars($item['product_image']) ?>" alt="<?= esc($item['product_name']) ?>" class="w-full h-full object-cover"><?php endif; ?>
                </div>
                <div class="min-w-0">
                  <p class="text-sm font-semibold text-ink line-clamp-2"><?= esc($item['product_name']) ?></p>
                  <p class="text-[13px] text-inksoft mt-1"><?= format_price($item['unit_price']) ?> × <?= (int) $item['qty'] ?></p>
                </div>
                <p class="text-right font-semibold text-ink"><?= format_price($item['subtotal']) ?></p>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="rounded-[32px] border border-line bg-white p-6">
          <h2 class="font-display font-semibold text-ink mb-4">ข้อมูลจัดส่ง</h2>
          <div class="space-y-4 text-sm text-inksoft">
            <div class="rounded-3xl border border-line/80 bg-cream/80 p-4">
              <p class="text-sm font-semibold text-ink">วิธีจัดส่ง</p>
              <p><?= $order['shipping_method'] === 'express' ? 'ด่วนพิเศษ (ภายใน 3 ชม.)' : 'มาตรฐาน' ?></p>
            </div>
            <div class="rounded-3xl border border-line/80 bg-cream/80 p-4">
              <p class="text-sm font-semibold text-ink">ผู้รับ</p>
              <p><?= esc($order['recipient_name']) ?></p>
            </div>
            <div class="rounded-3xl border border-line/80 bg-cream/80 p-4">
              <p class="text-sm font-semibold text-ink">โทรศัพท์</p>
              <p><?= esc($order['recipient_phone']) ?></p>
            </div>
            <div class="rounded-3xl border border-line/80 bg-cream/80 p-4">
              <p class="text-sm font-semibold text-ink">ที่อยู่</p>
              <p class="whitespace-pre-line"><?= esc($order['recipient_address']) ?></p>
            </div>
            <?php if ($order['map_url']): ?>
              <div class="rounded-3xl border border-line/80 bg-cream/80 p-4">
                <p class="text-sm font-semibold text-ink">พิกัด</p>
                <a href="<?= htmlspecialchars($order['map_url']) ?>" target="_blank" rel="noopener" class="text-primary underline">เปิด Google Maps</a>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <aside class="space-y-4">
        <div class="rounded-[32px] border border-line bg-cream/80 p-6">
          <h2 class="font-display font-semibold text-ink mb-4">สรุปยอด</h2>
          <div class="space-y-3 text-sm text-inksoft">
            <div class="flex justify-between"><span>ยอดรวมสินค้า</span><span class="font-medium text-ink"><?= format_price($order['subtotal']) ?></span></div>
            <?php if ($order['discount_amount'] > 0): ?>
              <div class="flex justify-between text-primary"><span>ส่วนลดโค้ด<?= $order['discount_code'] ? ' (' . esc($order['discount_code']) . ')' : '' ?></span><span class="font-medium">-<?= format_price($order['discount_amount']) ?></span></div>
            <?php endif; ?>
            <?php if ($order['points_discount_amount'] > 0): ?>
              <div class="flex justify-between text-primary"><span>แต้มสะสม (<?= (int) $order['points_used'] ?> แต้ม)</span><span class="font-medium">-<?= format_price($order['points_discount_amount']) ?></span></div>
            <?php endif; ?>
            <div class="flex justify-between"><span>ค่าจัดส่ง</span><span class="font-medium text-ink"><?= format_price($order['shipping_fee']) ?></span></div>
          </div>
          <div class="flex justify-between items-end mt-5 pt-5 border-t border-line">
            <span class="font-semibold text-ink">ยอดชำระทั้งหมด</span>
            <span class="font-display font-bold text-2xl text-primary"><?= format_price($order['total']) ?></span>
          </div>
        </div>

        <div class="rounded-[32px] border border-line bg-white p-6">
          <h2 class="font-display font-semibold text-ink mb-4">ข้อมูลคำสั่งซื้อ</h2>
          <div class="space-y-3 text-sm text-inksoft">
            <div>
              <p class="font-semibold text-ink">เลขที่คำสั่งซื้อ</p>
              <p><?= esc($order['order_no']) ?></p>
            </div>
            <div>
              <p class="font-semibold text-ink">วันที่สั่งซื้อ</p>
              <p><?= esc($order['created_at']) ?></p>
            </div>
            <div>
              <p class="font-semibold text-ink">สถานะ</p>
              <span class="inline-flex items-center rounded-full border border-line bg-cream px-3 py-1 text-sm font-semibold text-ink <?= order_status_badge_class($order['status']) ?>"><?= esc(order_status_label($order['status'])) ?></span>
            </div>
          </div>
        </div>

        <div class="rounded-[32px] border border-line bg-white p-6">
          <h2 class="font-display font-semibold text-ink mb-4">ติดต่อร้าน PARTWAY</h2>
          <p class="text-sm text-inksoft mb-4">หากมีคำถามเกี่ยวกับคำสั่งซื้อหรือการชำระเงิน ติดต่อทีมงานได้ทันที</p>
          <div class="space-y-3 text-sm">
            <a href="tel:021234567" class="inline-flex w-full items-center justify-between rounded-2xl border border-line bg-cream px-4 py-3 text-ink transition hover:border-primary hover:bg-white">
              <span>โทรหาเรา</span>
              <span class="font-semibold text-ink">02-123-4567</span>
            </a>
            <a href="mailto:support@partway.co.th" class="inline-flex w-full items-center justify-between rounded-2xl border border-line bg-cream px-4 py-3 text-ink transition hover:border-primary hover:bg-white">
              <span>อีเมลฝ่ายบริการ</span>
              <span class="font-semibold text-ink">support@partway.co.th</span>
            </a>
            <a href="tel:021234567" class="inline-flex w-full items-center justify-between rounded-2xl border border-line bg-primary px-4 py-3 text-white hover:bg-primary-dark transition">
              <span>โทรหาเจ้าหน้าที่</span>
              <span class="font-semibold">02-123-4567</span>
            </a>
          </div>
        </div>

        <?php if (!empty($order['payment_slip'])): ?>
          <div id="paymentSlipSection" class="rounded-[32px] border border-line bg-white p-6">
            <h2 class="font-display font-semibold text-ink mb-4">สลิปการชำระเงิน</h2>
            <a href="<?= htmlspecialchars(order_slip_url($order['payment_slip'])) ?>" target="_blank" class="block rounded-2xl border border-line bg-cream/70 px-4 py-3 text-sm text-primary text-center hover:bg-cream transition">ดูสลิปที่แนบแล้ว</a>
          </div>
        <?php endif; ?>
      </aside>
    </section>
  </main>

  <?php include __DIR__ . '/includes/footer.php'; ?>
  <script src="assets/js/main.js"></script>
</body>
</html>
