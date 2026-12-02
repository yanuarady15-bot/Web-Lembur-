<?php
/**
 * Penghasil PDF minimal (tanpa library). Font bawaan Helvetica, encoding WinAnsi.
 * Koordinat dalam poin, titik (0,0) di kiri-ATAS halaman.
 */
class Pdf
{
    public float $w; public float $h;
    private array $pages = [''];
    private static array $cw = [
        278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,
        556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,
        667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,
        278,278,278,469,556,333,
        556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,
        334,260,334,584];

    public function __construct(bool $landscape = false) {
        $this->w = $landscape ? 841.89 : 595.28;
        $this->h = $landscape ? 595.28 : 841.89;
    }
    public function addPage(): void { $this->pages[] = ''; }
    private function add(string $op): void { $this->pages[count($this->pages) - 1] .= $op . "\n"; }
    private static function n(float $v): string { return number_format($v, 2, '.', ''); }

    public static function enc(string $s): string {
        $r = function_exists('iconv') ? @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $s) : false;
        if ($r === false || $r === null) $r = preg_replace('/[^\x20-\x7E]/', '?', $s);
        return $r;
    }
    private static function esc(string $s): string {
        $s = str_replace(["\r", "\n", "\t"], ' ', $s);
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], self::enc($s));
    }
    public function width(string $s, float $size, bool $bold = false): float {
        $s = self::enc($s); $t = 0;
        for ($i = 0, $n = strlen($s); $i < $n; $i++) $t += self::$cw[ord($s[$i]) - 32] ?? 556;
        return $t * $size / 1000 * ($bold ? 1.06 : 1);
    }
    public function text(float $x, float $y, string $s, float $size = 10, bool $bold = false, ?array $rgb = null): void {
        $col = $rgb ? self::n($rgb[0]) . ' ' . self::n($rgb[1]) . ' ' . self::n($rgb[2]) . ' rg ' : '0 g ';
        $this->add('BT ' . $col . '/F' . ($bold ? 2 : 1) . ' ' . self::n($size) . ' Tf '
            . self::n($x) . ' ' . self::n($this->h - $y) . ' Td (' . self::esc($s) . ') Tj ET');
    }
    public function ctext(float $cx, float $y, string $s, float $size = 10, bool $bold = false): void {
        $this->text($cx - $this->width($s, $size, $bold) / 2, $y, $s, $size, $bold);
    }
    public function line(float $x1, float $y1, float $x2, float $y2, float $lw = 0.5): void {
        $this->add('q ' . self::n($lw) . ' w ' . self::n($x1) . ' ' . self::n($this->h - $y1) . ' m '
            . self::n($x2) . ' ' . self::n($this->h - $y2) . ' l S Q');
    }
    public function rect(float $x, float $y, float $w, float $h, ?array $fill = null, bool $stroke = true, float $lw = 0.5, ?array $strokeRgb = null): void {
        if (!$fill && !$stroke) return;
        $ops = 'q ';
        if ($fill) $ops .= self::n($fill[0]) . ' ' . self::n($fill[1]) . ' ' . self::n($fill[2]) . ' rg ';
        if ($stroke) {
            $s = $strokeRgb ?? [0, 0, 0];
            $ops .= self::n($s[0]) . ' ' . self::n($s[1]) . ' ' . self::n($s[2]) . ' RG ' . self::n($lw) . ' w ';
        }
        $ops .= self::n($x) . ' ' . self::n($this->h - $y - $h) . ' ' . self::n($w) . ' ' . self::n($h) . ' re '
            . ($fill && $stroke ? 'B' : ($fill ? 'f' : 'S')) . ' Q';
        $this->add($ops);
    }
    /** Pecah teks menjadi baris-baris sesuai lebar maksimum. */
    public function wrap(string $s, float $maxW, float $size, bool $bold = false): array {
        $out = [];
        foreach (preg_split('/\R/u', $s) as $para) {
            $line = '';
            foreach (preg_split('/\s+/u', trim($para), -1, PREG_SPLIT_NO_EMPTY) as $word) {
                $try = $line === '' ? $word : $line . ' ' . $word;
                if ($this->width($try, $size, $bold) <= $maxW) { $line = $try; continue; }
                if ($line !== '') { $out[] = $line; $line = ''; }
                while (mb_strlen($word) > 1 && $this->width($word, $size, $bold) > $maxW) {
                    $cut = mb_strlen($word);
                    while ($cut > 1 && $this->width(mb_substr($word, 0, $cut), $size, $bold) > $maxW) $cut--;
                    $out[] = mb_substr($word, 0, $cut); $word = mb_substr($word, $cut);
                }
                $line = $word;
            }
            $out[] = $line;
        }
        return $out;
    }
    /** Potong teks dengan ".." bila melebihi lebar. */
    public function fit(string $s, float $maxW, float $size, bool $bold = false): string {
        if ($this->width($s, $size, $bold) <= $maxW) return $s;
        while (mb_strlen($s) > 1 && $this->width($s . '..', $size, $bold) > $maxW) $s = mb_substr($s, 0, -1);
        return $s . '..';
    }
    public function output(): string {
        $n = count($this->pages); $objs = [];
        $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = [];
        for ($i = 0; $i < $n; $i++) $kids[] = (5 + 2 * $i) . ' 0 R';
        $objs[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $n . ' >>';
        $objs[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objs[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        foreach ($this->pages as $i => $c) {
            $pid = 5 + 2 * $i; $cid = $pid + 1;
            $objs[$pid] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . self::n($this->w) . ' ' . self::n($this->h)
                . '] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . $cid . ' 0 R >>';
            $objs[$cid] = '<< /Length ' . strlen($c) . " >>\nstream\n" . $c . "endstream";
        }
        ksort($objs);
        $out = "%PDF-1.4\n"; $off = [];
        foreach ($objs as $id => $body) { $off[$id] = strlen($out); $out .= $id . " 0 obj\n" . $body . "\nendobj\n"; }
        $xref = strlen($out); $max = max(array_keys($objs));
        $out .= "xref\n0 " . ($max + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= $max; $i++) $out .= sprintf("%010d 00000 n \n", $off[$i]);
        $out .= "trailer\n<< /Size " . ($max + 1) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF";
        return $out;
    }
}
