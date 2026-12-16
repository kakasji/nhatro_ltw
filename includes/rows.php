<?php
// Các hàm sinh <tr> dùng chung cho trang chính và AJAX (live search / filter)

function room_badge($cur, $cap) {
    if ($cur == 0)       return '<span class="badge bg-success">Trống</span>';
    if ($cur >= $cap)    return '<span class="badge bg-danger">Đã đầy</span>';
    return '<span class="badge bg-warning text-dark">Đã thuê</span>';
}

function room_rows($pdo, $q = '', $st = '') {
    $w = $st === 'empty' ? 'WHERE cur=0' : ($st === 'occupied' ? 'WHERE cur>0' : '');
    $s = $pdo->prepare("SELECT * FROM (
            SELECT r.*, (SELECT COUNT(*) FROM contracts c WHERE c.room_id=r.id AND c.status='active') AS cur
            FROM rooms r WHERE r.room_code LIKE ? OR r.type LIKE ?) x $w ORDER BY room_code");
    $s->execute(["%$q%", "%$q%"]);
    $rows = $s->fetchAll();
    if (!$rows) { echo '<tr><td colspan="6" class="text-center text-muted">Không có dữ liệu</td></tr>'; return; }
    foreach ($rows as $r) { ?>
      <tr>
        <td><strong><?= e($r['room_code']) ?></strong></td>
        <td><?= e($r['type']) ?></td>
        <td><?= money($r['price']) ?></td>
        <td><?= (int)$r['cur'] ?> / <?= (int)$r['capacity'] ?></td>
        <td><?= room_badge($r['cur'], $r['capacity']) ?></td>
        <td class="text-end text-nowrap">
          <?php if (is_admin()): ?>
            <button class="btn btn-sm btn-outline-primary btn-edit" data-row="<?= e(json_encode($r)) ?>">Sửa</button>
            <form method="post" class="d-inline" onsubmit="return confirm('Xóa phòng này?')">
              <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>">
              <button class="btn btn-sm btn-outline-danger">Xóa</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php }
}

function tenant_rows($pdo, $q = '') {
    $s = $pdo->prepare("SELECT t.*, (SELECT r.room_code FROM contracts c JOIN rooms r ON r.id=c.room_id
            WHERE c.tenant_id=t.id AND c.status='active' LIMIT 1) AS room_code
        FROM tenants t WHERE t.full_name LIKE ? OR t.phone LIKE ? OR t.id_card LIKE ? ORDER BY t.id DESC");
    $s->execute(["%$q%", "%$q%", "%$q%"]);
    $rows = $s->fetchAll();
    if (!$rows) { echo '<tr><td colspan="6" class="text-center text-muted">Không có dữ liệu</td></tr>'; return; }
    foreach ($rows as $t) { ?>
      <tr>
        <td><strong><?= e($t['full_name']) ?></strong></td>
        <td><?= e($t['phone']) ?></td>
        <td><?= e($t['id_card']) ?></td>
        <td><?= e($t['address']) ?></td>
        <td><?= $t['room_code'] ? '<span class="badge bg-info text-dark">' . e($t['room_code']) . '</span>' : '<span class="text-muted">—</span>' ?></td>
        <td class="text-end text-nowrap">
          <?php if (is_admin()): ?>
            <button class="btn btn-sm btn-outline-primary btn-edit" data-row="<?= e(json_encode($t)) ?>">Sửa</button>
            <form method="post" class="d-inline" onsubmit="return confirm('Xóa người thuê này?')">
              <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $t['id'] ?>">
              <button class="btn btn-sm btn-outline-danger">Xóa</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php }
}
