<form class="card-soft p-3 mb-2" method="get"><input type="hidden" name="action" value="hrd_payroll">
 <label class="form-label small fw-semibold">Per bulan payroll</label>
 <div class="d-flex gap-2"><input type="month" name="bulan" class="form-control" style="max-width:220px" value="<?= e(substr($to,0,7)) ?>"><button class="btn btn-red">Tampilkan</button></div>
 <small class="text-muted">Periode: tanggal 25 bulan sebelumnya s/d tanggal 24 bulan terpilih. Atau pakai rentang bebas di bawah.</small></form>
<form class="card-soft p-3 mb-3 row g-2 align-items-end" method="get"><input type="hidden" name="action" value="hrd_payroll">
 <div class="col-md-3"><label class="form-label small">Periode dari</label><input type="date" name="from" class="form-control" value="<?= e($from) ?>"></div>
 <div class="col-md-3"><label class="form-label small">Sampai</label><input type="date" name="to" class="form-control" value="<?= e($to) ?>"></div>
 <div class="col-md-6 d-flex gap-2"><button class="btn btn-red">Hitung</button>
  <a class="btn btn-success" href="index.php?action=hrd_export_xlsx&from=<?= e($from) ?>&to=<?= e($to) ?>"><i class="bi bi-file-earmark-excel"></i> Excel</a>
  <a class="btn btn-danger" href="index.php?action=hrd_export_pdf&from=<?= e($from) ?>&to=<?= e($to) ?>"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
  <a class="btn btn-outline-secondary" href="index.php?action=hrd_export_payroll&from=<?= e($from) ?>&to=<?= e($to) ?>"><i class="bi bi-filetype-csv"></i> CSV</a></div></form>
<?php $nol = array_filter($rows, fn($r) => $r['upah_jam'] <= 0); if ($nol): ?>
<div class="alert alert-warning rounded-4 small"><i class="bi bi-exclamation-triangle-fill"></i> <b><?= count($nol) ?> karyawan belum memiliki gaji pokok</b> sehingga upah lemburnya terhitung Rp 0:
 <?= e(implode(', ', array_map(fn($r) => $r['nama'], $nol))) ?>. <a class="alert-link" href="index.php?action=hrd_employees&belum=1">Lengkapi data karyawan</a>.</div>
<?php endif; ?>
<div class="alert alert-light border rounded-4 small">
 <b>Rumus:</b> Upah/jam = (Gaji Pokok + Tunjangan Tetap) ÷ <?= (int)$rules['divisor_upah_jam'] ?>.
 Hari Kerja: jam ke-1 × <?= $rules['hk']['first_factor'] ?>, jam berikutnya × <?= $rules['hk']['next_factor'] ?>.
 Hari Libur: 7 jam × 2, jam ke-8 × 3, ke-9+ × 4. Hanya SPKL <b>Disetujui</b> yang dihitung, FK diterapkan per hari.</div>
<div class="card-soft p-3"><div class="table-responsive"><table class="table align-middle mb-0">
<thead><tr><th>NIK</th><th>Nama</th><th>Departemen</th><th class="text-end">Upah/Jam</th><th class="text-end">Jam HK</th><th class="text-end">Jam HL</th><th class="text-end">Jam × FK</th><th class="text-end">Total Lembur</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['nik']) ?></td><td><?= e($r['nama']) ?><br><small class="text-muted"><?= e($r['jabatan']) ?></small></td><td><?= e($r['departemen']) ?></td>
<td class="text-end"><?= $r['upah_jam'] > 0 ? rupiah($r['upah_jam']) : '<span class="badge bg-warning text-dark">Gaji belum diisi</span>' ?></td><td class="text-end"><?= $r['jam_hk'] ?></td><td class="text-end"><?= $r['jam_hl'] ?></td>
<td class="text-end"><?= $r['jam_ekuivalen'] ?></td><td class="text-end fw-bold"><?= rupiah($r['total']) ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="8" class="text-center text-muted py-4">Belum ada SPKL disetujui pada periode ini.</td></tr><?php endif; ?></tbody>
<?php if ($rows): ?><tfoot><tr><th colspan="7" class="text-end">TOTAL</th><th class="text-end"><?= rupiah($grand) ?></th></tr></tfoot><?php endif; ?></table></div></div>
