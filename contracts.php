<?php
require_once 'config.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  require_admin();
  $act = $_POST['action'] ?? '';
  try {
    if ($act === 'save') {
      $id = (int)($_POST['id'] ?? 0);
      $room = (int)$_POST['room_id'];
      $tenant = (int)$_POST['tenant_id'];
      $start = $_POST['start_date'] ?? '';
      $end = $_POST['end_date'] ?? '';
      $deposit = max(0, (float)($_POST['deposit'] ?? 0));
      $old = null;
      if ($id) {
        $s = $pdo->prepare('SELECT * FROM contracts WHERE id=?');
        $s->execute([$id]);
        $old = $s->fetch();
      }
      $err = '';
      if (!$room || !$tenant || !$start || !$end) $err = 'Vui lòng nhập đầy đủ thông tin';
      elseif ($end <= $start) $err = 'Ngày kết thúc phải sau ngày bắt đầu';
      elseif (!$old || $old['status'] === 'active') {          // hợp đồng đang hiệu lực: kiểm tra sức chứa & trùng người thuê
        $s = $pdo->prepare("SELECT capacity FROM rooms WHERE id=?");
        $s->execute([$room]);
        $cap = (int)$s->fetchColumn();
        $s = $pdo->prepare("SELECT COUNT(*) FROM contracts WHERE room_id=? AND status='active' AND id<>?");
        $s->execute([$room, $id]);
        if ((int)$s->fetchColumn() >= $cap) $err = 'Phòng đã đủ số người tối đa';
        $s = $pdo->prepare("SELECT COUNT(*) FROM contracts WHERE tenant_id=? AND status='active' AND id<>?");
        $s->execute([$tenant, $id]);
        if (!$err && (int)$s->fetchColumn() > 0) $err = 'Người thuê này đang có hợp đồng hiệu lực';
      }
      if ($err) {
        flash($err, 'danger');
      } elseif ($id) {
        $pdo->prepare('UPDATE contracts SET room_id=?, tenant_id=?, start_date=?, end_date=?, deposit=? WHERE id=?')->execute([$room, $tenant, $start, $end, $deposit, $id]);
        flash('Đã cập nhật hợp đồng');
      } else {
        $pdo->prepare("INSERT INTO contracts (room_id,tenant_id,start_date,end_date,deposit,status) VALUES (?,?,?,?,?,'active')")->execute([$room, $tenant, $start, $end, $deposit]);
        flash('Đã thêm hợp đồng');
      }
    } elseif ($act === 'end') {
      $pdo->prepare("UPDATE contracts SET status='ended' WHERE id=?")->execute([(int)$_POST['id']]);
      flash('Đã kết thúc hợp đồng');
    } elseif ($act === 'delete') {
      $pdo->prepare('DELETE FROM contracts WHERE id=?')->execute([(int)$_POST['id']]);
      flash('Đã xóa hợp đồng (kèm hóa đơn liên quan)');
    }
  } catch (PDOException $ex) {
    flash('Lỗi CSDL', 'danger');
  }
  header('Location: contracts.php');
  exit;
}

