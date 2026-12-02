<?php
require_once __DIR__ . '/Pdf.php';

class Reports
{
    private const RED = [0.60, 0.0, 0.03];
    private const HEAD = [0.98, 0.92, 0.92];

    private static function kop(Pdf $p, float $mx): float {
        $p->rect($mx, 38, 50, 50, null, true, 1.5, self::RED);
        $p->text($mx + 8, 70, 'PKU', 17, true, self::RED);
        $p->text($mx + 64, 58, 'PT PERKEBUNAN KALTIM UTAMA 1', 14, true);
        $p->text($mx + 64, 74, 'Perkebunan Kelapa Sawit', 9);
        $p->line($mx, 98, $p->w - $mx, 98, 2.2);
        $p->line($mx, 102, $p->w - $mx, 102, 0.5);
        return 125;
    }
    private static function footer(Pdf $p, float $mx): void {
        $p->text($mx, $p->h - 28, 'Dokumen dibuat otomatis oleh sistem WebPKU1 pada ' . tgl_id(date('Y-m-d')) . ' ' . date('H:i'), 8, false, [0.4, 0.4, 0.4]);
    }

    /** Surat Perintah Kerja Lembur (A4 portrait). */
    public static function spklPdf(array $r, array $emps, float $durasi): string {
        $p = new Pdf(false); $mx = 50; $cw = $p->w - 2 * $mx;
        $y = self::kop($p, $mx);
        $p->ctext($p->w / 2, $y + 12, 'SURAT PERINTAH KERJA LEMBUR (SPKL)', 13, true);
        $p->ctext($p->w / 2, $y + 28, 'Nomor: ' . $r['nomor_pengajuan'], 10);
        $y += 56;
        $info = [
            ['Departemen', (string)($r['department_name'] ?? '-')],
            ['Hari / Tanggal', tgl_id($r['tanggal_lembur']) . ' (' . ($r['jenis_hari'] === 'HK' ? 'Hari Kerja' : 'Hari Libur') . ')'],
            ['Waktu', substr($r['jam_mulai'], 0, 5) . ' s/d ' . substr($r['jam_selesai'], 0, 5) . ' (' . rtrim(rtrim(number_format($durasi, 2, ',', ''), '0'), ',') . ' jam)'],
            ['Uraian Pekerjaan', (string)$r['alasan']],
            ['Status', (string)$r['status']],
        ];
        foreach ($info as [$k, $v]) {
            $p->text($mx, $y, $k, 10); $p->text($mx + 112, $y, ':', 10);
            foreach ($p->wrap($v, $cw - 122, 10) as $i => $ln) { $p->text($mx + 122, $y, $ln, 10); $y += 14; }
            $y += 2;
        }
        $y += 8;
        $cols = [['No', 30], ['NIK', 100], ['Nama', 190], ['Jabatan', 175]];
        $head = function () use ($p, $mx, $cols, &$y) {
            $x = $mx; $p->rect($mx, $y, array_sum(array_column($cols, 1)), 20, self::HEAD, true, 0.6);
            foreach ($cols as [$l, $w]) { $p->text($x + 5, $y + 14, $l, 9, true); $x += $w; }
            $y += 20;
        };
        $head();
        foreach ($emps as $i => $e) {
            if ($y > $p->h - 190) { $p->addPage(); $y = 50; $head(); }
            $x = $mx; $vals = [(string)($i + 1), $e['nik'], $e['nama_lengkap'], (string)$e['jabatan']];
            foreach ($cols as $k => [$l, $w]) {
                $p->rect($x, $y, $w, 18, null, true, 0.4);
                $p->text($x + 5, $y + 13, $p->fit($vals[$k], $w - 10, 9), 9); $x += $w;
            }
            $y += 18;
        }
        if ($y > $p->h - 170) { $p->addPage(); $y = 60; }
        $y += 30; $col = $cw / 3;
        $sig = [
            ['Diajukan,', 'Manager', (string)$r['manager_nama'], ''],
            ['Diperiksa,', 'Staff HRD', '(                            )', ''],
            ['Disetujui,', 'Direktur Operasional', (string)($r['keputusan_nama'] ?? ''),
                $r['keputusan_at'] ? 'secara digital: ' . tgl_id(substr($r['keputusan_at'], 0, 10)) . ' ' . substr($r['keputusan_at'], 11, 5) : ''],
        ];
        foreach ($sig as $i => [$a, $b, $name, $note]) {
            $cx = $mx + $col * $i + $col / 2;
            $p->ctext($cx, $y, $a, 10);
            $p->ctext($cx, $y + 70, $name, 10, true);
            $p->ctext($cx, $y + 84, $b, 9);
            if ($note !== '') $p->ctext($cx, $y + 40, $note, 7);
        }
        self::footer($p, $mx);
        return $p->output();
    }

