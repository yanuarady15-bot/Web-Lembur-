<?php
require_once __DIR__ . '/../config/database.php';

class User
{
    public static function findByUsername(string $u): ?array {
        $st = db()->prepare('SELECT u.*, r.role_name FROM users u JOIN roles r ON r.role_id=u.role_id WHERE u.username=?');
        $st->execute([$u]); return $st->fetch() ?: null;
    }
    public static function all(): array {
        return db()->query('SELECT u.*, r.role_name, d.department_name FROM users u
            JOIN roles r ON r.role_id=u.role_id LEFT JOIN departments d ON d.department_id=u.department_id
            ORDER BY u.user_id')->fetchAll();
    }
    public static function roles(): array { return db()->query('SELECT * FROM roles ORDER BY role_id')->fetchAll(); }
    public static function departments(): array { return db()->query('SELECT * FROM departments ORDER BY department_name')->fetchAll(); }

    public static function create(array $d): void {
        $st = db()->prepare('INSERT INTO users (nik,nama_lengkap,username,password,role_id,department_id,jabatan,status)
            VALUES (?,?,?,?,?,?,?,"aktif")');
        $st->execute([$d['nik'] ?: null, $d['nama_lengkap'], $d['username'],
            password_hash($d['password'], PASSWORD_DEFAULT), (int)$d['role_id'],
            $d['department_id'] ?: null, $d['jabatan'] ?: null]);
    }
    public static function find(int $id): ?array {
        $st = db()->prepare('SELECT * FROM users WHERE user_id=?'); $st->execute([$id]); return $st->fetch() ?: null;
    }
    /** Ubah data akun. Password hanya diganti bila diisi. */
    public static function update(int $id, array $d): void {
        $sql = 'UPDATE users SET nik=?, nama_lengkap=?, username=?, role_id=?, department_id=?, jabatan=?';
        $p = [$d['nik'] ?: null, $d['nama_lengkap'], $d['username'], (int)$d['role_id'], $d['department_id'] ?: null, $d['jabatan'] ?: null];
        if (!empty($d['password'])) { $sql .= ', password=?'; $p[] = password_hash($d['password'], PASSWORD_DEFAULT); }
        $p[] = $id;
        db()->prepare($sql . ' WHERE user_id=?')->execute($p);
    }
    public static function delete(int $id): void { db()->prepare('DELETE FROM users WHERE user_id=?')->execute([$id]); }
    public static function renameDepartment(int $id, string $name): void {
        db()->prepare('UPDATE departments SET department_name=? WHERE department_id=?')->execute([$name, $id]);
    }
    public static function toggleStatus(int $id): void {
        db()->prepare('UPDATE users SET status = IF(status="aktif","blokir","aktif") WHERE user_id=?')->execute([$id]);
    }
    public static function addDepartment(string $name): void {
        db()->prepare('INSERT INTO departments (department_name) VALUES (?)')->execute([$name]);
    }
    public static function deleteDepartment(int $id): void {
        db()->prepare('DELETE FROM departments WHERE department_id=?')->execute([$id]);
    }
    public static function departmentUsage(): array {
        return db()->query('SELECT d.department_id,d.department_name,
            (SELECT COUNT(*) FROM employees e WHERE e.department_id=d.department_id) AS jml_karyawan
            FROM departments d ORDER BY d.department_name')->fetchAll();
    }
}
