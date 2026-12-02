<?php
require_once __DIR__ . '/../models/Overtime.php';
require_once __DIR__ . '/../models/AuditLog.php';
require_once __DIR__ . '/../core/Xlsx.php';
require_once __DIR__ . '/../core/Reports.php';

class HrdController
{
    /** Periode: ?bulan=YYYY-MM (periode payroll bulan itu) atau ?from=&to=. */
    private static function range(): array {
        $cut = Overtime::rules()['periode_cutoff_hari'];
        $ok = fn($d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$d);
        if (preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', (string)($_GET['bulan'] ?? ''), $m)) {
            $to = sprintf('%04d-%02d-%02d', $m[1], $m[2], $cut);
            return [date('Y-m-d', strtotime($to . ' -1 month +1 day')), $to];
        }
        $defTo = date('Y-m-') . str_pad((string)$cut, 2, '0', STR_PAD_LEFT);
        $defFrom = date('Y-m-d', strtotime($defTo . ' -1 month +1 day'));
        return [$ok($_GET['from'] ?? '') ? $_GET['from'] : $defFrom, $ok($_GET['to'] ?? '') ? $_GET['to'] : $defTo];
    }
    public static function dashboard(): void {
        $status = in_array($_GET['status'] ?? '', ['Menunggu','Disetujui','Ditolak'], true) ? $_GET['status'] : null;
        render('hrd/dashboard', ['title'=>'Monitoring SPKL','rows'=>Overtime::monitoring(null, null, $status),
            'stat'=>Overtime::countByStatus(),'status'=>$status]);
    }
    public static function laporan(): void {
        [$from, $to] = self::range();
        render('hrd/laporan', ['title'=>'Laporan & Ekspor','from'=>$from,'to'=>$to,'rows'=>Overtime::monitoring($from, $to)]);
    }
    public static function exportCsv(): void {
        [$from, $to] = self::range();
        AuditLog::record('EKSPOR_CSV', "$from s/d $to");
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="laporan_spkl_' . $from . '_' . $to . '.csv"');
        echo "\xEF\xBB\xBF";
        $o = fopen('php://output', 'w');
        fputcsv($o, ['No Pengajuan','Tanggal','Jenis Hari','Mulai','Selesai','Durasi (Jam)','Departemen','Manager','Status','NIK','Nama Karyawan','Jabatan','Uraian Pekerjaan'], ',');
        foreach (Overtime::reportRows($from, $to) as $r) {
            fputcsv($o, [$r['nomor_pengajuan'],$r['tanggal_lembur'],$r['jenis_hari'],substr($r['jam_mulai'],0,5),substr($r['jam_selesai'],0,5),
                Overtime::hours($r['jam_mulai'],$r['jam_selesai']),$r['department_name'],$r['manager_nama'],$r['status'],
                self::txt($r['nik']),$r['nama_lengkap'],$r['jabatan'],self::safe($r['alasan'])], ',');
        }
        fclose($o);
    }
    public static function exportXlsx(): void {
        [$from, $to] = self::range();
        try {
            $x = new Xlsx();
            $rows = [['No Pengajuan','Tanggal','Jenis Hari','Mulai','Selesai','Durasi (Jam)','Departemen','Manager','Status','NIK','Nama Karyawan','Jabatan','Uraian Pekerjaan']];
            foreach (Overtime::reportRows($from, $to) as $r) {
                $rows[] = [$r['nomor_pengajuan'],$r['tanggal_lembur'],$r['jenis_hari'],substr($r['jam_mulai'],0,5),substr($r['jam_selesai'],0,5),
                    [(float)Overtime::hours($r['jam_mulai'],$r['jam_selesai']),3],(string)$r['department_name'],$r['manager_nama'],$r['status'],
                    (string)$r['nik'],$r['nama_lengkap'],(string)$r['jabatan'],$r['alasan']];
            }
            $x->addSheet('Detail SPKL', $rows, [26,12,10,8,8,12,24,22,12,16,28,24,40]);
            $pay = Overtime::payroll($from, $to);
            $rows = [['NIK','Nama','Jabatan','Departemen','Gaji Pokok','Tunjangan Tetap','Upah/Jam','Jam HK','Jam HL','Jam x FK','Total Lembur (Rp)']];
            $grand = 0;
            foreach ($pay as $r) {
                $grand += round($r['total']);
                $rows[] = [(string)$r['nik'],$r['nama'],(string)$r['jabatan'],(string)$r['departemen'],[(int)round($r['gaji_pokok']),2],
                    [(int)round($r['tj_tetap']),2],[round($r['upah_jam'],2),3],[(float)$r['jam_hk'],3],[(float)$r['jam_hl'],3],
                    [round($r['jam_ekuivalen'],2),3],[(int)round($r['total']),2]];
            }
            $rows[] = [['TOTAL',1],'','','','','','','','','',[(int)$grand,4]];
            $x->addSheet('Rekap Payroll', $rows, [16,28,24,24,14,16,12,10,10,10,18]);
            $data = $x->toString();
        } catch (Throwable $t) {
            error_log('[WebPKU1] xlsx gagal: ' . $t->getMessage());
            flash('Gagal membuat file Excel (pastikan ekstensi PHP zip aktif). Gunakan ekspor CSV sebagai alternatif.', 'danger'); redirect('hrd_laporan');
        }
        AuditLog::record('EKSPOR_XLSX', "$from s/d $to");
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="laporan_lembur_' . $from . '_' . $to . '.xlsx"');
        header('Content-Length: ' . strlen($data));
        echo $data;
    }
    public static function exportPdf(): void {
        [$from, $to] = self::range();
        try {
            $pay = Overtime::payroll($from, $to);
            $pdf = Reports::laporanPdf($from, $to, $pay, array_sum(array_column($pay, 'total')), Overtime::monitoring($from, $to));
        } catch (Throwable $t) {
            error_log('[WebPKU1] pdf gagal: ' . $t->getMessage());
            flash('Gagal membuat PDF laporan.', 'danger'); redirect('hrd_laporan');
        }
        AuditLog::record('EKSPOR_PDF', "$from s/d $to");
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="laporan_lembur_' . $from . '_' . $to . '.pdf"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
    }
    public static function payroll(): void {
        [$from, $to] = self::range();
        $rows = Overtime::payroll($from, $to);
        render('hrd/payroll', ['title'=>'Kalkulasi Payroll Lembur','from'=>$from,'to'=>$to,'rows'=>$rows,
            'rules'=>Overtime::rules(),'grand'=>array_sum(array_column($rows, 'total'))]);
    }
    public static function exportPayroll(): void {
        [$from, $to] = self::range();
        AuditLog::record('EKSPOR_PAYROLL_CSV', "$from s/d $to");
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="payroll_lembur_' . $from . '_' . $to . '.csv"');
        echo "\xEF\xBB\xBF";
        $o = fopen('php://output', 'w');
        fputcsv($o, ['NIK','Nama','Jabatan','Departemen','Gaji Pokok','Tunjangan Tetap','Upah/Jam','Jam HK','Jam HL','Jam Ekuivalen (x FK)','Total Lembur (Rp)'], ',');
        foreach (Overtime::payroll($from, $to) as $r) {
            fputcsv($o, [self::txt($r['nik']),$r['nama'],$r['jabatan'],$r['departemen'],round($r['gaji_pokok']),round($r['tj_tetap']),
                round($r['upah_jam'],2),$r['jam_hk'],$r['jam_hl'],$r['jam_ekuivalen'],round($r['total'])], ',');
        }
        fclose($o);
    }
    public static function printSpkl(): void {
        $r = Overtime::find((int)($_GET['id'] ?? 0));
        if (!$r) { flash('SPKL tidak ditemukan.', 'danger'); redirect('hrd_dashboard'); }
        render('hrd/print_spkl', ['r'=>$r,'emps'=>Overtime::employeesOf($r['request_id']),
            'durasi'=>Overtime::hours($r['jam_mulai'], $r['jam_selesai'])], false);
    }
    /** NIK sebagai teks agar angka 0 di depan tidak hilang di Excel/WPS. */
    private static function txt(string $v): string { return '="' . str_replace('"', '', $v) . '"'; }
    /** Cegah CSV/formula injection. */
    private static function safe(string $v): string { return preg_match('/^[=+\-@\t\r]/', $v) ? ' ' . $v : $v; }
}
