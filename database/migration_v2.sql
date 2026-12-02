-- Migrasi dari versi lama ke versi 2 (jalankan SEKALI pada database yang sudah ada).
-- Pilih database webpku1 di phpMyAdmin terlebih dahulu, lalu impor file ini.
ALTER TABLE overtime_requests
  ADD COLUMN catatan_penolakan TEXT NULL AFTER keputusan_at,
  ADD COLUMN notif_dibaca TINYINT(1) NOT NULL DEFAULT 0 AFTER catatan_penolakan;
-- keputusan lama dianggap sudah dibaca agar tidak muncul sebagai notifikasi baru
UPDATE overtime_requests SET notif_dibaca = 1;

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
