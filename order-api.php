<?php
require_once __DIR__ . '/config/config.php';

$user = require_login('login.php');

$orderId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$order = $orderId ? get_order($orderId) : null;
if (!$order || ((int) $order['user_id'] !== (int) $user['id'] && !is_admin())) {
    http_response_code(404);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'ไม่พบคำสั่งซื้อหรือไม่มีสิทธิ์เข้าถึง'], JSON_UNESCAPED_UNICODE);
    exit;
}

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function normalize_order_json(array $order): array
{
    if (!empty($order['payment_slip'])) {
        $order['payment_slip_url'] = order_slip_url($order['payment_slip']);
    }
    $order['status_label'] = order_status_label($order['status']);
    $order['status_badge_class'] = order_status_badge_class($order['status']);
    return $order;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        json_response(['ok' => false, 'error' => 'เซสชันหมดอายุ กรุณาลองใหม่อีกครั้ง'], 400);
    }

    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'upload_slip') {
        $result = upload_order_slip($order['id'], $_FILES['slip'] ?? [], $_POST);
        if (!$result['ok']) {
            json_response(['ok' => false, 'error' => $result['error']], 400);
        }
        $order = get_order($order['id']);
        json_response(['ok' => true, 'order' => normalize_order_json($order), 'message' => 'แนบสลิปเรียบร้อยแล้ว']);
    }

    if ($action === 'cancel_order') {
        if ($order['status'] !== 'pending_payment' || (int) $order['user_id'] !== (int) $user['id']) {
            json_response(['ok' => false, 'error' => 'คำสั่งซื้อนี้ไม่สามารถยกเลิกด้วยวิธีนี้ได้'], 400);
        }
        $result = cancel_order($order['id'], 'ยกเลิกโดยลูกค้า');
        if (!$result['ok']) {
            json_response(['ok' => false, 'error' => $result['error']], 400);
        }
        $order = get_order($order['id']);
        json_response(['ok' => true, 'order' => normalize_order_json($order), 'message' => 'ยกเลิกคำสั่งซื้อเรียบร้อยแล้ว']);
    }

    json_response(['ok' => false, 'error' => 'คำสั่งไม่ถูกต้อง'], 400);
}

json_response(['ok' => true, 'order' => normalize_order_json($order)]);
