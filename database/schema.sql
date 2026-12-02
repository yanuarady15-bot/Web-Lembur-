-- WebPKU1 - Skema MySQL
CREATE DATABASE IF NOT EXISTS webpku1 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE webpku1;

CREATE TABLE IF NOT EXISTS roles (
  role_id INT AUTO_INCREMENT PRIMARY KEY,
  role_name VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS departments (
  department_id INT AUTO_INCREMENT PRIMARY KEY,
  department_name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS employees (
  employee_id INT AUTO_INCREMENT PRIMARY KEY,
  nik VARCHAR(30) NOT NULL UNIQUE,
  nama_lengkap VARCHAR(150) NOT NULL,
  department_id INT NULL,
  jabatan VARCHAR(120) NULL,
  gaji_pokok DECIMAL(14,2) NOT NULL DEFAULT 0,      -- basis upah lembur (dari file payroll)
  tunjangan_tetap DECIMAL(14,2) NOT NULL DEFAULT 0, -- basis upah lembur (dari file payroll)
  FOREIGN KEY (department_id) REFERENCES departments(department_id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  nik VARCHAR(30) NULL,
  nama_lengkap VARCHAR(150) NOT NULL,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role_id INT NOT NULL,
  department_id INT NULL,
  jabatan VARCHAR(120) NULL,
  status ENUM('aktif','blokir') NOT NULL DEFAULT 'aktif',
  FOREIGN KEY (role_id) REFERENCES roles(role_id),
  FOREIGN KEY (department_id) REFERENCES departments(department_id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS overtime_requests (
  request_id INT AUTO_INCREMENT PRIMARY KEY,
  nomor_pengajuan VARCHAR(40) NOT NULL UNIQUE,
  department_id INT NULL,
  tanggal_lembur DATE NOT NULL,
  jenis_hari ENUM('HK','HL') NOT NULL DEFAULT 'HK',  -- Hari Kerja / Hari Libur
  jam_mulai TIME NOT NULL,
  jam_selesai TIME NOT NULL,
  alasan TEXT NOT NULL,
  manager_id INT NOT NULL,
  status ENUM('Menunggu','Disetujui','Ditolak') NOT NULL DEFAULT 'Menunggu',
  keputusan_oleh INT NULL,
  keputusan_at DATETIME NULL,
  catatan_penolakan TEXT NULL,                       -- alasan DirOps saat menolak
  notif_dibaca TINYINT(1) NOT NULL DEFAULT 0,        -- notifikasi keputusan untuk Manager
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_status (status), INDEX idx_tgl (tanggal_lembur),
  FOREIGN KEY (department_id) REFERENCES departments(department_id) ON DELETE SET NULL,
  FOREIGN KEY (manager_id) REFERENCES users(user_id),
  FOREIGN KEY (keputusan_oleh) REFERENCES users(user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS overtime_employees (
  request_id INT NOT NULL,
  employee_id INT NOT NULL,
  PRIMARY KEY (request_id, employee_id),
  FOREIGN KEY (request_id) REFERENCES overtime_requests(request_id) ON DELETE CASCADE,
  FOREIGN KEY (employee_id) REFERENCES employees(employee_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS audit_logs (
  log_id BIGINT AUTO_INCREMENT PRIMARY KEY,
  waktu DATETIME NOT NULL,
  user_id INT NULL,
  username VARCHAR(50) NULL,
  role VARCHAR(50) NULL,
  aksi VARCHAR(40) NOT NULL,
  detail VARCHAR(500) NULL,
  ip VARCHAR(45) NULL,
  prev_hash CHAR(64) NOT NULL,
  hash CHAR(64) NOT NULL,
  INDEX idx_waktu (waktu), INDEX idx_aksi (aksi), INDEX idx_user (user_id)
) ENGINE=InnoDB;

INSERT IGNORE INTO roles (role_id, role_name) VALUES
 (1,'Super Admin'),(2,'Manager'),(3,'DirOps'),(4,'Staff HRD');
INSERT IGNORE INTO departments (department_name) VALUES
 ('Estate - Afdeling I'),('Estate - Afdeling II'),('Estate - Afdeling III'),('Estate - Kantor'),
 ('Mill'),('HR / CR / Security');
