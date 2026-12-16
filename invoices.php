<?php
require_once 'config.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  require_admin();
  $act = $_POST['action'] ?? '';
  try {
    if ($act === 'save') {
      $id = (int)($_POST['id'] ?? 0);
      $cid = (int)$_POST['contract_id'];
      $month = $_POST['month'] ?? '';
      $d = [
        'electric_kwh' => max(0, (float)$_POST['electric_kwh']),
        'electric_price' => max(0, (float)$_POST['electric_price']),
        'water_m3' => max(0, (float)$_POST['water_m3']),
        'water_price' => max(0, (float)$_POST['water_price']),
        'other_fee' => max(0, (float)$_POST['other_fee'])
      ];
      $s = $pdo->prepare('SELECT r.price FROM contracts c JOIN rooms r ON r.id=c.room_id WHERE c.id=?');
      $s->execute([$cid]);
      $price = $s->fetchColumn();
      if (!$cid || $price === false || !preg_match('/^\d{4}-\d{2}$/', $month)) {
        flash('Vui lòng chọn hợp đồng và tháng hợp lệ', 'danger');
      } elseif ($id) {
        $s = $pdo->prepare('SELECT * FROM invoices WHERE id=?');
        $s->execute([$id]);
        $old = $s->fetch();
        if ($old && $old['contract_id'] == $cid) $price = $old['room_price'];   // giữ nguyên tiền phòng đã chốt
        $d['room_price'] = $price;
        $total = calc_total($d);
        $pdo->prepare('UPDATE invoices SET contract_id=?, month=?, room_price=?, electric_kwh=?, electric_price=?, water_m3=?, water_price=?, other_fee=?, total=? WHERE id=?')
          ->execute([$cid, $month, $price, $d['electric_kwh'], $d['electric_price'], $d['water_m3'], $d['water_price'], $d['other_fee'], $total, $id]);
        flash('Đã cập nhật hóa đơn');
      } else {
        $d['room_price'] = $price;
        $total = calc_total($d);
        $pdo->prepare('INSERT INTO invoices (contract_id,month,room_price,electric_kwh,electric_price,water_m3,water_price,other_fee,total) VALUES (?,?,?,?,?,?,?,?,?)')
          ->execute([$cid, $month, $price, $d['electric_kwh'], $d['electric_price'], $d['water_m3'], $d['water_price'], $d['other_fee'], $total]);
        flash('Đã thêm hóa đơn');
      }
    } elseif ($act === 'delete') {
      $pdo->prepare('DELETE FROM invoices WHERE id=?')->execute([(int)$_POST['id']]);
      flash('Đã xóa hóa đơn');
    }
  } catch (PDOException $ex) {
    flash($ex->getCode() == '23000' ? 'Hợp đồng này đã có hóa đơn của tháng đó' : 'Lỗi CSDL', 'danger');
  }
  header('Location: invoices.php');
  exit;
}

