<?php
require_once 'config.php';
$stmt = $pdo->prepare("INSERT IGNORE INTO users (username, password, fullname, role) VALUES (?, ?, ?, ?)");
$stmt->execute(['admin', password_hash('admin123', PASSWORD_DEFAULT), 'Quản trị viên', 'admin']);
$stmt->execute(['guest', password_hash('guest123', PASSWORD_DEFAULT), 'Khách xem', 'guest']);
echo "Đã tạo tài khoản thành công! Hãy xóa file setup.php này.";
