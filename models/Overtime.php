<?php
require_once __DIR__ . '/../config/database.php';

class Overtime
{
    /* ---------- Aturan & kalkulasi ---------- */
    public static function rules(): array { static $r = null; return $r ??= require __DIR__ . '/../config/payroll.php'; }

    /** Durasi jam (desimal). Melewati tengah malam ditangani. */
    public static function hours(string $mulai, string $selesai): float {
        $a = strtotime("1970-01-01 $mulai"); $b = strtotime("1970-01-01 $selesai");
        if ($b <= $a) $b += 86400;
        return round(($b - $a) / 3600, 2);
    }

    /**
     * Pecah jam lembur menjadi segmen [jam, faktor].
     * HK: 1 jam pertama x1.5, berikutnya x2.  HL: lihat config/payroll.php
     */
    public static function segments(float $jam, string $jenis): array {
        $r = self::rules(); $out = []; $sisa = $jam;
        if ($jenis === 'HL') {
            foreach ($r['hl']['tiers'] as [$cap, $f]) {
                if ($sisa <= 0) break;
                $take = min($sisa, $cap); $out[] = [$take, $f]; $sisa -= $take;
            }
        } else {
            $first = min($sisa, $r['hk']['first_hours']);
            if ($first > 0) $out[] = [$first, $r['hk']['first_factor']];
            if ($sisa - $first > 0) $out[] = [$sisa - $first, $r['hk']['next_factor']];
        }
        return $out;
    }
    public static function upahPerJam(float $gp, float $tj): float { return ($gp + $tj) / self::rules()['divisor_upah_jam']; }

    /** Hitung satu penugasan: returns [jam_ekuivalen, rupiah, segmen] */
    public static function hitung(float $jam, string $jenis, float $upahJam): array {
        $seg = self::segments($jam, $jenis); $eq = 0.0;
        foreach ($seg as [$h, $f]) $eq += $h * $f;
        return [$eq, $eq * $upahJam, $seg];
    }

    /* ---------- Pengajuan SPKL ---------- */
    public static function nomorBaru(): string {
        $pre = 'SPKL/' . date('Ym') . '/';
        $st = db()->prepare('SELECT COUNT(*) FROM overtime_requests WHERE nomor_pengajuan LIKE ?');
        $st->execute([$pre . '%']);
        return $pre . str_pad((string)($st->fetchColumn() + 1), 4, '0', STR_PAD_LEFT);
    }

    public static function create(array $d, array $employeeIds): int {
        $pdo = db(); $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('INSERT INTO overtime_requests
              (nomor_pengajuan,department_id,tanggal_lembur,jenis_hari,jam_mulai,jam_selesai,alasan,manager_id,status)
              VALUES (?,?,?,?,?,?,?,?,"Menunggu")');
            $st->execute([self::nomorBaru(), $d['department_id'] ?: null, $d['tanggal_lembur'], $d['jenis_hari'],
                          $d['jam_mulai'], $d['jam_selesai'], $d['alasan'], $d['manager_id']]);
            $id = (int)$pdo->lastInsertId();
            $ins = $pdo->prepare('INSERT IGNORE INTO overtime_employees (request_id,employee_id) VALUES (?,?)');
            foreach (array_unique(array_map('intval', $employeeIds)) as $eid) $ins->execute([$id, $eid]);
            $pdo->commit(); return $id;
        } catch (Throwable $t) { $pdo->rollBack(); throw $t; }
    }

    private const BASE = 'SELECT r.*, d.department_name, u.nama_lengkap AS manager_nama, k.nama_lengkap AS keputusan_nama,
        (SELECT COUNT(*) FROM overtime_employees oe WHERE oe.request_id=r.request_id) AS jml_karyawan
        FROM overtime_requests r
        LEFT JOIN departments d ON d.department_id=r.department_id
        JOIN users u ON u.user_id=r.manager_id
        LEFT JOIN users k ON k.user_id=r.keputusan_oleh';

