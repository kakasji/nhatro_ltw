<?php
require_once 'config.php';
require_login();
require_once 'includes/rows.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  require_admin();
  $act = $_POST['action'] ?? '';
  try {
    if ($act === 'save') {
      $id = (int)($_POST['id'] ?? 0);
      $d = [trim($_POST['full_name'] ?? ''), trim($_POST['phone'] ?? ''), trim($_POST['id_card'] ?? ''), trim($_POST['address'] ?? '')];
      if ($d[0] === '') {
        flash('Họ tên không được để trống', 'danger');
      } elseif ($id) {
        $pdo->prepare('UPDATE tenants SET full_name=?, phone=?, id_card=?, address=? WHERE id=?')->execute([...$d, $id]);
        flash('Đã cập nhật người thuê');
      } else {
        $pdo->prepare('INSERT INTO tenants (full_name,phone,id_card,address) VALUES (?,?,?,?)')->execute($d);
        flash('Đã thêm người thuê');
      }
    } elseif ($act === 'delete') {
      $pdo->prepare('DELETE FROM tenants WHERE id=?')->execute([(int)$_POST['id']]);
      flash('Đã xóa người thuê');
    }
  } catch (PDOException $ex) {
    flash($ex->getCode() == '23000' ? 'Không thể xóa: người thuê đã có hợp đồng' : 'Lỗi CSDL', 'danger');
  }
  header('Location: tenants.php');
  exit;
}

require 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="mb-0">Quản lý người thuê</h4>
  <?php if (is_admin()): ?><button id="btnAdd" class="btn btn-primary">+ Thêm người thuê</button><?php endif; ?>
</div>
<input id="q" class="form-control mb-3" placeholder="Tìm theo tên / SĐT / CCCD...">

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Họ tên</th>
          <th>SĐT</th>
          <th>CCCD</th>
          <th>Quê quán / Địa chỉ</th>
          <th>Phòng đang thuê</th>
          <th></th>
        </tr>
      </thead>
      <tbody id="tbody"><?php tenant_rows($pdo); ?></tbody>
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
          <div class="mb-2"><label class="form-label">Họ tên</label><input name="full_name" class="form-control" required></div>
          <div class="mb-2"><label class="form-label">Số điện thoại</label><input name="phone" class="form-control"></div>
          <div class="mb-2"><label class="form-label">CCCD</label><input name="id_card" class="form-control"></div>
          <div class="mb-2"><label class="form-label">Địa chỉ</label><input name="address" class="form-control"></div>
        </div>
        <div class="modal-footer"><button class="btn btn-primary">Lưu</button></div>
      </form>
    </div>
  </div>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
<script>
  const tbody = document.getElementById('tbody'),
    q = document.getElementById('q');
  let timer;
  q.addEventListener('input', () => {
    clearTimeout(timer);
    timer = setTimeout(() => fetch('ajax.php?action=tenants&q=' + encodeURIComponent(q.value))
      .then(r => r.text()).then(h => tbody.innerHTML = h), 250);
  });

  <?php if (is_admin()): ?>
    const modal = new bootstrap.Modal('#fm'),
      f = document.getElementById('form');

    function openForm(row) {
      f.reset();
      document.getElementById('mtitle').textContent = row ? 'Sửa người thuê' : 'Thêm người thuê';
      f.elements['id'].value = row ? row.id : '';
      if (row)['full_name', 'phone', 'id_card', 'address'].forEach(k => f.elements[k].value = row[k]);
      modal.show();
    }
    document.getElementById('btnAdd').onclick = () => openForm(null);
    tbody.addEventListener('click', e => {
      const b = e.target.closest('.btn-edit');
      if (b) openForm(JSON.parse(b.dataset.row));
    });
  <?php endif; ?>
</script>
</body>

</html>