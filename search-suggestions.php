<?php
require_once __DIR__ . '/config/config.php';

header('Content-Type: application/json; charset=utf-8');

$query = trim((string) ($_GET['q'] ?? ''));
if ($query === '') {
    echo json_encode(['ok' => true, 'products' => []], JSON_UNESCAPED_UNICODE);
    exit;
}

$products = list_products([
    'active_only' => true,
    'search'      => $query, // ส่งคำค้นหาที่มีเว้นวรรคไปจัดการใน list_products()
    'limit'       => 6,
]);

$suggestions = array_map(function ($product) {
    return [
        'id'         => $product['id'],
        'name'       => $product['name'],
        'brand'      => $product['brand'],
        'image_url'  => $product['image_url'],
        'price_text' => format_price($product['price']),
        'old_price'  => $product['old_price'],
    ];
}, $products);

echo json_encode(['ok' => true, 'products' => $suggestions], JSON_UNESCAPED_UNICODE);