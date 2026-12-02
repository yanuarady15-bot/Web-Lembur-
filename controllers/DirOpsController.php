<?php
require_once __DIR__ . '/../models/Overtime.php';
require_once __DIR__ . '/../models/AuditLog.php';
require_once __DIR__ . '/SpklController.php';

class DirOpsController
{
    public static function dashboard(): void {
        $rows = Overtime::pending(); $detail = [];
        foreach ($rows as $r) $detail[$r['request_id']] = Overtime::employeesOf($r['request_id']);
        render('dirops/dashboard', ['title'=>'Persetujuan SPKL','rows'=>$rows,'detail'=>$detail]);
    }
    public static function riwayat(): void {
        $ok = fn($d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$d);
        $status = in_array($_GET['status'] ?? '', ['Disetujui','Ditolak'], true) ? $_GET['status'] : null;
        $from = $ok($_GET['from'] ?? '') ? $_GET['from'] : null;
        $to   = $ok($_GET['to'] ?? '')   ? $_GET['to']   : null;
        $rows = Overtime::history($status, $from, $to); $emps = [];
        foreach ($rows as $r) $emps[$r['request_id']] = Overtime::employeesOf($r['request_id']);
        $setuju = count(array_filter($rows, fn($r) => $r['status'] === 'Disetujui'));
        render('dirops/riwayat', ['title'=>'Riwayat Keputusan','rows'=>$rows,'emps'=>$emps,
            'status'=>$status,'from'=>$from,'to'=>$to,'setuju'=>$setuju,'tolak'=>count($rows)-$setuju]);
    }
    public static function decide(): void {
        csrf_verify();
        $id = (int)($_POST['request_id'] ?? 0); $kep = $_POST['keputusan'] ?? ''; $cat = trim($_POST['catatan'] ?? '');
        if ($kep === 'Ditolak' && mb_strlen($cat) < 5) {
            flash('Alasan penolakan wajib diisi (minimal 5 karakter).', 'danger'); redirect('dirops_dashboard');
        }
        $ok = Overtime::decide($id, $kep, current_user()['user_id'], $cat);
        if (!$ok) { flash('SPKL tidak ditemukan atau sudah diputuskan.', 'danger'); redirect('dirops_dashboard'); }
        $r = Overtime::find($id); $no = $r['nomor_pengajuan'] ?? '#' . $id;
        if ($kep === 'Disetujui') {
            $pdf = SpklController::store($id);
            AuditLog::record('SPKL_SETUJU', $no . ($pdf ? ' - PDF dibuat' : ' - PDF gagal disimpan'));
            flash($pdf ? 'SPKL disetujui. Surat Perintah Lembur (PDF) dibuat otomatis dan dapat diunduh Manager & HRD.'
                       : 'SPKL disetujui. PDF akan dibuat saat pertama kali diunduh.');
        } else {
            AuditLog::record('SPKL_TOLAK', $no . ' - alasan: ' . $cat);
            flash('SPKL ditolak. Manager akan menerima pemberitahuan beserta alasannya.');
        }
        redirect('dirops_dashboard');
    }
}