    /** Tabel generik; mengembalikan posisi y berikutnya. */
    private static function table(Pdf $p, float $y, float $mx, array $cols, array $rows, array $right = []): float {
        $total = array_sum(array_column($cols, 1));
        $head = function () use ($p, $mx, $cols, $total, $right, &$y) {
            $p->rect($mx, $y, $total, 18, self::HEAD, true, 0.5); $x = $mx;
            foreach ($cols as $i => [$l, $w]) {
                $tx = in_array($i, $right, true) ? $x + $w - 4 - $p->width($l, 8, true) : $x + 4;
                $p->text($tx, $y + 12, $l, 8, true); $x += $w;
            }
            $y += 18;
        };
        $head();
        foreach ($rows as $row) {
            $bold = !empty($row['_bold']); unset($row['_bold']);
            if ($y > $p->h - 50) { $p->addPage(); $y = 45; $head(); }
            $x = $mx;
            foreach ($cols as $i => [$l, $w]) {
                $s = $p->fit((string)($row[$i] ?? ''), $w - 8, 8, $bold);
                $tx = in_array($i, $right, true) ? $x + $w - 4 - $p->width($s, 8, $bold) : $x + 4;
                $p->text($tx, $y + 11, $s, 8, $bold); $x += $w;
            }
            $p->line($mx, $y + 15, $mx + $total, $y + 15, 0.3);
            $y += 15;
        }
        return $y;
    }

    /** Laporan rekapitulasi lembur (A4 landscape). */
    public static function laporanPdf(string $from, string $to, array $pay, float $grand, array $spkl): string {
        $p = new Pdf(true); $mx = 40;
        $p->text($mx, 42, 'PT PERKEBUNAN KALTIM UTAMA 1', 13, true, self::RED);
        $p->text($mx, 58, 'Laporan Rekapitulasi Lembur', 11, true);
        $p->text($mx, 72, 'Periode: ' . tgl_id($from) . ' s/d ' . tgl_id($to), 9);
        $p->line($mx, 80, $p->w - $mx, 80, 1.2);
        $y = 98; $p->text($mx, $y, 'A. Rekap Upah Lembur per Karyawan (SPKL Disetujui)', 10, true); $y += 10;
        $rows = [];
        foreach ($pay as $r) $rows[] = [$r['nik'], $r['nama'], (string)$r['departemen'], number_format($r['upah_jam'], 0, ',', '.'),
            (string)$r['jam_hk'], (string)$r['jam_hl'], (string)round($r['jam_ekuivalen'], 2), number_format($r['total'], 0, ',', '.')];
        $rows[] = ['_bold' => true, '', 'TOTAL', '', '', '', '', '', number_format($grand, 0, ',', '.')];
        $y = self::table($p, $y, $mx, [['NIK', 90], ['Nama', 190], ['Departemen', 150], ['Upah/Jam', 70], ['Jam HK', 55], ['Jam HL', 55], ['Jam x FK', 65], ['Total (Rp)', 85]], $rows, [3, 4, 5, 6, 7]);
        $y += 24;
        if ($y > $p->h - 100) { $p->addPage(); $y = 45; }
        $p->text($mx, $y, 'B. Daftar SPKL pada Periode', 10, true); $y += 10;
        $rows = [];
        foreach ($spkl as $r) $rows[] = [$r['nomor_pengajuan'], $r['tanggal_lembur'], (string)$r['department_name'],
            substr($r['jam_mulai'], 0, 5) . '-' . substr($r['jam_selesai'], 0, 5), $r['jenis_hari'], (string)$r['jml_karyawan'], $r['status'], (string)$r['manager_nama']];
        if (!$rows) $rows[] = ['Tidak ada SPKL pada periode ini.', '', '', '', '', '', '', ''];
        self::table($p, $y, $mx, [['No SPKL', 120], ['Tanggal', 75], ['Departemen', 150], ['Jam', 80], ['Jenis', 45], ['Orang', 45], ['Status', 70], ['Manager', 150]], $rows, [5]);
        self::footer($p, $mx);
        return $p->output();
    }
}
