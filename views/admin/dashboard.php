<div class="row g-3 mb-4">
  <div class="col-md-3"><div class="stat"><small>Menunggu</small><h2><?= $stat['Menunggu'] ?></h2></div></div>
  <div class="col-md-3"><div class="stat alt"><small>Disetujui</small><h2><?= $stat['Disetujui'] ?></h2></div></div>
  <div class="col-md-3"><div class="stat alt"><small>Ditolak</small><h2><?= $stat['Ditolak'] ?></h2></div></div>
  <div class="col-md-3"><div class="stat"><small>Pengguna</small><h2><?= (int)$jmlUser ?></h2></div></div>
</div>
<div class="card-soft p-3"><h6 class="fw-bold mb-3">Antrean SPKL Masuk (Menunggu)</h6>
<div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>No</th><th>Tanggal</th><th>Departemen</th><th>Manager</th><th>Karyawan</th></tr></thead><tbody>
<?php foreach ($queue as $q): ?><tr><td><?= e($q['nomor_pengajuan']) ?></td><td><?= e(tgl_id($q['tanggal_lembur'])) ?></td>
<td><?= e($q['department_name']) ?></td><td><?= e($q['manager_nama']) ?></td><td><?= (int)$q['jml_karyawan'] ?> orang</td></tr>
<?php endforeach; if (!$queue): ?><tr><td colspan="5" class="text-center text-muted py-4">Tidak ada antrean.</td></tr><?php endif; ?>
</tbody></table></div></div>
