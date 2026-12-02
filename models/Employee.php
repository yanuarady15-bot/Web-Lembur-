<?php
require_once __DIR__ . '/../config/database.php';

/** Data master karyawan (basis perhitungan upah lembur). */
class Employee
{
    /** Gaji "belum lengkap" = gaji pokok 0 -> upah lembur otomatis Rp 0. */
    public static function search(?string $q = null, ?int $dept = null, bool $incomplete = false): array {
        $w = []; $p = [];
        if ($q !== null && $q !== '') { $w[] = '(e.nama_lengkap LIKE ? OR e.nik LIKE ? OR e.jabatan LIKE ?)'; $like = '%' . $q . '%'; array_push($p, $like, $like, $like); }
        if ($dept)       { $w[] = 'e.department_id = ?'; $p[] = $dept; }
        if ($incomplete) { $w[] = 'e.gaji_pokok <= 0'; }
        $sql = 'SELECT e.*, d.department_name FROM employees e LEFT JOIN departments d ON d.department_id=e.department_id'
             . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY (e.gaji_pokok <= 0) DESC, e.nama_lengkap LIMIT 500';
        $st = db()->prepare($sql); $st->execute($p); return $st->fetchAll();
    }
    public static function find(int $id): ?array {
        $st = db()->prepare('SELECT e.*, d.department_name FROM employees e LEFT JOIN departments d ON d.department_id=e.department_id WHERE e.employee_id=?');
        $st->execute([$id]); return $st->fetch() ?: null;
    }
    public static function create(array $d): int {
        $pdo = db();
        $pdo->prepare('INSERT INTO employees (nik,nama_lengkap,department_id,jabatan,gaji_pokok,tunjangan_tetap) VALUES (?,?,?,?,?,?)')
            ->execute([$d['nik'], $d['nama_lengkap'], $d['department_id'] ?: null, $d['jabatan'] ?: null, $d['gaji_pokok'], $d['tunjangan_tetap']]);
        return (int)$pdo->lastInsertId();
    }
    public static function update(int $id, array $d): void {
        db()->prepare('UPDATE employees SET nik=?, nama_lengkap=?, department_id=?, jabatan=?, gaji_pokok=?, tunjangan_tetap=? WHERE employee_id=?')
            ->execute([$d['nik'], $d['nama_lengkap'], $d['department_id'] ?: null, $d['jabatan'] ?: null, $d['gaji_pokok'], $d['tunjangan_tetap'], $id]);
    }
    public static function countIncomplete(): int {
        try { return (int)db()->query('SELECT COUNT(*) FROM employees WHERE gaji_pokok <= 0')->fetchColumn(); }
        catch (Throwable $e) { return 0; }
    }
    public static function total(): int { return (int)db()->query('SELECT COUNT(*) FROM employees')->fetchColumn(); }
}
