<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/helpers.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$product = $id ? get_product($id) : null;

if (!$product || !$product['is_active']) {
    http_response_code(404);
    $pageTitle = 'ไม่พบสินค้า | PARTWAY';
    ?>
    <!DOCTYPE html>
    <html lang="th">
    <?php include __DIR__ . '/includes/head.php'; ?>
    <body class="bg-white text-ink antialiased">
      <?php include __DIR__ . '/includes/topbar.php'; ?>
      <?php include __DIR__ . '/includes/header.php'; ?>
      <?php include __DIR__ . '/includes/mobile-nav.php'; ?>
      <main class="max-w-3xl mx-auto px-4 py-20 text-center">
        <h1 class="font-display font-bold text-2xl text-ink">ไม่พบสินค้านี้</h1>
        <p class="text-inksoft mt-2">สินค้าอาจถูกลบ หรือไม่มีอยู่ในระบบ</p>
        <a href="index.php" class="inline-flex h-11 px-6 items-center mt-6 rounded-xl bg-primary hover:bg-primary-dark text-white font-semibold text-sm transition shadow-pop">กลับหน้าแรก</a>
      </main>
      <?php include __DIR__ . '/includes/footer.php'; ?>
    </body>
    </html>
    <?php
    exit;
}

$p = $product; // ให้ product-card.php ใช้ตัวแปรชื่อเดียวกับที่คุ้นเคย
$pageTitle = $product['name'] . ' | PARTWAY';

// สินค้าที่เกี่ยวข้อง: แบรนด์เดียวกัน ไม่รวมตัวเอง
$related = array_slice(array_filter(
    list_products(['active_only' => true, 'brand' => $product['brand']]),
    fn($item) => $item['id'] !== $product['id']
), 0, 4);

