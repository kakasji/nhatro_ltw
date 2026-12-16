<?php
require_once 'config.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (isset($_POST['guest'])) {                       // vào xem với tư cách khách
    session_regenerate_id(true);
    $_SESSION = ['role' => 'guest', 'name' => 'Khách'];
    header('Location: index.php');
    exit;
  }
  $s = $pdo->prepare('SELECT * FROM users WHERE username=?');
  $s->execute([trim($_POST['username'] ?? '')]);
  $u = $s->fetch();
  if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
    session_regenerate_id(true);
    $_SESSION = ['role' => $u['role'], 'name' => $u['fullname'], 'uid' => $u['id']];
    header('Location: index.php');
    exit;
  }
  $error = 'Sai tên đăng nhập hoặc mật khẩu';
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Đăng nhập</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light d-flex align-items-center" style="min-height:100vh">
  <div class="container" style="max-width:400px">
    <div class="card shadow-sm">
      <div class="card-body p-4">
        <h4 class="text-center mb-3">🏠 Quản lý nhà trọ</h4>
        <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>
        <form method="post">
          <div class="mb-3"><label class="form-label">Tên đăng nhập</label><input name="username" class="form-control" required autofocus></div>
          <div class="mb-3"><label class="form-label">Mật khẩu</label><input type="password" name="password" class="form-control" required></div>
          <button class="btn btn-primary w-100">Đăng nhập</button>
        </form>
        <form method="post" class="mt-2"><button name="guest" value="1" class="btn btn-outline-secondary w-100">Vào xem với tư cách khách</button></form>
      </div>
    </div>
  </div>
</body>

</html>