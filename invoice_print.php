<?php
require_once 'config.php';
require_login();
$s = $pdo->prepare("SELECT i.*, r.room_code, r.type, t.full_name, t.phone FROM invoices i
    JOIN contracts c ON c.id=i.contract_id JOIN rooms r ON r.id=c.room_id JOIN tenants t ON t.id=c.tenant_id WHERE i.id=?");
$s->execute([(int)($_GET['id'] ?? 0)]);
$i = $s->fetch();
if (!$i) {
  http_response_code(404);
  exit('Không tìm thấy hóa đơn');
}
$elec = $i['electric_kwh'] * $i['electric_price'];
$water = $i['water_m3'] * $i['water_price'];
?>
<!DOCTYPE html>
<html lang="vi">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Hóa đơn <?= e($i['room_code']) ?> - <?= e($i['month']) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    @media print {
      .no-print {
        display: none !important;
      }

      body {
        background: #fff !important;
      }
    }
  </style>
</head>

<body class="bg-light">
  <div class="container my-4" style="max-width:720px">
    <div class="no-print mb-3 d-flex gap-2">
      <button class="btn btn-primary" onclick="window.print()">🖨️ In / Lưu PDF</button>
      <a class="btn btn-outline-secondary" href="invoices.php">← Quay lại</a>
      <small class="text-muted align-self-center">Trong hộp thoại in, chọn "Lưu dưới dạng PDF" để lưu file.</small>
    </div>
    <div class="card">
      <div class="card-body p-4">
        <h3 class="text-center mb-1">HÓA ĐƠN TIỀN PHÒNG</h3>
        <p class="text-center text-muted">Tháng <?= e($i['month']) ?></p>
        <div class="row mb-3">
          <div class="col-6"><strong>Phòng:</strong> <?= e($i['room_code']) ?> (<?= e($i['type']) ?>)</div>
          <div class="col-6"><strong>Người thuê:</strong> <?= e($i['full_name']) ?></div>
          <div class="col-6"><strong>SĐT:</strong> <?= e($i['phone']) ?></div>
          <div class="col-6"><strong>Trạng thái:</strong> <?= $i['status'] === 'paid' ? 'Đã thanh toán' . ($i['paid_at'] ? ' (' . date('d/m/Y', strtotime($i['paid_at'])) . ')' : '') : 'Chưa thanh toán' ?></div>
        </div>
        <table class="table table-bordered">
          <thead class="table-light">
            <tr>
              <th>Khoản</th>
              <th class="text-end">Chi tiết</th>
              <th class="text-end">Thành tiền</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>Tiền phòng</td>
              <td></td>
              <td class="text-end"><?= money($i['room_price']) ?></td>
            </tr>
            <tr>
              <td>Tiền điện</td>
              <td class="text-end"><?= (float)$i['electric_kwh'] ?> kWh × <?= money($i['electric_price']) ?></td>
              <td class="text-end"><?= money($elec) ?></td>
            </tr>
            <tr>
              <td>Tiền nước</td>
              <td class="text-end"><?= (float)$i['water_m3'] ?> m³ × <?= money($i['water_price']) ?></td>
              <td class="text-end"><?= money($water) ?></td>
            </tr>
            <tr>
              <td>Phí khác</td>
              <td></td>
              <td class="text-end"><?= money($i['other_fee']) ?></td>
            </tr>
          </tbody>
          <tfoot>
            <tr class="fw-bold">
              <td colspan="2" class="text-end">TỔNG CỘNG</td>
              <td class="text-end"><?= money($i['total']) ?></td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>
  </div>
</body>

</html>