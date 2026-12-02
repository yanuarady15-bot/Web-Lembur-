<?php
require_once __DIR__ . '/../models/Overtime.php';
require_once __DIR__ . '/../models/AuditLog.php';
require_once __DIR__ . '/../core/Reports.php';

/** Pembuatan & unduh Surat Perintah Kerja Lembur (PDF). */
class SpklController
{
    private static function dir(): string { return __DIR__ . '/../storage/spkl'; }
    private static function file(array $r): string {
        return self::dir() . '/' . preg_replace('/[^A-Za-z0-9_-]+/', '-', $r['nomor_pengajuan']) . '.pdf';
    }
    public static function build(array $r): string {
        return Reports::spklPdf($r, Overtime::employeesOf((int)$r['request_id']),
            Overtime::hours($r['jam_mulai'], $r['jam_selesai']));
    }
    /** Dipanggil otomatis saat DirOps menyetujui. true bila berkas tersimpan. */
    public static function store(int $id): bool {
        try {
            $r = Overtime::find($id);
            if (!$r || $r['status'] !== 'Disetujui') return false;
            if (!is_dir(self::dir())) @mkdir(self::dir(), 0755, true);
            return @file_put_contents(self::file($r), self::build($r)) !== false;
        } catch (Throwable $t) { error_log('[WebPKU1] PDF SPKL gagal: ' . $t->getMessage()); return false; }
    }
    public static function download(): void {
        $u = current_user(); $r = Overtime::find((int)($_GET['id'] ?? 0));
        if (!$r || $r['status'] !== 'Disetujui') { flash('PDF hanya tersedia untuk SPKL yang sudah disetujui.', 'danger'); redirect('home'); }
        if ($u['role_id'] === R_MANAGER && (int)$r['manager_id'] !== $u['user_id']) { http_response_code(403); exit('Akses ditolak.'); }
        $f = self::file($r);
        $pdf = is_file($f) ? file_get_contents($f) : self::build($r);
        if (!is_file($f)) self::store((int)$r['request_id']);
        AuditLog::record('SPKL_PDF', 'Unduh PDF ' . $r['nomor_pengajuan']);
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . basename($f) . '"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
    }
}
