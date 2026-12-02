<?php $f = (isset($f) && is_array($f)) ? $f : ['aksi'=>'','user'=>'','from'=>'','to'=>'']; $actions = isset($actions) && is_array($actions) ? $actions : []; ?>
<div class="alert <?= $integrity['ok'] ? 'alert-success' : 'alert-danger' ?> rounded-4 d-flex align-items-center gap-2">
 <i class="bi <?= $integrity['ok'] ? 'bi-shield-check' : 'bi-exclamation-octagon' ?> fs-4"></i>
 <div><?php if ($integrity['ok']): ?><b>Integritas log terjaga.</b> <?= (int)$integrity['total'] ?> catatan terverifikasi (rantai hash utuh, bersifat hanya-tambah / read-only).
  <?php else: ?><b>Peringatan: rantai log terputus pada catatan #<?= (int)$integrity['broken_at'] ?>.</b> Data audit kemungkinan telah diubah atau dihapus di luar aplikasi.<?php endif; ?></div></div>
<form class="card-soft p-3 mb-3 row g-2 align-items-end" method="get"><input type="hidden" name="action" value="admin_audit">
 <div class="col-md-3"><label class="form-label small">Aksi</label><select name="aksi" class="form-select"><option value="">Semua</option>
  <?php foreach ($actions as $a): ?><option <?= $f['aksi']===$a?'selected':'' ?>><?= e($a) ?></option><?php endforeach; ?></select></div>
 <div class="col-md-3"><label class="form-label small">Username</label><input name="user" class="form-control" value="<?= e($f['user']) ?>"></div>
 <div class="col-md-2"><label class="form-label small">Dari</label><input type="date" name="from" class="form-control" value="<?= e($f['from']) ?>"></div>
 <div class="col-md-2"><label class="form-label small">Sampai</label><input type="date" name="to" class="form-control" value="<?= e($f['to']) ?>"></div>
 <div class="col-md-2 d-flex gap-2"><button class="btn btn-red">Filter</button><a class="btn btn-outline-secondary" href="index.php?action=admin_audit">Reset</a></div></form>
<div class="card-soft p-3"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
<thead><tr><th>#</th><th>Waktu</th><th>Pengguna</th><th>Role</th><th>Aksi</th><th>Detail</th><th>IP</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= (int)$r['log_id'] ?></td><td class="text-nowrap"><?= e($r['waktu']) ?></td><td><?= e($r['username'] ?? '-') ?></td><td><?= e($r['role'] ?? '-') ?></td>
<td><span class="badge bg-<?= preg_match('/GAGAL|TOLAK|HAPUS/', $r['aksi']) ? 'danger' : 'secondary' ?>"><?= e($r['aksi']) ?></span></td>
<td class="small"><?= e($r['detail']) ?></td><td class="small text-muted"><?= e($r['ip']) ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4">Belum ada catatan.</td></tr><?php endif; ?></tbody></table></div>
<small class="text-muted">Menampilkan maksimal 300 catatan terbaru sesuai filter.</small></div>
