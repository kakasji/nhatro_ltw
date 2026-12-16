-- Cơ sở dữ liệu quản lý nhà trọ / KTX / Hotel
CREATE DATABASE IF NOT EXISTS nhatro CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE nhatro;

DROP TABLE IF EXISTS invoices, contracts, tenants, rooms, users;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  fullname VARCHAR(100) NOT NULL,
  role ENUM('admin','guest') NOT NULL DEFAULT 'guest'
);

CREATE TABLE rooms (
  id INT AUTO_INCREMENT PRIMARY KEY,
  room_code VARCHAR(20) NOT NULL UNIQUE,
  type ENUM('Nhà trọ','KTX','Hotel') NOT NULL DEFAULT 'Nhà trọ',
  price DECIMAL(12,0) NOT NULL DEFAULT 0,
  capacity INT NOT NULL DEFAULT 1,
  note VARCHAR(255) DEFAULT ''
);

CREATE TABLE tenants (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  phone VARCHAR(20) DEFAULT '',
  id_card VARCHAR(20) DEFAULT '',
  address VARCHAR(255) DEFAULT '',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE contracts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  room_id INT NOT NULL,
  tenant_id INT NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  deposit DECIMAL(12,0) NOT NULL DEFAULT 0,
  status ENUM('active','ended') NOT NULL DEFAULT 'active',
  FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE RESTRICT,
  FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE RESTRICT
);

CREATE TABLE invoices (
  id INT AUTO_INCREMENT PRIMARY KEY,
  contract_id INT NOT NULL,
  month CHAR(7) NOT NULL,                 -- dạng YYYY-MM
  room_price DECIMAL(12,0) NOT NULL DEFAULT 0,
  electric_kwh DECIMAL(10,1) NOT NULL DEFAULT 0,
  electric_price DECIMAL(10,0) NOT NULL DEFAULT 3500,
  water_m3 DECIMAL(10,1) NOT NULL DEFAULT 0,
  water_price DECIMAL(10,0) NOT NULL DEFAULT 20000,
  other_fee DECIMAL(12,0) NOT NULL DEFAULT 0,
  total DECIMAL(12,0) NOT NULL DEFAULT 0,
  status ENUM('unpaid','paid') NOT NULL DEFAULT 'unpaid',
  paid_at DATETIME NULL,
  UNIQUE KEY uq_contract_month (contract_id, month),
  FOREIGN KEY (contract_id) REFERENCES contracts(id) ON DELETE CASCADE
);

-- Dữ liệu mẫu (tài khoản đăng nhập tạo bằng setup.php)
INSERT INTO rooms (room_code,type,price,capacity,note) VALUES
('P101','Nhà trọ',1500000,2,'Tầng 1'),
('P102','Nhà trọ',1800000,3,'Tầng 1, có ban công'),
('P201','Nhà trọ',2000000,2,'Tầng 2'),
('K01','KTX',500000,6,'Phòng 6 giường'),
('H301','Hotel',350000,2,'Giá theo ngày'),
('H302','Hotel',350000,2,'');

INSERT INTO tenants (full_name,phone,id_card,address) VALUES
('Nguyễn Văn An','0901234567','001201000001','Hà Nội'),
('Trần Thị Bình','0912345678','001201000002','Nam Định'),
('Lê Hoàng Cường','0923456789','001201000003','Hải Phòng'),
('Phạm Minh Dũng','0934567890','001201000004','Thái Bình');

INSERT INTO contracts (room_id,tenant_id,start_date,end_date,deposit,status) VALUES
(1,1,DATE_SUB(CURDATE(),INTERVAL 5 MONTH),DATE_ADD(CURDATE(),INTERVAL 7 MONTH),1500000,'active'),
(2,2,DATE_SUB(CURDATE(),INTERVAL 3 MONTH),DATE_ADD(CURDATE(),INTERVAL 20 DAY),1800000,'active'),
(4,3,DATE_SUB(CURDATE(),INTERVAL 2 MONTH),DATE_ADD(CURDATE(),INTERVAL 10 MONTH),500000,'active');

INSERT INTO invoices (contract_id,month,room_price,electric_kwh,electric_price,water_m3,water_price,other_fee,total,status,paid_at) VALUES
(1,DATE_FORMAT(DATE_SUB(CURDATE(),INTERVAL 2 MONTH),'%Y-%m'),1500000,100,3500,5,20000,50000,2000000,'paid',NOW()),
(1,DATE_FORMAT(DATE_SUB(CURDATE(),INTERVAL 1 MONTH),'%Y-%m'),1500000,80,3500,4,20000,50000,1910000,'paid',NOW()),
(1,DATE_FORMAT(CURDATE(),'%Y-%m'),1500000,90,3500,5,20000,50000,1965000,'unpaid',NULL),
(2,DATE_FORMAT(DATE_SUB(CURDATE(),INTERVAL 1 MONTH),'%Y-%m'),1800000,120,3500,6,20000,50000,2390000,'paid',NOW()),
(2,DATE_FORMAT(CURDATE(),'%Y-%m'),1800000,110,3500,6,20000,50000,2355000,'paid',NOW()),
(3,DATE_FORMAT(CURDATE(),'%Y-%m'),500000,40,3500,3,20000,0,700000,'unpaid',NULL);
