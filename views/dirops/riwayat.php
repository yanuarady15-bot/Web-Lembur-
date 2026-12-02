<div class="row g-3 mb-3">
  <div class="col-md-4"><div class="stat"><small>Total Keputusan</small><h2><?= count($rows) ?></h2></div></div>
  <div class="col-md-4"><div class="stat alt"><small>Disetujui</small><h2><?= (int)$setuju ?></h2></div></div>
  <div class="col-md-4"><div class="stat alt"><small>Ditolak</small><h2><?= (int)$tolak ?></h2></div></div>
</div>
<form class="card-soft p-3 mb-3 row g-2 align-items-end" method="get"><input type="hidden" name="action" value="dirops_riwayat">
  <div class="col-md-3"><label class="form-label small">Status</label>
    <select name="status" class="form-select"><option value="">Semua</option>
      <option value="Disetujui" <?= $status==='Disetujui'?'selected':'' ?>>Disetujui</option>
      <option value="Ditolak" <?= $status==='Ditolak'?'selected':'' ?>>Ditolak</option></select></div>
  <div class="col-md-3"><label class="form-label small">Tanggal lembur dari</label><input type="date" name="from" class="form-control" value="<?= e($from) ?>"></div>
  <div class="col-md-3"><label class="form-label small">Sampai</label><input type="date" name="to" class="form-control" value="<?= e($to) ?>"></div>
  <div class="col-md-3 d-flex gap-2"><button class="btn btn-red">Filter</button><a class="btn btn-outline-secondary" href="index.php?action=dirops_riwayat">Reset</a></div>
</form>
<div class="card-soft p-3"><div class="table-responsive"><table class="table align-middle mb-0">
<thead><tr><th>No SPKL</th><th>Tanggal Lembur</th><th>Nama Karyawan</th><th>Alasan / Uraian Pekerjaan</th><th>Keputusan</th><th>Diputuskan</th></tr></thead><tbody>
<?php foreach ($rows as $r): $ok = $r['status'] === 'Disetujui'; ?>
<tr>
  <td><b><?= e($r['nomor_pengajuan']) ?></b><br><small class="text-muted"><?= e($r['department_name']) ?><br>Diajukan: <?= e($r['manager_nama']) ?></small></td>
  <td><?= e(tgl_id($r['tanggal_lembur'])) ?><br><small class="text-muted"><?= e(substr($r['jam_mulai'],0,5)) ?>–<?= e(substr($r['jam_selesai'],0,5)) ?> • <?= e($r['jenis_hari']) ?></small></td>
  <td><?php foreach ($emps[$r['request_id']] as $x): ?><div class="small">• <?= e($x['nama_lengkap']) ?></div><?php endforeach; ?></td>
  <td style="max-width:280px"><?= nl2br(e($r['alasan'])) ?></td>
  <td><span class="badge bg-<?= $ok ? 'success' : 'danger' ?>"><?= e($r['status']) ?></span>
    <?php if (!$ok && !empty($r['catatan_penolakan'])): ?><div class="small text-danger mt-1">Alasan: <?= e($r['catatan_penolakan']) ?></div><?php endif; ?>
    <?php if ($ok): ?><div class="mt-1"><a class="btn btn-sm btn-outline-danger py-0" href="index.php?action=spkl_pdf&id=<?= $r['request_id'] ?>"><i class="bi bi-file-earmark-pdf"></i> PDF</a></div><?php endif; ?></td>
  <td class="small"><?= $r['keputusan_at'] ? e(tgl_id(substr($r['keputusan_at'],0,10))) . '<br>' . e(substr($r['keputusan_at'],11,5)) : '-' ?>
    <?php if ($r['keputusan_nama']): ?><br><span class="text-muted">oleh <?= e($r['keputusan_nama']) ?></span><?php endif; ?></td>
</tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="6" class="text-center text-muted py-4">Belum ada riwayat keputusan.</td></tr><?php endif; ?>
</tbody></table></div></div>
