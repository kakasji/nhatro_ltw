# Quản lý nhà trọ / KTX / Hotel (PHP + MySQL + Bootstrap 5)

## Cài đặt (XAMPP / Laragon / WAMP)
1. Copy thư mục `nhatro` vào `htdocs` (XAMPP) hoặc `www` (Laragon).
2. Mở phpMyAdmin → Import file `database.sql` (tự tạo CSDL `nhatro` + dữ liệu mẫu).
3. Sửa user/mật khẩu MySQL trong `config.php` nếu cần (mặc định root, không mật khẩu).
4. Mở `http://localhost/nhatro/setup.php` một lần để tạo tài khoản, rồi **xóa file setup.php**.
5. Vào `http://localhost/nhatro/login.php`.

## Tài khoản
| Vai trò | Tên đăng nhập | Mật khẩu | Quyền |
|---|---|---|---|
| Admin | admin | admin123 | Làm tất cả (thêm/sửa/xóa, thanh toán...) |
| Khách | guest | guest123 | Chỉ xem (hoặc bấm "Vào xem với tư cách khách") |

## Cấu trúc
- `database.sql` – 5 bảng: users, rooms, tenants, contracts, invoices
- `index.php` Dashboard + sơ đồ phòng + cảnh báo hợp đồng + biểu đồ doanh thu
- `rooms.php`, `tenants.php`, `contracts.php`, `invoices.php` – CRUD
- `ajax.php` – live search, lọc, tính tiền tự động, xác nhận thanh toán
- `invoice_print.php` – in / lưu PDF hóa đơn; `contract_view.php` – xem hợp đồng
