<?php
require_once 'config.php';
require_login();
require_once 'includes/rows.php';

$totalRooms = (int) $pdo->query('SELECT COUNT(*) FROM rooms')->fetchColumn();
$occupied = (int) $pdo->query("SELECT COUNT(DISTINCT room_id) FROM contracts WHERE status='active'")->fetchColumn();
$empty = $totalRooms - $occupied;
$revenue = (float) $pdo->query("SELECT COALESCE(SUM(total),0) FROM invoices WHERE status='paid' AND month=DATE_FORMAT(CURDATE(),'%Y-%m')")->fetchColumn();
$unpaid = (int) $pdo->query("SELECT COUNT(*) FROM invoices WHERE status='unpaid'")->fetchColumn();

$chart = array_reverse($pdo->query("SELECT month, SUM(total) AS s FROM invoices WHERE status='paid' GROUP BY month ORDER BY month DESC LIMIT 12")->fetchAll());

$rooms = $pdo->query("SELECT r.*, (SELECT COUNT(*) FROM contracts c WHERE c.room_id=r.id AND c.status='active') AS cur FROM rooms r ORDER BY room_code")->fetchAll();

$warn = $pdo->query("SELECT c.*, r.room_code, t.full_name, DATEDIFF(c.end_date, CURDATE()) AS days_left
    FROM contracts c JOIN rooms r ON r.id=c.room_id JOIN tenants t ON t.id=c.tenant_id
    WHERE c.status='active' AND c.end_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) ORDER BY c.end_date")->fetchAll();

require 'includes/header.php';
?>
<h4 class="mb-3">Dashboard</h4>
<div class="row g-3 mb-4">
  <?php foreach (
    [
      ['Tổng số phòng', $totalRooms, 'primary'],
      ['Phòng trống', $empty, 'success'],
      ['Phòng đã thuê', $occupied, 'danger'],
      ['Doanh thu tháng này', money($revenue), 'info']
    ] as [$l, $v, $c]
  ): ?>
    <div class="col-6 col-lg-3">
      <div class="card border-<?= $c ?> h-100">
        <div class="card-body">
          <div class="text-muted small"><?= $l ?></div>
          <div class="fs-4 fw-bold text-<?= $c ?>"><?= $v ?></div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-header">Doanh thu theo tháng</div>
      <div class="card-body"><canvas id="chart" height="140"></canvas></div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-header">⚠️ Hợp đồng sắp hết hạn (≤ 30 ngày)</div>
      <ul class="list-group list-group-flush">
        <?php if (!$warn): ?>
          <li class="list-group-item text-muted">Không có hợp đồng cần chú ý</li><?php endif; ?>
        <?php foreach ($warn as $w): ?>
          <li class="list-group-item d-flex justify-content-between">
            <span><strong><?= e($w['room_code']) ?></strong> – <?= e($w['full_name']) ?></span>
            <?= $w['days_left'] < 0 ? '<span class="badge bg-danger">Quá hạn ' . abs($w['days_left']) . ' ngày</span>'
              : '<span class="badge bg-warning text-dark">Còn ' . $w['days_left'] . ' ngày</span>' ?>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span>Sơ đồ phòng</span>
    <small><span class="badge bg-success">Trống</span> <span class="badge bg-warning text-dark">Còn chỗ</span> <span
        class="badge bg-danger">Đã đầy</span></small>
  </div>
  <div class="card-body">
    <div class="d-flex flex-wrap gap-2">
      <?php foreach ($rooms as $r):
        $bg = $r['cur'] == 0 ? 'bg-success' : ($r['cur'] >= $r['capacity'] ? 'bg-danger' : 'bg-warning text-dark'); ?>
        <div class="room-box <?= $bg ?>">
          <div class="fw-bold"><?= e($r['room_code']) ?></div>
          <small><?= e($r['type']) ?></small>
          <div><?= (int) $r['cur'] ?>/<?= (int) $r['capacity'] ?> người</div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<?php require 'includes/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
  new Chart(document.getElementById('chart'), {
    type: 'bar',
    data: {
      labels: <?= json_encode(array_column($chart, 'month')) ?>,
      datasets: [{
        label: 'Doanh thu (đ)',
        data: <?= json_encode(array_map('floatval', array_column($chart, 's'))) ?>,
        backgroundColor: '#0d6efd'
      }]
    },
    options: {
      plugins: {
        legend: {
          display: false
        }
      },
      scales: {
        y: {
          beginAtZero: true
        }
      }
    }
  });
</script>
</body>

</html>