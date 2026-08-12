<?php
/**
 * PARTWAY — หน้าแรก / รายการสินค้าแท้ห้าง
 * โครงสร้างไฟล์:
 *   includes/   -> ส่วนประกอบ HTML แต่ละส่วนของหน้าเว็บ (header, hero, ฯลฯ)
 *   data/       -> ข้อมูลตัวอย่าง (mock data) เช่น รายการสินค้า, หมวดหมู่, แบรนด์
 *   assets/     -> CSS และ JS
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/helpers.php';

$currentPage = 1;
$searchQuery = '';
$productsPerPage = 12;

if (!empty($_GET['page']) && is_numeric($_GET['page']) && (int) $_GET['page'] > 0) {
    $currentPage = (int) $_GET['page'];
}
if (!empty($_GET['q'])) {
    $searchQuery = trim((string) $_GET['q']);
}

$pageTitle = 'PARTWAY | อะไหล่แท้ทุกยี่ห้อ ค้นหาง่าย ส่งไว';
?>
<!DOCTYPE html>
<html lang="th">
<?php include __DIR__ . '/includes/head.php'; ?>
<body class="bg-white text-ink antialiased">

  <?php include __DIR__ . '/includes/topbar.php'; ?>
  <?php include __DIR__ . '/includes/header.php'; ?>
  <?php include __DIR__ . '/includes/mobile-nav.php'; ?>

  <?php include __DIR__ . '/includes/hero.php'; ?>
  <?php include __DIR__ . '/includes/categories.php'; ?>
  <?php include __DIR__ . '/includes/banners.php'; ?>
  <?php include __DIR__ . '/includes/flash-sale.php'; ?>
  <?php include __DIR__ . '/includes/brands.php'; ?>
  <?php include __DIR__ . '/includes/products.php'; ?>
  <?php include __DIR__ . '/includes/newsletter.php'; ?>
  <?php include __DIR__ . '/includes/footer.php'; ?>

  <script src="assets/js/main.js"></script>
</body>
</html>
