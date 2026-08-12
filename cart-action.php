<?php
require_once __DIR__ . '/config/config.php';

/** ตรวจว่า path ปลอดภัยสำหรับ redirect กลับ (path ภายในเว็บนี้เท่านั้น กัน open redirect) */
function safe_redirect_target(?string $path): string
{
    if (!$path || $path === '' || str_contains($path, '://') || str_starts_with($path, '//')) {
        return 'cart.php';
    }
    return $path;
}

$redirectTo = safe_redirect_target($_POST['redirect'] ?? $_GET['redirect'] ?? null);

/** ตรวจว่าเป็นการเรียกแบบ AJAX (เพิ่ม/แก้ตะกร้าโดยไม่รีเฟรชหน้า) หรือไม่ */
$isAjax = (
    ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest'
    || !empty($_POST['ajax'])
);

/** ตอบกลับแบบ JSON สำหรับ request ที่เป็น AJAX แล้วจบการทำงานทันที */
function respond_json(bool $ok, ?string $message, ?string $error): void
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok'         => $ok,
        'message'    => $message,
        'error'      => $error,
        'cart_count' => function_exists('cart_count') ? cart_count() : 0,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null)) {
    if ($isAjax) {
        respond_json(false, null, 'คำขอไม่ถูกต้อง กรุณาโหลดหน้าใหม่แล้วลองอีกครั้ง');
    }
    header('Location: ' . $redirectTo);
    exit;
}

$action = (string) ($_POST['action'] ?? '');
$message = null;
$error = null;

switch ($action) {
    case 'add':
        $id  = (int) ($_POST['product_id'] ?? 0);
        $qty = max(1, (int) ($_POST['qty'] ?? 1));
        $result = cart_add($id, $qty);
        if (!$result['ok']) {
            $error = $result['error'];
        } else {
            $message = 'เพิ่มสินค้าลงตะกร้าแล้ว';
        }
        break;

    case 'update':
        $id  = (int) ($_POST['product_id'] ?? 0);
        $qty = (int) ($_POST['qty'] ?? 1);
        cart_set_qty($id, $qty);
        break;

    case 'remove':
        $id = (int) ($_POST['product_id'] ?? 0);
        cart_remove($id);
        $message = 'ลบสินค้าจากตะกร้าแล้ว';
        break;

    case 'clear':
        cart_clear();
        break;

    case 'apply_coupon':
        $items = cart_items();
        $subtotal = cart_subtotal($items);
        $result = cart_apply_coupon((string) ($_POST['code'] ?? ''), $subtotal);
        if (!$result['ok']) {
            $error = $result['error'];
        } else {
            $message = 'ใช้โค้ดส่วนลดสำเร็จ';
        }
        break;

    case 'remove_coupon':
        cart_clear_coupon();
        break;

    case 'apply_points':
        $user = current_user();
        if (!$user) {
            $error = 'กรุณาเข้าสู่ระบบก่อนใช้แต้มสะสม';
            break;
        }
        $items = cart_items();
        $subtotal = cart_subtotal($items);
        $couponDiscount = cart_coupon_discount($subtotal);
        $maxDiscountable = max(0, $subtotal - $couponDiscount);
        $points = max(0, (int) ($_POST['points'] ?? 0));
        $result = cart_set_points($points, $user, $maxDiscountable);
        if (!$result['ok']) {
            $error = $result['error'];
        } else {
            $message = 'ใช้แต้มสะสมแล้ว';
        }
        break;

    case 'remove_points':
        cart_clear_points();
        break;
}

if ($isAjax) {
    respond_json($error === null, $message, $error);
}

$_SESSION['cart_flash'] = ['message' => $message, 'error' => $error];

header('Location: ' . $redirectTo);
exit;
