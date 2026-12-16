<?php
require_once 'config.php';
require_login();
$s = $pdo->prepare("SELECT c.*, r.room_code, r.type, r.price, t.full_name, t.phone, t.id_card, t.address
    FROM contracts c JOIN rooms r ON r.id=c.room_id JOIN tenants t ON t.id=c.tenant_id WHERE c.id=?");
$s->execute([(int)($_GET['id'] ?? 0)]);
$c = $s->fetch();
if (!$c) {
  http_response_code(404);
  exit('Không tìm thấy hợp đồng');
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Hợp đồng #<?= $c['id'] ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    @media print {
      .no-print {
        display: none !important;
      }
    }
  </style>
</head>

<body class="bg-light">
  <div class="container my-4" style="max-width:720px">
    <div class="no-print mb-3"><button class="btn btn-primary" onclick="window.print()">🖨️ In</button>
      <a class="btn btn-outline-secondary" href="contracts.php">← Quay lại</a>
    </div>
    <div class="card">
      <div class="card-body p-4">
        <h3 class="text-center mb-4">HỢP ĐỒNG THUÊ PHÒNG #<?= $c['id'] ?></h3>
        <h6>Bên thuê</h6>
        <p>Họ tên: <strong><?= e($c['full_name']) ?></strong><br>SĐT: <?= e($c['phone']) ?> – CCCD: <?= e($c['id_card']) ?><br>Địa chỉ: <?= e($c['address']) ?></p>
        <h6>Phòng thuê</h6>
        <p>Phòng <strong><?= e($c['room_code']) ?></strong> (<?= e($c['type']) ?>) – Giá thuê: <?= money($c['price']) ?>/tháng</p>
        <h6>Thời hạn &amp; tiền cọc</h6>
        <p>Từ <?= date('d/m/Y', strtotime($c['start_date'])) ?> đến <?= date('d/m/Y', strtotime($c['end_date'])) ?><br>
          Tiền cọc: <?= money($c['deposit']) ?><br>
          Trạng thái: <?= $c['status'] === 'active' ? 'Đang hiệu lực' : 'Đã kết thúc' ?></p>
      </div>
    </div>
  </div>
</body>

</html>