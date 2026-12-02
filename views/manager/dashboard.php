<?php $bc = ['Menunggu'=>'warning text-dark','Disetujui'=>'success','Ditolak'=>'danger']; ?>
<?php if ($unread): ?>
<div class="card-soft p-3 mb-3 border-start border-4 border-danger">
 <div class="d-flex justify-content-between align-items-center mb-2"><h6 class="fw-bold m-0"><i class="bi bi-bell-fill text-danger"></i> Pemberitahuan keputusan Direktur (<?= count($unread) ?>)</h6>
  <form method="post" action="index.php?action=manager_mark_read"><?= csrf_field() ?><button class="btn btn-sm btn-outline-secondary">Tandai sudah dibaca</button></form></div>
 <?php foreach ($unread as $n): ?>
  <div class="small py-2 border-top">
   <b><?= e($n['nomor_pengajuan']) ?></b> (<?= e(tgl_id($n['tanggal_lembur'])) ?>) —
   <span class="badge bg-<?= $bc[$n['status']] ?>"><?= e($n['status']) ?></span>
   <?php if ($n['status'] === 'Ditolak'): ?><div class="text-danger mt-1">Alasan penolakan: <?= e($n['catatan_penolakan']) ?></div>
   <?php else: ?><a class="ms-2" href="index.php?action=spkl_pdf&id=<?= $n['request_id'] ?>">Unduh Surat PDF</a><?php endif; ?>
  </div>
 <?php endforeach; ?></div>
<?php endif; ?>
<div class="d-flex justify-content-between mb-3"><h6 class="fw-bold m-0">Riwayat Pengajuan Saya</h6>
<a href="index.php?action=manager_create" class="btn btn-red"><i class="bi bi-plus-lg"></i> Ajukan SPKL</a></div>
<div class="card-soft p-3"><div class="table-responsive"><table class="table align-middle mb-0">
<thead><tr><th>No</th><th>Tanggal</th><th>Jam</th><th>Jenis</th><th>Karyawan</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['nomor_pengajuan']) ?></td><td><?= e(tgl_id($r['tanggal_lembur'])) ?></td>
<td><?= e(substr($r['jam_mulai'],0,5)) ?>–<?= e(substr($r['jam_selesai'],0,5)) ?></td><td><?= e($r['jenis_hari']) ?></td>
<td><?= (int)$r['jml_karyawan'] ?></td>
<td><span class="badge bg-<?= $bc[$r['status']] ?>"><?= $r['status']==='Menunggu' ? 'Menunggu Persetujuan Direktur' : e($r['status']) ?></span>
 <?php if ($r['status']==='Ditolak' && $r['catatan_penolakan']): ?><div class="small text-danger mt-1">Alasan: <?= e($r['catatan_penolakan']) ?></div><?php endif; ?></td>
<td class="text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="index.php?action=manager_detail&id=<?= $r['request_id'] ?>">Detail</a>
 <?php if ($r['status']==='Disetujui'): ?><a class="btn btn-sm btn-outline-danger" href="index.php?action=spkl_pdf&id=<?= $r['request_id'] ?>"><i class="bi bi-file-earmark-pdf"></i> PDF</a><?php endif; ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4">Belum ada pengajuan.</td></tr><?php endif; ?>
</tbody></table></div></div>