    public static function byManager(int $uid): array {
        $st = db()->prepare(self::BASE . ' WHERE r.manager_id=? ORDER BY r.created_at DESC');
        $st->execute([$uid]); return $st->fetchAll();
    }
    public static function pending(): array {
        return db()->query(self::BASE . ' WHERE r.status="Menunggu" ORDER BY r.created_at ASC')->fetchAll();
    }
    /** Riwayat keputusan DirOps (Disetujui/Ditolak), terbaru dulu. */
    public static function history(?string $status = null, ?string $from = null, ?string $to = null): array {
        $w = ['r.status IN ("Disetujui","Ditolak")']; $p = [];
        if ($status) { $w[] = 'r.status = ?'; $p[] = $status; }
        if ($from)   { $w[] = 'r.tanggal_lembur >= ?'; $p[] = $from; }
        if ($to)     { $w[] = 'r.tanggal_lembur <= ?'; $p[] = $to; }
        $sql = 'SELECT r.*, d.department_name, m.nama_lengkap AS manager_nama, k.nama_lengkap AS keputusan_nama
            FROM overtime_requests r
            LEFT JOIN departments d ON d.department_id=r.department_id
            JOIN users m ON m.user_id=r.manager_id
            LEFT JOIN users k ON k.user_id=r.keputusan_oleh
            WHERE ' . implode(' AND ', $w) . ' ORDER BY COALESCE(r.keputusan_at, r.created_at) DESC, r.request_id DESC';
        $st = db()->prepare($sql); $st->execute($p); return $st->fetchAll();
    }
    public static function pendingCount(): int {
        return (int)db()->query('SELECT COUNT(*) FROM overtime_requests WHERE status="Menunggu"')->fetchColumn();
    }
    public static function countByStatus(): array {
        $o = ['Menunggu'=>0,'Disetujui'=>0,'Ditolak'=>0];
        foreach (db()->query('SELECT status,COUNT(*) c FROM overtime_requests GROUP BY status') as $r) $o[$r['status']] = (int)$r['c'];
        return $o;
    }
    public static function find(int $id): ?array {
        $st = db()->prepare(self::BASE . ' WHERE r.request_id=?'); $st->execute([$id]); return $st->fetch() ?: null;
    }
    public static function employeesOf(int $id): array {
        $st = db()->prepare('SELECT e.* FROM overtime_employees oe JOIN employees e ON e.employee_id=oe.employee_id
            WHERE oe.request_id=? ORDER BY e.nama_lengkap'); $st->execute([$id]); return $st->fetchAll();
    }
    /** Keputusan hanya berlaku untuk SPKL berstatus Menunggu. Penolakan menyimpan alasan. */
    public static function decide(int $id, string $status, int $userId, ?string $catatan = null): bool {
        if (!in_array($status, ['Disetujui','Ditolak'], true)) return false;
        $st = db()->prepare('UPDATE overtime_requests SET status=?, keputusan_oleh=?, keputusan_at=NOW(),
            catatan_penolakan=?, notif_dibaca=0 WHERE request_id=? AND status="Menunggu"');
        $st->execute([$status, $userId, $status === 'Ditolak' ? $catatan : null, $id]); return $st->rowCount() > 0;
    }

    /* ---------- Notifikasi keputusan untuk Manager ---------- */
    public static function unreadForManager(int $uid): array {
        $st = db()->prepare(self::BASE . ' WHERE r.manager_id=? AND r.status<>"Menunggu" AND r.notif_dibaca=0 ORDER BY r.keputusan_at DESC');
        $st->execute([$uid]); return $st->fetchAll();
    }
    public static function unreadCount(int $uid): int {
        $st = db()->prepare('SELECT COUNT(*) FROM overtime_requests WHERE manager_id=? AND status<>"Menunggu" AND notif_dibaca=0');
        $st->execute([$uid]); return (int)$st->fetchColumn();
    }
    public static function markRead(int $uid): void {
        db()->prepare('UPDATE overtime_requests SET notif_dibaca=1 WHERE manager_id=? AND status<>"Menunggu"')->execute([$uid]);
    }
    public static function monitoring(?string $from = null, ?string $to = null, ?string $status = null): array {
        $w = []; $p = [];
        if ($from)   { $w[] = 'r.tanggal_lembur >= ?'; $p[] = $from; }
        if ($to)     { $w[] = 'r.tanggal_lembur <= ?'; $p[] = $to; }
        if ($status) { $w[] = 'r.status = ?';          $p[] = $status; }
        $sql = self::BASE . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY r.tanggal_lembur DESC, r.request_id DESC';
        $st = db()->prepare($sql); $st->execute($p); return $st->fetchAll();
    }

    /** Baris per karyawan per SPKL untuk ekspor CSV. */
    public static function reportRows(string $from, string $to): array {
        $st = db()->prepare('SELECT r.nomor_pengajuan,r.tanggal_lembur,r.jenis_hari,r.jam_mulai,r.jam_selesai,r.alasan,r.status,
              d.department_name,u.nama_lengkap AS manager_nama,e.nik,e.nama_lengkap,e.jabatan
            FROM overtime_requests r JOIN overtime_employees oe ON oe.request_id=r.request_id
            JOIN employees e ON e.employee_id=oe.employee_id
            LEFT JOIN departments d ON d.department_id=r.department_id JOIN users u ON u.user_id=r.manager_id
            WHERE r.tanggal_lembur BETWEEN ? AND ? ORDER BY r.tanggal_lembur, r.nomor_pengajuan, e.nama_lengkap');
        $st->execute([$from, $to]); return $st->fetchAll();
    }

    /* ---------- Payroll lembur ---------- */
    /**
     * Rekap per karyawan untuk periode (hanya SPKL Disetujui).
     * FK diterapkan per hari/SPKL, bukan digabung per bulan.
     */
    public static function payroll(string $from, string $to): array {
        $st = db()->prepare('SELECT r.request_id,r.tanggal_lembur,r.jenis_hari,r.jam_mulai,r.jam_selesai,
              e.employee_id,e.nik,e.nama_lengkap,e.jabatan,e.gaji_pokok,e.tunjangan_tetap,d.department_name
            FROM overtime_requests r JOIN overtime_employees oe ON oe.request_id=r.request_id
            JOIN employees e ON e.employee_id=oe.employee_id
            LEFT JOIN departments d ON d.department_id=e.department_id
            WHERE r.status="Disetujui" AND r.tanggal_lembur BETWEEN ? AND ?
            ORDER BY e.nama_lengkap, r.tanggal_lembur');
        $st->execute([$from, $to]);
        $res = [];
        foreach ($st as $row) {
            $id = $row['employee_id'];
            $upah = self::upahPerJam((float)$row['gaji_pokok'], (float)$row['tunjangan_tetap']);
            $jam  = self::hours($row['jam_mulai'], $row['jam_selesai']);
            [$eq, $rp] = self::hitung($jam, $row['jenis_hari'], $upah);
            $res[$id] ??= ['nik'=>$row['nik'],'nama'=>$row['nama_lengkap'],'jabatan'=>$row['jabatan'],
                'departemen'=>$row['department_name'],'gaji_pokok'=>(float)$row['gaji_pokok'],
                'tj_tetap'=>(float)$row['tunjangan_tetap'],'upah_jam'=>$upah,
                'jam_hk'=>0.0,'jam_hl'=>0.0,'jam_ekuivalen'=>0.0,'total'=>0.0,'jumlah_spkl'=>0];
            $res[$id][$row['jenis_hari']==='HL' ? 'jam_hl' : 'jam_hk'] += $jam;
            $res[$id]['jam_ekuivalen'] += $eq; $res[$id]['total'] += $rp; $res[$id]['jumlah_spkl']++;
        }
        return array_values($res);
    }

    /* ---------- Karyawan (untuk form Manager) ---------- */
    public static function employees(?int $deptId = null): array {
        $sql = 'SELECT e.*, d.department_name FROM employees e LEFT JOIN departments d ON d.department_id=e.department_id';
        $p = []; if ($deptId) { $sql .= ' WHERE e.department_id=?'; $p[] = $deptId; }
        $st = db()->prepare($sql . ' ORDER BY e.nama_lengkap'); $st->execute($p); return $st->fetchAll();
    }
    public static function addEmployee(string $nik, string $nama, ?int $dept, string $jabatan, float $gp, float $tj): array {
        $pdo = db();
        $pdo->prepare('INSERT INTO employees (nik,nama_lengkap,department_id,jabatan,gaji_pokok,tunjangan_tetap) VALUES (?,?,?,?,?,?)')
            ->execute([$nik, $nama, $dept ?: null, $jabatan ?: null, $gp, $tj]);
        $id = (int)$pdo->lastInsertId();
        $st = $pdo->prepare('SELECT e.*, d.department_name FROM employees e LEFT JOIN departments d ON d.department_id=e.department_id WHERE employee_id=?');
        $st->execute([$id]); return $st->fetch();
    }
}
