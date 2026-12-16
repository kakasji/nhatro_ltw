<?php
require_once 'config.php';
require_login();
require_once 'includes/rows.php';

$a = $_GET['action'] ?? $_POST['action'] ?? '';

if ($a === 'rooms') {
    room_rows($pdo, trim($_GET['q'] ?? ''), $_GET['status'] ?? '');
    exit;
}
if ($a === 'tenants') {
    tenant_rows($pdo, trim($_GET['q'] ?? ''));
    exit;
}

header('Content-Type: application/json; charset=utf-8');

if ($a === 'calc') {                       // tính tiền tự động
    $t = calc_total($_POST);
    echo json_encode(['total' => $t, 'text' => money($t)]);
    exit;
}
if ($a === 'pay') {                        // xác nhận thanh toán (chỉ admin)
    require_admin();
    $pdo->prepare("UPDATE invoices SET status='paid', paid_at=NOW() WHERE id=?")->execute([(int)($_POST['id'] ?? 0)]);
    echo json_encode(['ok' => true]);
    exit;
}
http_response_code(400);
echo json_encode(['error' => 'Yêu cầu không hợp lệ']);
