<?php
// ====== Cấu hình kết nối CSDL ======
const DB_HOST = 'localhost';
const DB_NAME = 'nhatro';
const DB_USER = 'root';
const DB_PASS = '';

session_start();
try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    exit('Không kết nối được CSDL. Hãy kiểm tra config.php và import database.sql');
}

function e($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}
function money($n)
{
    return number_format((float)$n, 0, ',', '.') . ' đ';
}
function is_admin()
{
    return ($_SESSION['role'] ?? '') === 'admin';
}

function require_login()
{
    if (empty($_SESSION['role'])) {
        header('Location: login.php');
        exit;
    }
}
// Chỉ admin mới được thực hiện thao tác thêm/sửa/xóa
function require_admin()
{
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        exit('Bạn không có quyền thực hiện thao tác này (chỉ Admin).');
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') check_csrf();
}

function csrf_token()
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field()
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}
function check_csrf()
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('CSRF token không hợp lệ');
    }
}

function flash($msg = null, $type = 'success')
{
    if ($msg !== null) {
        $_SESSION['flash'] = [$msg, $type];
        return;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

// Tổng hóa đơn = tiền phòng + điện + nước + phí khác
function calc_total($d)
{
    return (float)($d['room_price'] ?? 0)
        + (float)($d['electric_kwh'] ?? 0) * (float)($d['electric_price'] ?? 0)
        + (float)($d['water_m3'] ?? 0) * (float)($d['water_price'] ?? 0)
        + (float)($d['other_fee'] ?? 0);
}
