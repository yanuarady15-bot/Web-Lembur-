<?php
require_once __DIR__ . '/../models/Employee.php';
require_once __DIR__ . '/../models/Overtime.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/AuditLog.php';

/** Data Karyawan (Staff HRD): tambah & ubah data master, termasuk gaji pokok dan tunjangan tetap. */
class EmployeeController
{
    /** Angka rupiah: kosong = 0; hanya digit dengan maksimal 2 desimal (titik). */
    private static function money(string $v, string $label, ?string &$err): float {
        $v = trim($v); if ($v === '') return 0.0;
        if (!preg_match('/^\d+(\.\d{1,2})?$/', $v)) { $err = "$label harus berupa angka (contoh: 4400000 atau 4400000.50), tanpa titik pemisah ribuan."; return 0.0; }
        $n = (float)$v; if ($n > 1000000000) { $err = "$label terlalu besar."; return 0.0; }
        return $n;
    }
    /** @return array [data, error] */
    private static function parse(): array {
        $err = null;
        $d = ['nik' => trim($_POST['nik'] ?? ''), 'nama_lengkap' => trim($_POST['nama_lengkap'] ?? ''),
              'department_id' => (int)($_POST['department_id'] ?? 0), 'jabatan' => trim($_POST['jabatan'] ?? ''),
              'gaji_pokok' => self::money((string)($_POST['gaji_pokok'] ?? ''), 'Gaji pokok', $err),
              'tunjangan_tetap' => self::money((string)($_POST['tunjangan_tetap'] ?? ''), 'Tunjangan tetap', $err)];
        if (!$err && ($d['nik'] === '' || $d['nama_lengkap'] === '')) $err = 'NIK dan nama lengkap wajib diisi.';
        if (!$err && strlen($d['nik']) > 30) $err = 'NIK maksimal 30 karakter.';
        return [$d, $err];
    }

    public static function index(): void {
        $q = trim($_GET['q'] ?? ''); $dept = (int)($_GET['dept'] ?? 0); $inc = ($_GET['belum'] ?? '') === '1';
        render('hrd/employees', ['title' => 'Data Karyawan', 'rows' => Employee::search($q, $dept ?: null, $inc),
            'depts' => User::departments(), 'q' => $q, 'dept' => $dept, 'inc' => $inc,
            'total' => Employee::total(), 'incomplete' => Employee::countIncomplete(),
            'divisor' => Overtime::rules()['divisor_upah_jam']]);
    }
    public static function create(): void {
        csrf_verify(); [$d, $err] = self::parse();
        if ($err) { flash($err, 'danger'); redirect('hrd_employees'); }
        try {
            Employee::create($d);
            AuditLog::record('KARYAWAN_TAMBAH', $d['nik'] . ' - ' . $d['nama_lengkap'] . ' (gaji pokok ' . (int)$d['gaji_pokok'] . ', tunjangan ' . (int)$d['tunjangan_tetap'] . ')');
            flash($d['gaji_pokok'] > 0 ? 'Karyawan ditambahkan.' : 'Karyawan ditambahkan, tetapi gaji pokok masih 0 sehingga upah lembur akan Rp 0. Lengkapi gajinya.', $d['gaji_pokok'] > 0 ? 'success' : 'warning');
        } catch (PDOException $e) { flash('NIK sudah terdaftar.', 'danger'); }
        redirect('hrd_employees');
    }
    public static function edit(): void {
        $id = (int)($_GET['id'] ?? 0); $x = Employee::find($id);
        if (!$x) { flash('Karyawan tidak ditemukan.', 'danger'); redirect('hrd_employees'); }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify(); [$d, $err] = self::parse();
            if ($err) { flash($err, 'danger'); redirect('hrd_employee_edit', ['id' => $id]); }
            try {
                Employee::update($id, $d);
                $ch = [];
                if ((float)$x['gaji_pokok'] !== $d['gaji_pokok']) $ch[] = 'gaji pokok ' . (int)$x['gaji_pokok'] . ' -> ' . (int)$d['gaji_pokok'];
                if ((float)$x['tunjangan_tetap'] !== $d['tunjangan_tetap']) $ch[] = 'tunjangan ' . (int)$x['tunjangan_tetap'] . ' -> ' . (int)$d['tunjangan_tetap'];
                AuditLog::record('KARYAWAN_UBAH', '#' . $id . ' ' . $d['nik'] . ' - ' . $d['nama_lengkap'] . ($ch ? ' | ' . implode(', ', $ch) : ''));
                flash('Data karyawan diperbarui.');
                redirect('hrd_employees');
            } catch (PDOException $e) { flash('NIK sudah dipakai karyawan lain.', 'danger'); redirect('hrd_employee_edit', ['id' => $id]); }
        }
        render('hrd/employee_edit', ['title' => 'Ubah Data Karyawan', 'x' => $x, 'depts' => User::departments(),
            'divisor' => Overtime::rules()['divisor_upah_jam']]);
    }
}
