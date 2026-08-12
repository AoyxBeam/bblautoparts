<?php
/**
 * Endpoint AJAX สำหรับฟอร์ม "ค้นหาอะไหล่ตามรถ" (includes/vehicle-finder.php)
 * คืนค่า dropdown แบบ cascade ตามลำดับ: ยี่ห้อ -> รุ่น -> ปี -> เครื่องยนต์
 * ข้อมูลทั้งหมดอ่านจากตาราง vehicle_makes / vehicle_models / vehicle_engines จริงในฐานข้อมูล
 *
 * การใช้งาน:
 *   vehicle-api.php?action=models&make_id=1
 *   vehicle-api.php?action=years&model_id=3
 *   vehicle-api.php?action=engines&model_id=3&year=2003
 */
require_once __DIR__ . '/config/config.php';

header('Content-Type: application/json; charset=utf-8');

$action = (string) ($_GET['action'] ?? '');

switch ($action) {
    case 'models':
        $makeId = (int) ($_GET['make_id'] ?? 0);
        if ($makeId <= 0) {
            echo json_encode(['ok' => false, 'error' => 'ต้องระบุยี่ห้อรถ'], JSON_UNESCAPED_UNICODE);
            break;
        }
        $models = array_map(fn($m) => [
            'id'   => (int) $m['id'],
            'name' => $m['name'],
        ], list_vehicle_models($makeId));
        echo json_encode(['ok' => true, 'models' => $models], JSON_UNESCAPED_UNICODE);
        break;

    case 'years':
        $modelId = (int) ($_GET['model_id'] ?? 0);
        if ($modelId <= 0) {
            echo json_encode(['ok' => false, 'error' => 'ต้องระบุรุ่นรถ'], JSON_UNESCAPED_UNICODE);
            break;
        }
        $years = list_vehicle_years($modelId);
        echo json_encode(['ok' => true, 'years' => $years], JSON_UNESCAPED_UNICODE);
        break;

    case 'engines':
        $modelId = (int) ($_GET['model_id'] ?? 0);
        if ($modelId <= 0) {
            echo json_encode(['ok' => false, 'error' => 'ต้องระบุรุ่นรถ'], JSON_UNESCAPED_UNICODE);
            break;
        }
        $engines = array_map(fn($e) => [
            'id'   => (int) $e['id'],
            'name' => $e['name'],
        ], list_vehicle_engines($modelId));
        echo json_encode(['ok' => true, 'engines' => $engines], JSON_UNESCAPED_UNICODE);
        break;

    default:
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'ไม่รู้จักคำสั่งนี้'], JSON_UNESCAPED_UNICODE);
}