$list = $pdo->query("SELECT c.*, r.room_code, t.full_name, DATEDIFF(c.end_date, CURDATE()) AS days_left
    FROM contracts c JOIN rooms r ON r.id=c.room_id JOIN tenants t ON t.id=c.tenant_id
    ORDER BY c.status ASC, c.end_date ASC")->fetchAll();
$rooms   = $pdo->query('SELECT id, room_code, type FROM rooms ORDER BY room_code')->fetchAll();
$tenants = $pdo->query('SELECT id, full_name FROM tenants ORDER BY full_name')->fetchAll();

require 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="mb-0">Quản lý hợp đồng</h4>
  <?php if (is_admin()): ?><button id="btnAdd" class="btn btn-primary">+ Thêm hợp đồng</button><?php endif; ?>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>#</th>
          <th>Phòng</th>
          <th>Người thuê</th>
          <th>Bắt đầu</th>
          <th>Kết thúc</th>
          <th>Tiền cọc</th>
          <th>Trạng thái</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$list): ?><tr>
            <td colspan="8" class="text-center text-muted">Chưa có hợp đồng</td>
          </tr><?php endif; ?>
        <?php foreach ($list as $c): ?>
          <tr>
            <td><?= $c['id'] ?></td>
            <td><strong><?= e($c['room_code']) ?></strong></td>
            <td><?= e($c['full_name']) ?></td>
            <td><?= date('d/m/Y', strtotime($c['start_date'])) ?></td>
            <td><?= date('d/m/Y', strtotime($c['end_date'])) ?></td>
            <td><?= money($c['deposit']) ?></td>
            <td>
              <?php if ($c['status'] === 'ended'): ?><span class="badge bg-secondary">Đã kết thúc</span>
              <?php elseif ($c['days_left'] < 0): ?><span class="badge bg-danger">Quá hạn</span>
              <?php elseif ($c['days_left'] <= 30): ?><span class="badge bg-warning text-dark">Sắp hết hạn (<?= $c['days_left'] ?> ngày)</span>
              <?php else: ?><span class="badge bg-success">Đang hiệu lực</span><?php endif; ?>
            </td>
            <td class="text-end text-nowrap">
              <a class="btn btn-sm btn-outline-secondary" target="_blank" href="contract_view.php?id=<?= $c['id'] ?>">Xem</a>
              <?php if (is_admin()): ?>
                <button class="btn btn-sm btn-outline-primary btn-edit" data-row="<?= e(json_encode($c)) ?>">Sửa</button>
                <?php if ($c['status'] === 'active'): ?>
                  <form method="post" class="d-inline" onsubmit="return confirm('Kết thúc hợp đồng này?')">
                    <?= csrf_field() ?><input type="hidden" name="action" value="end"><input type="hidden" name="id" value="<?= $c['id'] ?>">
                    <button class="btn btn-sm btn-outline-warning">Kết thúc</button>
                  </form>
                <?php endif; ?>
                <form method="post" class="d-inline" onsubmit="return confirm('Xóa hợp đồng và các hóa đơn liên quan?')">
                  <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $c['id'] ?>">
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
          <div class="mb-2"><label class="form-label">Phòng</label><select name="room_id" class="form-select" required>
              <option value="">-- Chọn phòng --</option>
              <?php foreach ($rooms as $r): ?><option value="<?= $r['id'] ?>"><?= e($r['room_code']) ?> (<?= e($r['type']) ?>)</option><?php endforeach; ?>
            </select></div>
          <div class="mb-2"><label class="form-label">Người thuê</label><select name="tenant_id" class="form-select" required>
              <option value="">-- Chọn người thuê --</option>
              <?php foreach ($tenants as $t): ?><option value="<?= $t['id'] ?>"><?= e($t['full_name']) ?></option><?php endforeach; ?>
            </select></div>
          <div class="row mb-2">
            <div class="col"><label class="form-label">Ngày bắt đầu</label><input type="date" name="start_date" class="form-control" required></div>
            <div class="col"><label class="form-label">Ngày kết thúc</label><input type="date" name="end_date" class="form-control" required></div>
          </div>
          <div><label class="form-label">Tiền cọc (đ)</label><input type="number" name="deposit" min="0" value="0" class="form-control"></div>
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
      f = document.getElementById('form');

    function openForm(row) {
      f.reset();
      document.getElementById('mtitle').textContent = row ? 'Sửa hợp đồng' : 'Thêm hợp đồng';
      f.elements['id'].value = row ? row.id : '';
      if (row)['room_id', 'tenant_id', 'start_date', 'end_date', 'deposit'].forEach(k => f.elements[k].value = row[k]);
      modal.show();
    }
    document.getElementById('btnAdd').onclick = () => openForm(null);
    document.querySelectorAll('.btn-edit').forEach(b => b.onclick = () => openForm(JSON.parse(b.dataset.row)));
  </script>
<?php endif; ?>
</body>

</html>