$specLabels = [];
foreach ($product['specs'] as $spec) {
    $specLabels[trim(mb_strtolower($spec['label']))] = $spec['value'];
}
$viscosity = $specLabels['เบอร์ความหนืด'] ?? '';
$sizeInfo = $specLabels['ขนาด'] ?? '';
$fitFor = $specLabels['เหมาะกับ'] ?? '';
?>
<!DOCTYPE html>
<html lang="th">
<?php include __DIR__ . '/includes/head.php'; ?>
<body class="bg-white text-ink antialiased">

  <?php include __DIR__ . '/includes/topbar.php'; ?>
  <?php include __DIR__ . '/includes/header.php'; ?>
  <?php include __DIR__ . '/includes/mobile-nav.php'; ?>

  <main class="max-w-6xl mx-auto px-4 md:px-6 py-8 md:py-12 pb-28 md:pb-12">
    <nav class="text-[12.5px] text-inksoft flex flex-wrap items-center gap-1.5 mb-6">
      <a href="index.php" class="hover:text-primary">หน้าแรก</a>
      <span>/</span>
      <a href="index.php" class="hover:text-primary"><?= esc($product['category']) ?></a>
      <?php if (!empty($product['subcategory'])): ?>
        <span>/</span>
        <span><?= esc($product['subcategory']) ?></span>
      <?php endif; ?>
      <span>/</span>
      <span class="text-ink line-clamp-1"><?= esc($product['name']) ?></span>
    </nav>

    <div class="space-y-10">
      <div class="space-y-6">
        <div class="relative rounded-[32px] border border-line bg-cream overflow-hidden shadow-sm">
          <img id="mainProductImage" src="<?= htmlspecialchars($product['image_url']) ?>" alt="<?= esc($product['name']) ?>" class="w-full max-h-[72vh] object-contain bg-white">

          <div class="absolute inset-x-0 top-4 px-4 flex flex-wrap items-center gap-3">
            <?php if ($product['discount'] > 0): ?>
              <span class="rounded-full bg-primary px-3 py-1 text-[12px] font-bold text-white">ลด <?= (int) $product['discount'] ?>%</span>
            <?php endif; ?>
            <?php if ($product['fast_ship']): ?>
              <span class="rounded-full bg-ok/10 text-ok px-3 py-1 text-[12px] font-semibold">ส่งด่วน</span>
            <?php endif; ?>
            <?php if ($product['flash']): ?>
              <span id="flash" data-flash-end="<?= esc($product['flash_end_at']) ?>" class="rounded-full bg-[#FFE8D7] text-[#C75E1E] px-3 py-1 text-[12px] font-semibold">Flash Sale</span>
            <?php endif; ?>
          </div>
        </div>

        <?php if (count($product['images']) > 1): ?>
          <div class="grid grid-cols-4 gap-3 sm:grid-cols-5">
            <?php foreach ($product['images'] as $img): ?>
              <button type="button" onclick="document.getElementById('mainProductImage').src = this.dataset.src"
                data-src="<?= htmlspecialchars(product_image_url($img['filename'])) ?>"
                class="aspect-square rounded-3xl overflow-hidden border-2 <?= $img['is_primary'] ? 'border-primary' : 'border-line' ?> hover:border-primary transition">
                <img src="<?= htmlspecialchars(product_image_url($img['filename'])) ?>" alt="<?= esc($product['name']) ?>" class="w-full h-full object-cover">
              </button>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <div class="space-y-6">
        <div class="rounded-[32px] border border-line bg-white p-6 shadow-sm">
          <div class="flex flex-col gap-3">
            <div class="flex flex-wrap items-center gap-2 text-sm text-inksoft">
              <span class="rounded-full bg-cream px-3 py-1 font-semibold"><?= esc($product['brand']) ?></span>
              <span class="rounded-full bg-cream px-3 py-1 font-semibold"><?= esc($product['category']) ?></span>
              <?php if (!empty($product['subcategory'])): ?>
                <span class="rounded-full bg-cream px-3 py-1 font-semibold"><?= esc($product['subcategory']) ?></span>
              <?php endif; ?>
            </div>

            <h1 class="font-display font-bold text-3xl md:text-4xl text-ink leading-tight"><?= esc($product['name']) ?></h1>

            <div class="flex flex-wrap items-center gap-3 text-sm text-inksoft mb-3">
              <span class="border border-line rounded-full px-3 py-1">รหัสสินค้า #<?= (int) $product['id'] ?></span>
              <?php if ($viscosity): ?>
                <span class="border border-line rounded-full px-3 py-1">เบอร์ความหนืด <?= esc($viscosity) ?></span>
              <?php endif; ?>
              <?php if ($sizeInfo): ?>
                <span class="border border-line rounded-full px-3 py-1">ขนาด <?= esc($sizeInfo) ?></span>
              <?php endif; ?>
            </div>

            <div class="grid gap-3">
              <div class="flex flex-wrap items-end gap-4">
                <div class="text-4xl font-display font-bold text-primary"><?= format_price($product['price']) ?></div>
                <?php if ($product['old_price']): ?>
                  <div class="text-sm text-inksoft line-through">ราคาปกติ <?= format_price($product['old_price']) ?></div>
                <?php endif; ?>
              </div>

              <div class="flex flex-wrap items-center gap-2 text-sm text-inksoft">
                <span class="rounded-full bg-cream px-3 py-1">มีสินค้า <?= number_format($product['stock_qty']) ?> ชิ้น</span>
                <span class="rounded-full bg-cream px-3 py-1"><?= $product['fast_ship'] ? 'จัดส่งด่วน' : 'จัดส่งปกติ' ?></span>
                <?php if (!empty($viscosity)): ?>
                  <span class="rounded-full bg-cream px-3 py-1">เบอร์ความหนืด <?= esc($viscosity) ?></span>
                <?php endif; ?>
              </div>
            </div>

            <?php if ($product['old_price'] && $product['discount'] > 0): ?>
              <div class="rounded-full bg-primary/10 text-primary px-3 py-1 text-sm font-semibold inline-flex items-center gap-2 w-max">
                <span>ประหยัด <?= format_price($product['old_price'] - $product['price']) ?></span>
              </div>
            <?php endif; ?>
            <p class="text-sm text-inksoft">รับประกันของแท้ 100% พร้อมจัดส่งไวและบริการหลังการขาย</p>

            <div class="grid gap-3 sm:grid-cols-3 text-sm text-inksoft">
              <div class="rounded-3xl border border-line bg-cream p-4">
                <p class="font-semibold text-ink mb-1">คะแนนสินค้า</p>
                <div class="flex items-center gap-2">
                  <span class="text-yellow-500">★★★★★</span>
                  <span class="text-inksoft">ยังไม่มีรีวิว</span>
                </div>
              </div>
              <div class="rounded-3xl border border-line bg-cream p-4">
                <p class="font-semibold text-ink mb-1">จัดส่ง</p>
                <p><?= $product['fast_ship'] ? 'จัดส่งด่วน 1-2 วัน' : 'จัดส่งปกติ 3-5 วัน' ?></p>
              </div>
              <div class="rounded-3xl border border-line bg-cream p-4">
                <p class="font-semibold text-ink mb-1">สต๊อก</p>
                <?php if ($product['stock_qty'] > 0): ?>
                  <p class="text-ok">มีสินค้า <?= number_format($product['stock_qty']) ?> ชิ้น</p>
                <?php else: ?>
                  <p class="text-red-600">สินค้าหมดชั่วคราว</p>
                <?php endif; ?>
              </div>
              <?php if ($product['flash'] || $product['sold_percent'] > 0): ?>
                <div class="rounded-3xl border border-line bg-cream p-4 col-span-full">
                  <p class="font-semibold text-ink mb-2">คะแนนความนิยม</p>
                  <?php if ($product['flash']): ?>
                    <p class="text-sm text-inksoft mb-3">Flash Sale จนถึง <?= esc($product['flash_end_at']) ?></p>
                  <?php endif; ?>
                  <div class="h-2 rounded-full bg-line overflow-hidden">
                    <div class="h-full rounded-full bg-primary" style="width: <?= min(100, max(0, (int) $product['sold_percent'])) ?>%"></div>
                  </div>
                  <p class="mt-2 text-xs text-inksoft">ขายแล้ว <?= (int) $product['sold_percent'] ?>% จากสต๊อกเริ่มต้น</p>
                </div>
              <?php endif; ?>
            </div>

            <div class="rounded-3xl border border-line bg-cream p-4 text-sm text-inksoft leading-relaxed">
              <?= !empty($product['description']) ? strip_tags($product['description']) : 'สินค้านี้ยังไม่มีรายละเอียดเพิ่มเติม แต่คุณสามารถเพิ่มลงตะกร้าเพื่อตรวจสอบข้อมูลก่อนสั่งซื้อได้' ?>
            </div>
            <?php if ($fitFor): ?>
              <div class="rounded-3xl border border-line bg-white p-4 text-sm text-inksoft">
                <h3 class="font-semibold text-ink mb-2">เหมาะสำหรับ</h3>
                <p><?= esc($fitFor) ?></p>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <form method="post" action="cart-action.php" class="js-add-to-cart rounded-[32px] border border-line bg-white p-6 shadow-sm">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="add">
          <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
          <input type="hidden" name="redirect" value="<?= esc(current_path()) ?>">

          <div class="grid gap-4">
            <div class="grid gap-2">
              <label for="qtyInput" class="text-sm font-semibold text-ink">จำนวน</label>
              <div class="flex items-center h-12 rounded-xl border border-line overflow-hidden">
                <button type="button" onclick="const i=document.getElementById('qtyInput'); i.value = Math.max(1, parseInt(i.value||1)-1);" class="w-12 h-full text-ink hover:bg-cream transition text-xl font-semibold">−</button>
                <input id="qtyInput" name="qty" type="number" value="1" min="1" max="<?= max(1, (int) $product['stock_qty']) ?>" class="w-16 h-full text-center border-x border-line text-sm font-semibold focus:outline-none">
                <button type="button" onclick="const i=document.getElementById('qtyInput'); i.value = Math.min(<?= max(1, (int) $product['stock_qty']) ?>, parseInt(i.value||1)+1);" class="w-12 h-full text-ink hover:bg-cream transition text-xl font-semibold">+</button>
              </div>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
              <button type="submit" <?= $product['stock_qty'] > 0 ? '' : 'disabled' ?> class="h-14 rounded-2xl bg-primary text-white font-semibold text-sm transition hover:bg-primary-dark disabled:opacity-50 disabled:cursor-not-allowed">
                <span class="flex items-center justify-center gap-2">
                  <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path stroke-linecap="round" stroke-linejoin="round" d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 002-1.61L23 6H6"/></svg>
                  <span class="js-btn-label">ใส่ตะกร้า</span>
                </span>
              </button>
              <button type="button" class="h-14 rounded-2xl border border-line bg-cream text-ink font-semibold hover:border-primary hover:text-primary transition">
                เพิ่มในรายการโปรด
              </button>
            </div>
          </div>
        </form>

        <?php if (!empty($__flash['message'])): ?>
          <p class="text-sm text-ok bg-ok/10 border border-ok/20 rounded-2xl px-4 py-3 inline-flex items-center gap-2">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            <?= esc($__flash['message']) ?> — <a href="cart.php" class="underline font-semibold">ไปที่ตะกร้า</a>
          </p>
        <?php endif; ?>
      </div>
    </div>

    <div class="fixed inset-x-0 bottom-0 z-40 md:hidden bg-white border-t border-line p-4 shadow-[0_-14px_32px_rgba(0,0,0,0.08)]">
      <div class="flex items-center justify-between gap-3">
        <div>
          <p class="text-[11px] text-inksoft">ราคา</p>
          <p class="text-lg font-semibold text-ink"><?= format_price($product['price']) ?></p>
        </div>
        <button type="button" onclick="document.querySelector('form.js-add-to-cart')?.requestSubmit?.() || document.querySelector('form.js-add-to-cart')?.submit?.()" class="h-12 rounded-2xl bg-primary px-5 text-sm font-semibold text-white transition hover:bg-primary-dark disabled:opacity-50" <?= $product['stock_qty'] > 0 ? '' : 'disabled' ?>>ใส่ตะกร้า</button>
      </div>
    </div>

    <section class="mt-12 space-y-8">
      <div class="rounded-[32px] border border-line bg-white p-6 shadow-sm">
        <h2 class="font-display font-bold text-xl text-ink mb-4">รายละเอียดสินค้า</h2>
        <div class="prose-desc text-[15px] text-inksoft leading-relaxed">
          <?= $product['description'] /* ผ่านการกรองแท็กอันตรายแล้วใน product_sanitize_description() ตอนบันทึก */ ?>
        </div>
      </div>

      <div class="rounded-[32px] border border-line bg-white p-6 shadow-sm">
        <h2 class="font-display font-bold text-xl text-ink mb-4">รีวิว</h2>
        <div class="flex flex-wrap items-center gap-4">
          <div class="text-4xl font-display font-bold text-primary">0.0</div>
          <div class="text-sm text-inksoft">
            <p class="font-semibold text-ink">ยังไม่มีรีวิว</p>
            <p>มาเป็นคนแรกที่วิจารณ์สินค้านี้</p>
          </div>
        </div>
      </div>

      <?php if (!empty($product['specs'])): ?>
        <div class="rounded-[32px] border border-line bg-white p-6 shadow-sm">
          <h2 class="font-display font-bold text-xl text-ink mb-4">คุณสมบัติเด่น</h2>
          <div class="grid gap-2 text-sm">
            <?php foreach ($product['specs'] as $spec): ?>
              <div class="flex justify-between gap-3 rounded-2xl bg-cream/70 px-4 py-3">
                <dt class="text-inksoft"><?= esc($spec['label']) ?></dt>
                <dd class="font-semibold text-ink text-right"><?= esc($spec['value']) ?></dd>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <div class="rounded-[32px] border border-line bg-white p-6 shadow-sm">
        <h2 class="font-display font-bold text-xl text-ink mb-4">ข้อมูลสินค้า</h2>
        <dl class="grid gap-3 text-sm text-inksoft">
          <div class="flex justify-between gap-3">
            <dt class="font-medium">รหัสสินค้า</dt>
            <dd class="text-right">#<?= (int) $product['id'] ?></dd>
          </div>
          <div class="flex justify-between gap-3">
            <dt class="font-medium">แบรนด์</dt>
            <dd class="text-right"><?= esc($product['brand']) ?></dd>
          </div>
          <div class="flex justify-between gap-3">
            <dt class="font-medium">หมวดหมู่</dt>
            <dd class="text-right"><?= esc($product['category']) ?></dd>
          </div>
          <?php if (!empty($product['subcategory'])): ?>
            <div class="flex justify-between gap-3">
              <dt class="font-medium">หมวดย่อย</dt>
              <dd class="text-right"><?= esc($product['subcategory']) ?></dd>
            </div>
          <?php endif; ?>
          <?php if (!empty($viscosity)): ?>
            <div class="flex justify-between gap-3">
              <dt class="font-medium">เบอร์ความหนืด</dt>
              <dd class="text-right"><?= esc($viscosity) ?></dd>
            </div>
          <?php endif; ?>
          <?php if (!empty($sizeInfo)): ?>
            <div class="flex justify-between gap-3">
              <dt class="font-medium">ขนาด</dt>
              <dd class="text-right"><?= esc($sizeInfo) ?></dd>
            </div>
          <?php endif; ?>
          <?php if (!empty($fitFor)): ?>
            <div class="flex justify-between gap-3">
              <dt class="font-medium">เหมาะกับ</dt>
              <dd class="text-right"><?= esc($fitFor) ?></dd>
            </div>
          <?php endif; ?>
          <div class="flex justify-between gap-3">
            <dt class="font-medium">สถานะ</dt>
            <dd class="text-right"><?= $product['stock_qty'] > 0 ? 'พร้อมจัดส่ง' : 'หมดชั่วคราว' ?></dd>
          </div>
          <div class="flex justify-between gap-3">
            <dt class="font-medium">จัดส่ง</dt>
            <dd class="text-right"><?= $product['fast_ship'] ? 'ส่งด่วน' : 'ปกติ' ?></dd>
          </div>
          <?php if ($product['flash']): ?>
            <div class="flex justify-between gap-3">
              <dt class="font-medium">Flash Sale</dt>
              <dd class="text-right">ถึง <?= esc($product['flash_end_at']) ?></dd>
            </div>
          <?php endif; ?>
          <div class="flex justify-between gap-3">
            <dt class="font-medium">อัปเดตล่าสุด</dt>
            <dd class="text-right"><?= date('d M Y', strtotime($product['updated_at'])) ?></dd>
          </div>
        </dl>
      </div>

      <div class="rounded-[32px] border border-line bg-cream p-6 text-sm text-inksoft">
        <h3 class="font-display font-bold text-lg text-ink mb-3">ข้อดีเมื่อซื้อที่ PARTWAY</h3>
        <ul class="space-y-3">
          <li class="flex items-start gap-3">
            <span class="mt-0.5 text-primary">•</span>
            <span>อะไหล่แท้ ตรวจสอบ Part Number ก่อนจัดส่ง</span>
          </li>
          <li class="flex items-start gap-3">
            <span class="mt-0.5 text-primary">•</span>
            <span>คืนสินค้าได้ภายใน 7 วัน</span>
          </li>
          <li class="flex items-start gap-3">
            <span class="mt-0.5 text-primary">•</span>
            <span>บริการจัดส่งไวพร้อมติดตามได้</span>
          </li>
        </ul>
      </div>
    </section>

    <?php if (!empty($related)): ?>
      <section class="mt-14 md:mt-20">
        <h2 class="font-display font-bold text-xl text-ink mb-5">สินค้าแบรนด์เดียวกัน</h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 md:gap-5">
          <?php foreach ($related as $p): ?>
            <?php include __DIR__ . '/includes/product-card.php'; ?>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>
  </main>

  <?php include __DIR__ . '/includes/footer.php'; ?>
  <script src="assets/js/main.js"></script>
</body>
</html>
