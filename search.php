<?php
/**
 * PARTWAY — หน้าผลการค้นหา
 * รับค่าจาก includes/vehicle-finder.php (make_id, model_id, year, engine_id)
 * และ/หรือคำค้นทั่วไป (q) แล้วดึงสินค้าที่ตรงจากฐานข้อมูลจริงผ่าน list_products()/count_products()
 * ในไฟล์ includes/product-repo.php (join กับตาราง product_vehicles สำหรับตัวกรองรถ)
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/helpers.php';

$currentPage     = 1;
$productsPerPage = 12;

if (!empty($_GET['page']) && is_numeric($_GET['page']) && (int) $_GET['page'] > 0) {
    $currentPage = (int) $_GET['page'];
}

$searchQuery = trim((string) ($_GET['q'] ?? ''));
$makeId      = isset($_GET['make_id']) ? (int) $_GET['make_id'] : 0;
$modelId     = isset($_GET['model_id']) ? (int) $_GET['model_id'] : 0;
$year        = isset($_GET['year']) ? (int) $_GET['year'] : 0;
$engineId    = isset($_GET['engine_id']) ? (int) $_GET['engine_id'] : 0;

// ตรวจสอบว่ายี่ห้อ/รุ่น/เครื่องยนต์ที่ส่งมามีอยู่จริงในฐานข้อมูล (กันค่าปลอมจาก query string)
$selectedMake   = $makeId ? find_vehicle_make($makeId) : null;
if (!$selectedMake) {
    $makeId = 0; $modelId = 0; $year = 0; $engineId = 0;
}
$selectedModel  = ($modelId && $makeId) ? get_vehicle_model($modelId) : null;
if (!$selectedModel || (int) $selectedModel['make_id'] !== $makeId) {
    $selectedModel = null; $modelId = 0; $year = 0; $engineId = 0;
}
$selectedEngine = ($engineId && $modelId) ? find_vehicle_engine($engineId) : null;
if (!$selectedEngine || (int) $selectedEngine['model_id'] !== $modelId) {
    $selectedEngine = null; $engineId = 0;
}
if ($year && $selectedModel && ($year < (int) $selectedModel['year_from'] || $year > (int) $selectedModel['year_to'])) {
    $year = 0;
}

$filters = ['active_only' => true];
if ($searchQuery !== '') {
    $filters['search'] = $searchQuery;
}
if ($makeId) {
    $filters['vehicle_make_id'] = $makeId;
}
if ($modelId) {
    $filters['vehicle_model_id'] = $modelId;
}
if ($year) {
    $filters['vehicle_year'] = $year;
}
if ($engineId) {
    $filters['vehicle_engine_id'] = $engineId;
}

$totalProducts = count_products($filters);
$totalPages    = max(1, (int) ceil($totalProducts / $productsPerPage));
if ($currentPage > $totalPages) {
    $currentPage = $totalPages;
}
$products = list_products(array_merge($filters, [
    'limit'  => $productsPerPage,
    'offset' => ($currentPage - 1) * $productsPerPage,
]));

// สร้างข้อความสรุปรถที่เลือก สำหรับแสดงเป็น breadcrumb/chip ผลการค้นหา
$vehicleLabelParts = [];
if ($selectedMake)   { $vehicleLabelParts[] = $selectedMake['name']; }
if ($selectedModel)  { $vehicleLabelParts[] = $selectedModel['name']; }
if ($year)            { $vehicleLabelParts[] = 'ปี ' . $year; }
if ($selectedEngine)  { $vehicleLabelParts[] = $selectedEngine['name']; }
$vehicleLabel = implode(' ', $vehicleLabelParts);

$pageTitle = ($vehicleLabel !== '' ? $vehicleLabel : ($searchQuery !== '' ? $searchQuery : 'ค้นหาอะไหล่')) . ' | PARTWAY';
?>
<!DOCTYPE html>
<html lang="th">
<?php include __DIR__ . '/includes/head.php'; ?>
<body class="bg-white text-ink antialiased">

  <?php include __DIR__ . '/includes/topbar.php'; ?>
  <?php include __DIR__ . '/includes/header.php'; ?>
  <?php include __DIR__ . '/includes/mobile-nav.php'; ?>

  <section class="max-w-7xl mx-auto px-4 md:px-6 py-8 md:py-10 scroll-mt-24">
    <nav class="text-[12.5px] text-inksoft flex flex-wrap items-center gap-1.5 mb-5">
      <a href="index.php" class="hover:text-primary">หน้าแรก</a>
      <span>/</span>
      <span class="text-ink font-medium">ผลการค้นหา</span>
    </nav>

    <div class="flex items-end justify-between flex-wrap gap-3 mb-6">
      <div>
        <p class="text-primary font-mono text-xs tracking-widest font-semibold">// ผลการค้นหาอะไหล่</p>
        <h1 class="font-display font-bold text-2xl md:text-[28px] mt-1">
          <?php if ($vehicleLabel !== ''): ?>
            อะไหล่ที่ใส่ได้กับ <?= esc($vehicleLabel) ?>
          <?php elseif ($searchQuery !== ''): ?>
            ผลการค้นหา “<?= esc($searchQuery) ?>”
          <?php else: ?>
            สินค้าทั้งหมด
          <?php endif; ?>
        </h1>
        <p class="text-sm text-inksoft mt-1">พบ <?= number_format($totalProducts) ?> รายการ</p>
      </div>

      <?php if ($vehicleLabel !== ''): ?>
        <a href="search.php<?= $searchQuery !== '' ? '?q=' . urlencode($searchQuery) : '' ?>" class="flex items-center gap-1.5 bg-cream border border-line rounded-full pl-3.5 pr-2 py-1.5 text-xs font-medium hover:border-primary hover:text-primary transition">
          <?= esc($vehicleLabel) ?>
          <span class="w-4 h-4 rounded-full bg-line flex items-center justify-center text-[10px]">×</span>
        </a>
      <?php endif; ?>
    </div>

    <div class="grid lg:grid-cols-[260px_1fr] gap-7">
      <?php include __DIR__ . '/includes/product-filters.php'; ?>

      <div>
        <?php if (empty($products)): ?>
          <div class="rounded-3xl border border-line bg-cream/70 p-8 text-center text-inksoft">
            <p class="text-lg font-semibold text-ink mb-2">ไม่พบอะไหล่ที่ตรงกับเงื่อนไขนี้</p>
            <p class="text-sm mb-5">ลองเปลี่ยนรุ่นรถ ปี หรือเครื่องยนต์ หรือเคลียร์ตัวกรองแล้วค้นหาใหม่</p>
            <a href="index.php#finder" class="inline-flex h-11 px-6 items-center rounded-xl bg-primary hover:bg-primary-dark text-white font-semibold text-sm transition shadow-pop">ค้นหาอะไหล่ตามรถใหม่</a>
          </div>
        <?php else: ?>
          <div class="grid grid-cols-2 md:grid-cols-3 gap-4 md:gap-5">
            <?php foreach ($products as $p): ?>
              <?php include __DIR__ . '/includes/product-card.php'; ?>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if ($totalProducts > $productsPerPage): ?>
          <?php include __DIR__ . '/includes/pagination.php'; ?>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <?php include __DIR__ . '/includes/newsletter.php'; ?>
  <?php include __DIR__ . '/includes/footer.php'; ?>

  <script src="assets/js/main.js"></script>
</body>
</html>
