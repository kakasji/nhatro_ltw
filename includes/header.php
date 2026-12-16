<?php
require_once __DIR__ . '/../config.php';
require_login();
$cur = basename($_SERVER['PHP_SELF']);
$menu = ['index.php' => 'Dashboard', 'rooms.php' => 'Phòng', 'tenants.php' => 'Người thuê',
         'contracts.php' => 'Hợp đồng', 'invoices.php' => 'Hóa đơn'];
$f = flash();
?>
<!DOCTYPE html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Quản lý nhà trọ</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>.room-box{min-width:110px;color:#fff;border-radius:.5rem;padding:.6rem;text-align:center}</style>
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4"><div class="container">
  <a class="navbar-brand" href="index.php">🏠 Quản lý nhà trọ</a>
  <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#nav"><span class="navbar-toggler-icon"></span></button>
  <div class="collapse navbar-collapse" id="nav">
    <ul class="navbar-nav me-auto">
      <?php foreach ($menu as $file => $label): ?>
        <li class="nav-item"><a class="nav-link<?= $cur === $file ? ' active' : '' ?>" href="<?= $file ?>"><?= $label ?></a></li>
      <?php endforeach; ?>
    </ul>
    <span class="navbar-text me-3"><?= e($_SESSION['name'] ?? '') ?> <span class="badge bg-light text-primary"><?= is_admin() ? 'Admin' : 'Khách' ?></span></span>
    <a class="btn btn-sm btn-light" href="logout.php">Đăng xuất</a>
  </div>
</div></nav>
<div class="container pb-5">
<?php if ($f): ?>
  <div class="alert alert-<?= e($f[1]) ?> alert-dismissible fade show"><?= e($f[0]) ?><button class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
