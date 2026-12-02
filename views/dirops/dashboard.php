<?php if (!$rows): ?><div class="card-soft p-5 text-center text-muted">Tidak ada SPKL yang menunggu persetujuan.</div><?php endif; ?>
<?php foreach ($rows as $r): ?>
<div class="card-soft p-4 mb-3">
 <div class="d-flex justify-content-between flex-wrap gap-2">
  <div><h6 class="fw-bold mb-0"><?= e($r['nomor_pengajuan']) ?></h6>
   <small class="text-muted"><?= e($r['department_name']) ?> • diajukan <?= e($r['manager_nama']) ?></small></div>
  <div class="text-end"><b><?= e(tgl_id($r['tanggal_lembur'])) ?></b><br><small><?= e(substr($r['jam_mulai'],0,5)) ?>–<?= e(substr($r['jam_selesai'],0,5)) ?> (<?= Overtime::hours($r['jam_mulai'],$r['jam_selesai']) ?> jam, <?= e($r['jenis_hari']) ?>)</small></div></div>
 <p class="mt-3 mb-2"><?= nl2br(e($r['alasan'])) ?></p>
 <details class="mb-3"><summary class="small text-danger fw-semibold"><?= count($detail[$r['request_id']]) ?> karyawan diajukan</summary>
  <ul class="small mt-2 mb-0"><?php foreach ($detail[$r['request_id']] as $x): ?><li><?= e($x['nama_lengkap']) ?> – <?= e($x['jabatan']) ?> (<?= e($x['nik']) ?>)</li><?php endforeach; ?></ul></details>
 <div class="d-flex gap-2">
  <form method="post" action="index.php?action=dirops_decide"><?= csrf_field() ?><input type="hidden" name="request_id" value="<?= $r['request_id'] ?>">
   <button name="keputusan" value="Disetujui" class="btn btn-success"><i class="bi bi-check-lg"></i> Disetujui</button></form>
  <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectModal"
     data-id="<?= $r['request_id'] ?>" data-no="<?= e($r['nomor_pengajuan']) ?>"><i class="bi bi-x-lg"></i> Ditolak</button>
 </div>
</div><?php endforeach; ?>

<div class="modal fade" id="rejectModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content" style="border-radius:20px;border:0">
 <form method="post" action="index.php?action=dirops_decide"><?= csrf_field() ?>
  <input type="hidden" name="request_id" id="rej_id"><input type="hidden" name="keputusan" value="Ditolak">
  <div class="modal-header border-0"><h6 class="modal-title fw-bold">Tolak SPKL <span id="rej_no" class="text-danger"></span></h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body pt-0"><label class="form-label small">Alasan penolakan (wajib, akan dikirim ke Manager)</label>
   <textarea name="catatan" class="form-control" rows="4" minlength="5" required placeholder="Contoh: Jam lembur melebihi batas, mohon ajukan ulang dengan jumlah karyawan lebih sedikit."></textarea></div>
  <div class="modal-footer border-0"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button class="btn btn-danger">Kirim Penolakan</button></div>
 </form></div></div></div>
<script>
document.getElementById('rejectModal').addEventListener('show.bs.modal', function (ev) {
  document.getElementById('rej_id').value = ev.relatedTarget.dataset.id;
  document.getElementById('rej_no').textContent = ev.relatedTarget.dataset.no;
});
</script>
