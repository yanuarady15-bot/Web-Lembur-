-- OPSIONAL: membuat audit_logs benar-benar read-only di level database (UPDATE/DELETE ditolak).
-- Butuh hak TRIGGER; tidak tersedia di sebagian hosting gratis. Tanpa ini, rantai hash di aplikasi
-- tetap mendeteksi perubahan/penghapusan di tengah log.
-- Jalankan di tab SQL phpMyAdmin (database webpku1 terpilih).
DELIMITER $$
CREATE TRIGGER audit_logs_no_update BEFORE UPDATE ON audit_logs
FOR EACH ROW BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_logs bersifat read-only';
END$$
CREATE TRIGGER audit_logs_no_delete BEFORE DELETE ON audit_logs
FOR EACH ROW BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit_logs bersifat read-only';
END$$
DELIMITER ;
