-- Database seed for the XAMPP customer management demo.
-- Demo admin credentials: username `admin`, password `admin123`.
-- The password is stored below only as a bcrypt hash for PHP password_verify().

CREATE DATABASE IF NOT EXISTS quan_ly_khach_hang
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE quan_ly_khach_hang;

DROP TABLE IF EXISTS admin_remember_tokens;
DROP TABLE IF EXISTS customers;
DROP TABLE IF EXISTS admins;

CREATE TABLE admins (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(50) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  ho_ten VARCHAR(100) NOT NULL,
  previous_login_at DATETIME NULL DEFAULT NULL,
  last_login_at DATETIME NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admins_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE admin_remember_tokens (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  admin_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_used_at DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admin_remember_tokens_hash (token_hash),
  KEY idx_admin_remember_tokens_admin_id (admin_id),
  KEY idx_admin_remember_tokens_expires_at (expires_at),
  CONSTRAINT fk_admin_remember_tokens_admin
    FOREIGN KEY (admin_id) REFERENCES admins (id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE customers (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ho_ten VARCHAR(150) NOT NULL,
  email VARCHAR(150) NOT NULL,
  so_dien_thoai VARCHAR(20) NOT NULL,
  dia_chi VARCHAR(255) NOT NULL,
  ngay_tao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_customers_email (email),
  KEY idx_customers_ho_ten (ho_ten)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO admins (username, password_hash, ho_ten) VALUES
  ('admin', '$2b$10$zSaG8qwOujqUBFuKrxmsIuvuk766xq0p1PmdBwdxMYWixWRtpI.8e', 'Quản trị viên');

INSERT INTO customers (ho_ten, email, so_dien_thoai, dia_chi) VALUES
  ('Nguyễn Văn An', 'an.nguyen@example.com', '0901234567', '12 Nguyễn Huệ, Quận 1, TP. Hồ Chí Minh'),
  ('Trần Thị Bình', 'binh.tran@example.com', '0912345678', '45 Lê Lợi, Quận 3, TP. Hồ Chí Minh'),
  ('Lê Minh Cường', 'cuong.le@example.com', '0923456789', '78 Trần Phú, Hải Châu, Đà Nẵng'),
  ('Phạm Thu Dung', 'dung.pham@example.com', '0934567890', '23 Hàng Bài, Hoàn Kiếm, Hà Nội'),
  ('Hoàng Quốc Huy', 'huy.hoang@example.com', '0945678901', '56 Nguyễn Trãi, Thanh Xuân, Hà Nội'),
  ('Vũ Thị Lan', 'lan.vu@example.com', '0956789012', '89 Điện Biên Phủ, Bình Thạnh, TP. Hồ Chí Minh'),
  ('Đặng Anh Minh', 'minh.dang@example.com', '0967890123', '34 Bạch Đằng, Hải Châu, Đà Nẵng'),
  ('Bùi Ngọc Mai', 'mai.bui@example.com', '0978901234', '67 Lý Thường Kiệt, Tân Bình, TP. Hồ Chí Minh'),
  ('Đỗ Thành Nam', 'nam.do@example.com', '0989012345', '90 Trần Hưng Đạo, Ninh Kiều, Cần Thơ'),
  ('Phan Mỹ Linh', 'linh.phan@example.com', '0990123456', '11 Phan Đình Phùng, Ba Đình, Hà Nội');
