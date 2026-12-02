<?php $bc = ['Menunggu'=>'warning text-dark','Disetujui'=>'success','Ditolak'=>'danger']; ?>
<div class="card-soft p-4">
<h6 class="fw-bold"><?= e($r['nomor_pengajuan']) ?> <span class="badge bg-<?= $bc[$r['status']] ?>"><?= $r['status']==='Menunggu' ? 'Menunggu Persetujuan Direktur' : e($r['status']) ?></span></h6>
<p class="mb-1"><?= e(tgl_id($r['tanggal_lembur'])) ?> • <?= e(substr($r['jam_mulai'],0,5)) ?>–<?= e(substr($r['jam_selesai'],0,5)) ?> • <?= e($r['jenis_hari']==='HK'?'Hari Kerja':'Hari Libur') ?></p>
<p class="text-muted"><?= nl2br(e($r['alasan'])) ?></p>
<?php if ($r['status']==='Ditolak'): ?><div class="alert alert-danger rounded-4"><b>Alasan penolakan</b> (<?= e($r['keputusan_nama']) ?>, <?= e($r['keputusan_at']) ?>):<br><?= nl2br(e($r['catatan_penolakan'])) ?></div><?php endif; ?>
<ul class="mb-3"><?php foreach ($emps as $x): ?><li><?= e($x['nama_lengkap']) ?> <small class="text-muted">(<?= e($x['nik']) ?> – <?= e($x['jabatan']) ?>)</small></li><?php endforeach; ?></ul>
<a href="index.php?action=manager_dashboard" class="btn btn-outline-secondary">Kembali</a>
<?php if ($r['status']==='Disetujui'): ?><a href="index.php?action=spkl_pdf&id=<?= $r['request_id'] ?>" class="btn btn-red"><i class="bi bi-file-earmark-pdf"></i> Unduh Surat PDF</a><?php endif; ?></div>