$list = $pdo->query("SELECT i.*, r.room_code, t.full_name FROM invoices i
    JOIN contracts c ON c.id=i.contract_id JOIN rooms r ON r.id=c.room_id JOIN tenants t ON t.id=c.tenant_id
    ORDER BY i.month DESC, i.id DESC")->fetchAll();
$contracts = $pdo->query("SELECT c.id, c.status, r.room_code, r.price, t.full_name FROM contracts c
    JOIN rooms r ON r.id=c.room_id JOIN tenants t ON t.id=c.tenant_id ORDER BY c.status, r.room_code")->fetchAll();

require 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="mb-0">Quản lý hóa đơn</h4>
  <?php if (is_admin()): ?><button id="btnAdd" class="btn btn-primary">+ Thêm hóa đơn</button><?php endif; ?>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Tháng</th>
          <th>Phòng</th>
          <th>Người thuê</th>
          <th class="text-end">Tổng tiền</th>
          <th>Trạng thái</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$list): ?><tr>
            <td colspan="6" class="text-center text-muted">Chưa có hóa đơn</td>
          </tr><?php endif; ?>
        <?php foreach ($list as $i): ?>
          <tr id="inv-<?= $i['id'] ?>">
            <td><?= e($i['month']) ?></td>
            <td><strong><?= e($i['room_code']) ?></strong></td>
            <td><?= e($i['full_name']) ?></td>
            <td class="text-end"><?= money($i['total']) ?></td>
            <td class="st"><?= $i['status'] === 'paid' ? '<span class="badge bg-success">Đã thanh toán</span>' : '<span class="badge bg-danger">Chưa thanh toán</span>' ?></td>
            <td class="text-end text-nowrap">
              <a class="btn btn-sm btn-outline-secondary" target="_blank" href="invoice_print.php?id=<?= $i['id'] ?>">Xem / In</a>
              <?php if (is_admin()): ?>
                <?php if ($i['status'] === 'unpaid'): ?><button class="btn btn-sm btn-success btn-pay" data-id="<?= $i['id'] ?>">Xác nhận thanh toán</button><?php endif; ?>
                <button class="btn btn-sm btn-outline-primary btn-edit" data-row="<?= e(json_encode($i)) ?>">Sửa</button>
                <form method="post" class="d-inline" onsubmit="return confirm('Xóa hóa đơn này?')">
                  <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $i['id'] ?>">
                  <button class="btn btn-sm btn-outline-danger">Xóa</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if (is_admin()): ?>
  <div class="modal fade" id="fm">
    <div class="modal-dialog">
      <form method="post" id="form" class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="mtitle"></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id">
          <div class="mb-2"><label class="form-label">Hợp đồng (phòng – người thuê)</label>
            <select name="contract_id" class="form-select" required>
              <option value="">-- Chọn hợp đồng --</option>
              <?php foreach ($contracts as $c): ?>
                <option value="<?= $c['id'] ?>" data-price="<?= (int)$c['price'] ?>"><?= e($c['room_code']) ?> – <?= e($c['full_name']) ?><?= $c['status'] === 'ended' ? ' (đã kết thúc)' : '' ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="row mb-2">
            <div class="col"><label class="form-label">Tháng</label><input type="month" name="month" class="form-control" required></div>
            <div class="col"><label class="form-label">Tiền phòng (đ)</label><input name="room_price" class="form-control" readonly></div>
          </div>
          <div class="row mb-2">
            <div class="col"><label class="form-label">Số điện (kWh)</label><input type="number" step="0.1" min="0" name="electric_kwh" class="form-control calc"></div>
            <div class="col"><label class="form-label">Giá điện (đ/kWh)</label><input type="number" min="0" name="electric_price" class="form-control calc"></div>
          </div>
          <div class="row mb-2">
            <div class="col"><label class="form-label">Số nước (m³)</label><input type="number" step="0.1" min="0" name="water_m3" class="form-control calc"></div>
            <div class="col"><label class="form-label">Giá nước (đ/m³)</label><input type="number" min="0" name="water_price" class="form-control calc"></div>
          </div>
          <div class="mb-3"><label class="form-label">Phí khác (đ)</label><input type="number" min="0" name="other_fee" class="form-control calc"></div>
          <div class="alert alert-info mb-0 d-flex justify-content-between"><span>Tổng hóa đơn:</span><strong id="total">0 đ</strong></div>
        </div>
        <div class="modal-footer"><button class="btn btn-primary">Lưu</button></div>
      </form>
    </div>
  </div>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
<?php if (is_admin()): ?>
  <script>
    const modal = new bootstrap.Modal('#fm'),
      f = document.getElementById('form'),
      totalEl = document.getElementById('total');
    const CSRF = <?= json_encode(csrf_token()) ?>;
    const El = k => f.elements[k];

    // Tính tiền tự động bằng AJAX
    function recalc() {
      const p = new URLSearchParams({
        action: 'calc'
      });
      ['room_price', 'electric_kwh', 'electric_price', 'water_m3', 'water_price', 'other_fee'].forEach(k => p.append(k, El(k).value || 0));
      fetch('ajax.php', {
        method: 'POST',
        body: p
      }).then(r => r.json()).then(j => totalEl.textContent = j.text);
    }
    f.querySelectorAll('.calc').forEach(i => i.addEventListener('input', recalc));
    El('contract_id').addEventListener('change', function() {
      const o = this.selectedOptions[0];
      El('room_price').value = o && o.dataset.price ? o.dataset.price : 0;
      recalc();
    });

    function openForm(row) {
      f.reset();
      document.getElementById('mtitle').textContent = row ? 'Sửa hóa đơn' : 'Thêm hóa đơn';
      El('id').value = row ? row.id : '';
      if (row) {
        ['contract_id', 'month', 'room_price', 'electric_kwh', 'electric_price', 'water_m3', 'water_price', 'other_fee'].forEach(k => El(k).value = row[k]);
      } else {
        El('electric_price').value = 3500;
        El('water_price').value = 20000;
        El('electric_kwh').value = 0;
        El('water_m3').value = 0;
        El('other_fee').value = 0;
        El('room_price').value = 0;
      }
      recalc();
      modal.show();
    }
    document.getElementById('btnAdd').onclick = () => openForm(null);
    document.querySelectorAll('.btn-edit').forEach(b => b.onclick = () => openForm(JSON.parse(b.dataset.row)));

    // Xác nhận thanh toán bằng AJAX
    document.querySelectorAll('.btn-pay').forEach(b => b.onclick = () => {
      if (!confirm('Xác nhận hóa đơn này đã thanh toán?')) return;
      const p = new URLSearchParams({
        action: 'pay',
        id: b.dataset.id,
        csrf: CSRF
      });
      fetch('ajax.php', {
        method: 'POST',
        body: p
      }).then(r => r.json()).then(j => {
        if (j.ok) {
          b.closest('tr').querySelector('.st').innerHTML = '<span class="badge bg-success">Đã thanh toán</span>';
          b.remove();
        } else alert('Không thực hiện được');
      }).catch(() => alert('Không thực hiện được'));
    });
  </script>
<?php endif; ?>
</body>

</html>