<?php
require_once __DIR__ . '/../config/database.php';

/**
 * Audit trail append-only dengan rantai hash (tamper-evident).
 * Aplikasi tidak menyediakan UPDATE/DELETE pada tabel ini; setiap baris menyimpan
 * hash yang bergantung pada baris sebelumnya, sehingga perubahan/penghapusan di tengah
 * rantai terdeteksi oleh verify(). Opsional: database/audit_triggers_optional.sql
 * menambah trigger yang menolak UPDATE/DELETE langsung di database.
 */
class AuditLog
{
    private const GENESIS = '0000000000000000000000000000000000000000000000000000000000000000';

    private static function hash(string $prev, string $waktu, $uid, $un, $role, string $aksi, string $detail, string $ip): string {
        return hash('sha256', implode('|', [$prev, $waktu, $uid, $un, $role, $aksi, $detail, $ip]));
    }

    public static function record(string $aksi, string $detail = '', ?string $username = null): void {
        $pdo = null;
        try {
            $pdo = db(); $u = current_user();
            $waktu = date('Y-m-d H:i:s'); $ip = substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
            $uid = $u['user_id'] ?? null; $un = $username ?? ($u['username'] ?? null); $role = $u['role'] ?? null;
            $detail = mb_substr($detail, 0, 500);
            $pdo->beginTransaction();
            $prev = $pdo->query('SELECT hash FROM audit_logs ORDER BY log_id DESC LIMIT 1 FOR UPDATE')->fetchColumn() ?: self::GENESIS;
            $h = self::hash($prev, $waktu, $uid, $un, $role, $aksi, $detail, $ip);
            $pdo->prepare('INSERT INTO audit_logs (waktu,user_id,username,role,aksi,detail,ip,prev_hash,hash) VALUES (?,?,?,?,?,?,?,?,?)')
                ->execute([$waktu, $uid, $un, $role, $aksi, $detail, $ip, $prev, $h]);
            $pdo->commit();
        } catch (Throwable $t) {
            if ($pdo && $pdo->inTransaction()) $pdo->rollBack();
            error_log('[WebPKU1] audit gagal: ' . $t->getMessage()); // audit tidak boleh memutus proses utama
        }
    }

    public static function search(?string $aksi, ?string $user, ?string $from, ?string $to, int $limit = 300): array {
        $w = []; $p = [];
        if ($aksi) { $w[] = 'aksi = ?'; $p[] = $aksi; }
        if ($user) { $w[] = 'username LIKE ?'; $p[] = '%' . $user . '%'; }
        if ($from) { $w[] = 'waktu >= ?'; $p[] = $from . ' 00:00:00'; }
        if ($to)   { $w[] = 'waktu <= ?'; $p[] = $to . ' 23:59:59'; }
        $sql = 'SELECT * FROM audit_logs' . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY log_id DESC LIMIT ' . (int)$limit;
        $st = db()->prepare($sql); $st->execute($p); return $st->fetchAll();
    }
    public static function actions(): array {
        return db()->query('SELECT DISTINCT aksi FROM audit_logs ORDER BY aksi')->fetchAll(PDO::FETCH_COLUMN);
    }
    /** Periksa seluruh rantai. */
    public static function verify(): array {
        $prev = self::GENESIS; $n = 0;
        foreach (db()->query('SELECT * FROM audit_logs ORDER BY log_id ASC') as $r) {
            $n++;
            $calc = self::hash($r['prev_hash'], $r['waktu'], $r['user_id'], $r['username'], $r['role'], $r['aksi'], (string)$r['detail'], (string)$r['ip']);
            if ($r['prev_hash'] !== $prev || $calc !== $r['hash']) return ['ok' => false, 'total' => $n, 'broken_at' => (int)$r['log_id']];
            $prev = $r['hash'];
        }
        return ['ok' => true, 'total' => $n, 'broken_at' => null];
    }
}
