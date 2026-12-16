<?php
require_once 'config.php';
require_login();
require_once 'includes/rows.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  require_admin();
  $act = $_POST['action'] ?? '';
  try {
    if ($act === 'save') {
      $id   = (int)($_POST['id'] ?? 0);
      $code = trim($_POST['room_code'] ?? '');
      $type = in_array($_POST['type'] ?? '', ['Nhà trọ', 'KTX', 'Hotel']) ? $_POST['type'] : 'Nhà trọ';
      $d = [$code, $type, max(0, (float)$_POST['price']), max(1, (int)$_POST['capacity']), trim($_POST['note'] ?? '')];
      if ($code === '') {
        flash('Mã phòng không được để trống', 'danger');
      } elseif ($id) {
        $pdo->prepare('UPDATE rooms SET room_code=?, type=?, price=?, capacity=?, note=? WHERE id=?')->execute([...$d, $id]);
        flash('Đã cập nhật phòng');
      } else {
        $pdo->prepare('INSERT INTO rooms (room_code,type,price,capacity,note) VALUES (?,?,?,?,?)')->execute($d);
        flash('Đã thêm phòng');
      }
    } elseif ($act === 'delete') {
      $pdo->prepare('DELETE FROM rooms WHERE id=?')->execute([(int)$_POST['id']]);
      flash('Đã xóa phòng');
    }
  } catch (PDOException $ex) {
    flash($ex->getCode() == '23000' ? 'Không thực hiện được: mã phòng bị trùng hoặc phòng đã có hợp đồng' : 'Lỗi CSDL', 'danger');
  }
  header('Location: rooms.php');
  exit;
}

require 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="mb-0">Quản lý phòng</h4>
  <?php if (is_admin()): ?><button id="btnAdd" class="btn btn-primary">+ Thêm phòng</button><?php endif; ?>
</div>

<div class="row g-2 mb-3">
  <div class="col-md-6"><input id="q" class="form-control" placeholder="Tìm theo mã phòng / loại..."></div>
  <div class="col-md-3"><select id="status" class="form-select">
      <option value="">Tất cả trạng thái</option>
      <option value="empty">Trống</option>
      <option value="occupied">Đã thuê</option>
    </select></div>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Mã phòng</th>
          <th>Loại</th>
          <th>Giá</th>
          <th>Số người / Sức chứa</th>
          <th>Trạng thái</th>
          <th></th>
        </tr>
      </thead>
      <tbody id="tbody"><?php room_rows($pdo); ?></tbody>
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
          <div class="mb-2"><label class="form-label">Mã phòng</label><input name="room_code" class="form-control" required></div>
          <div class="mb-2"><label class="form-label">Loại</label><select name="type" class="form-select">
              <option>Nhà trọ</option>
              <option>KTX</option>
              <option>Hotel</option>
            </select></div>
          <div class="row">
            <div class="col"><label class="form-label">Giá (đ)</label><input type="number" name="price" min="0" class="form-control" required></div>
            <div class="col"><label class="form-label">Sức chứa</label><input type="number" name="capacity" min="1" value="1" class="form-control" required></div>
          </div>
          <div class="mt-2"><label class="form-label">Ghi chú</label><input name="note" class="form-control"></div>
        </div>
        <div class="modal-footer"><button class="btn btn-primary">Lưu</button></div>
      </form>
    </div>
  </div>
<?php endif; ?>

<?php require 'includes/footer.php'; ?>
<script>
  const tbody = document.getElementById('tbody'),
    q = document.getElementById('q'),
    st = document.getElementById('status');
  let timer;

  function load() {
    fetch('ajax.php?action=rooms&q=' + encodeURIComponent(q.value) + '&status=' + st.value)
      .then(r => r.text()).then(h => tbody.innerHTML = h);
  }
  q.addEventListener('input', () => {
    clearTimeout(timer);
    timer = setTimeout(load, 250);
  });
  st.addEventListener('change', load);

  <?php if (is_admin()): ?>
    const modal = new bootstrap.Modal('#fm'),
      f = document.getElementById('form');

    function openForm(row) {
      f.reset();
      document.getElementById('mtitle').textContent = row ? 'Sửa phòng' : 'Thêm phòng';
      f.elements['id'].value = row ? row.id : '';
      if (row)['room_code', 'type', 'price', 'capacity', 'note'].forEach(k => f.elements[k].value = row[k]);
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