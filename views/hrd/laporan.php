<div class="row g-3 mb-3">
 <div class="col-lg-5"><form class="card-soft p-3" method="get"><input type="hidden" name="action" value="hrd_laporan">
  <label class="form-label small fw-semibold">Per bulan payroll</label>
  <div class="d-flex gap-2"><input type="month" name="bulan" class="form-control" value="<?= e(substr($to,0,7)) ?>"><button class="btn btn-red">Tampilkan</button></div>
  <small class="text-muted">Periode: tanggal 25 bulan sebelumnya s/d tanggal 24 bulan terpilih.</small></form></div>
 <div class="col-lg-7"><form class="card-soft p-3" method="get"><input type="hidden" name="action" value="hrd_laporan">
  <label class="form-label small fw-semibold">Atau rentang tanggal bebas</label>
  <div class="d-flex gap-2"><input type="date" name="from" class="form-control" value="<?= e($from) ?>"><input type="date" name="to" class="form-control" value="<?= e($to) ?>"><button class="btn btn-red">Filter</button></div></form></div>
</div>
<div class="card-soft p-3 mb-3 d-flex flex-wrap align-items-center gap-2">
 <span class="small text-muted me-2">Unduh periode <b><?= e(tgl_id($from)) ?></b> s/d <b><?= e(tgl_id($to)) ?></b>:</span>
 <a class="btn btn-success" href="index.php?action=hrd_export_xlsx&from=<?= e($from) ?>&to=<?= e($to) ?>"><i class="bi bi-file-earmark-excel"></i> Excel (.xlsx)</a>
 <a class="btn btn-danger" href="index.php?action=hrd_export_pdf&from=<?= e($from) ?>&to=<?= e($to) ?>"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
 <a class="btn btn-outline-secondary" href="index.php?action=hrd_export_csv&from=<?= e($from) ?>&to=<?= e($to) ?>"><i class="bi bi-filetype-csv"></i> CSV</a>
</div>
<div class="card-soft p-3"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>No</th><th>Tanggal</th><th>Departemen</th><th>Jam</th><th>Status</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['nomor_pengajuan']) ?></td><td><?= e($r['tanggal_lembur']) ?></td><td><?= e($r['department_name']) ?></td>
<td><?= e(substr($r['jam_mulai'],0,5)) ?>–<?= e(substr($r['jam_selesai'],0,5)) ?></td><td><?= e($r['status']) ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="5" class="text-center text-muted py-4">Tidak ada data pada rentang ini.</td></tr><?php endif; ?></tbody></table></div></div>
