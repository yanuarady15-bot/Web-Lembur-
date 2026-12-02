<?php $bc = ['Menunggu'=>'warning text-dark','Disetujui'=>'success','Ditolak'=>'danger']; ?>
<div class="mb-3 d-flex gap-2 flex-wrap">
 <a class="btn btn-sm <?= !$status?'btn-red':'btn-outline-secondary' ?>" href="index.php?action=hrd_dashboard">Semua</a>
 <?php foreach ($stat as $k=>$v): ?><a class="btn btn-sm <?= $status===$k?'btn-red':'btn-outline-secondary' ?>" href="index.php?action=hrd_dashboard&status=<?= e($k) ?>"><?= e($k) ?> (<?= $v ?>)</a><?php endforeach; ?></div>
<div class="card-soft p-3"><div class="table-responsive"><table class="table align-middle mb-0">
<thead><tr><th>No</th><th>Tanggal</th><th>Departemen</th><th>Jam</th><th>Karyawan</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['nomor_pengajuan']) ?></td><td><?= e(tgl_id($r['tanggal_lembur'])) ?></td><td><?= e($r['department_name']) ?></td>
<td><?= e(substr($r['jam_mulai'],0,5)) ?>–<?= e(substr($r['jam_selesai'],0,5)) ?></td><td><?= (int)$r['jml_karyawan'] ?></td>
<td><span class="badge bg-<?= $bc[$r['status']] ?>"><?= e($r['status']) ?></span></td>
<td><?php if ($r['status']==='Disetujui'): ?><a target="_blank" class="btn btn-sm btn-outline-secondary" href="index.php?action=hrd_print&id=<?= $r['request_id'] ?>"><i class="bi bi-printer"></i> Cetak</a>
 <a class="btn btn-sm btn-outline-danger" href="index.php?action=spkl_pdf&id=<?= $r['request_id'] ?>"><i class="bi bi-file-earmark-pdf"></i> PDF</a><?php endif; ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4">Tidak ada data.</td></tr><?php endif; ?></tbody></table></div></div>
