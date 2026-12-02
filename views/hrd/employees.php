<?php /** vars: $rows,$depts,$q,$dept,$inc,$total,$incomplete,$divisor */ ?>
<div class="row g-3 mb-3">
  <div class="col-md-4"><div class="stat"><small>Total Karyawan</small><h2><?= (int)$total ?></h2></div></div>
  <div class="col-md-4"><div class="stat <?= $incomplete ? '' : 'alt' ?>"><small>Gaji Belum Lengkap</small><h2><?= (int)$incomplete ?></h2></div></div>
  <div class="col-md-4 d-flex align-items-center"><button class="btn btn-red w-100 py-3" data-bs-toggle="collapse" data-bs-target="#addEmp"><i class="bi bi-person-plus"></i> Tambah Karyawan</button></div>
</div>
<?php if ($incomplete): ?>
<div class="alert alert-warning rounded-4 small"><i class="bi bi-exclamation-triangle-fill"></i> Ada <b><?= (int)$incomplete ?></b> karyawan dengan gaji pokok 0. Upah lembur mereka akan dihitung <b>Rp 0</b> di Payroll sampai gajinya dilengkapi.
  <a href="index.php?action=hrd_employees&belum=1" class="alert-link">Tampilkan hanya yang belum lengkap</a></div>
<?php endif; ?>

<div class="collapse mb-3" id="addEmp"><div class="card-soft p-3">
  <h6 class="fw-bold">Tambah Karyawan Baru</h6>
  <form method="post" action="index.php?action=hrd_employee_create" class="row g-2"><?= csrf_field() ?>
    <div class="col-md-3"><label class="form-label small">NIK *</label><input name="nik" class="form-control" maxlength="30" required></div>
    <div class="col-md-5"><label class="form-label small">Nama lengkap *</label><input name="nama_lengkap" class="form-control" required></div>
    <div class="col-md-4"><label class="form-label small">Departemen</label><select name="department_id" class="form-select"><option value="">-</option>
      <?php foreach ($depts as $d): ?><option value="<?= $d['department_id'] ?>"><?= e($d['department_name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-4"><label class="form-label small">Jabatan</label><input name="jabatan" class="form-control"></div>
    <div class="col-md-3"><label class="form-label small">Gaji pokok (Rp)</label><input type="number" step="0.01" min="0" name="gaji_pokok" class="form-control calc" id="n_gp"></div>
    <div class="col-md-3"><label class="form-label small">Tunjangan tetap (Rp)</label><input type="number" step="0.01" min="0" name="tunjangan_tetap" class="form-control calc" id="n_tj"></div>
    <div class="col-md-2"><label class="form-label small">Upah/jam</label><div class="form-control bg-light" id="n_upah">Rp 0</div></div>
    <div class="col-12"><button class="btn btn-red">Simpan</button> <small class="text-muted ms-2">Upah/jam = (gaji pokok + tunjangan tetap) ÷ <?= (int)$divisor ?>. Ketik angka tanpa titik ribuan.</small></div>
  </form></div></div>

<form class="card-soft p-3 mb-3 row g-2 align-items-end" method="get"><input type="hidden" name="action" value="hrd_employees">
  <div class="col-md-4"><label class="form-label small">Cari (nama / NIK / jabatan)</label><input name="q" class="form-control" value="<?= e($q) ?>"></div>
  <div class="col-md-3"><label class="form-label small">Departemen</label><select name="dept" class="form-select"><option value="0">Semua</option>
    <?php foreach ($depts as $d): ?><option value="<?= $d['department_id'] ?>" <?= (int)$dept === (int)$d['department_id'] ? 'selected' : '' ?>><?= e($d['department_name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="belum" value="1" id="belum" <?= $inc ? 'checked' : '' ?>><label class="form-check-label small" for="belum">Gaji belum lengkap</label></div></div>
  <div class="col-md-3 d-flex gap-2"><button class="btn btn-red">Filter</button><a class="btn btn-outline-secondary" href="index.php?action=hrd_employees">Reset</a></div>
</form>

<div class="card-soft p-3"><div class="table-responsive"><table class="table align-middle mb-0">
<thead><tr><th>NIK</th><th>Nama</th><th>Departemen</th><th class="text-end">Gaji Pokok</th><th class="text-end">Tunjangan</th><th class="text-end">Upah/Jam</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): $gp = (float)$r['gaji_pokok']; $up = ($gp + (float)$r['tunjangan_tetap']) / $divisor; ?>
<tr><td><?= e($r['nik']) ?></td><td><?= e($r['nama_lengkap']) ?><br><small class="text-muted"><?= e($r['jabatan']) ?></small></td><td><?= e($r['department_name']) ?></td>
<td class="text-end"><?= $gp > 0 ? rupiah($gp) : '<span class="badge bg-warning text-dark">Belum diisi</span>' ?></td>
<td class="text-end"><?= rupiah($r['tunjangan_tetap']) ?></td><td class="text-end"><?= rupiah($up) ?></td>
<td class="text-end"><a class="btn btn-sm btn-outline-secondary" href="index.php?action=hrd_employee_edit&id=<?= (int)$r['employee_id'] ?>"><i class="bi bi-pencil"></i> Ubah</a></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4">Tidak ada karyawan yang cocok.</td></tr><?php endif; ?>
</tbody></table></div>
<?php if (count($rows) >= 500): ?><small class="text-muted">Menampilkan 500 data pertama; persempit pencarian.</small><?php endif; ?></div>
<script>
const DIV = <?= (int)$divisor ?>, fmt = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');
const gp = document.getElementById('n_gp'), tj = document.getElementById('n_tj'), up = document.getElementById('n_upah');
const upd = () => up.textContent = fmt(((parseFloat(gp.value) || 0) + (parseFloat(tj.value) || 0)) / DIV);
gp.addEventListener('input', upd); tj.addEventListener('input', upd);
</script>
