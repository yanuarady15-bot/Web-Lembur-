<?php /** vars: $x,$depts,$divisor */ ?>
<div class="card-soft p-4" style="max-width:720px">
  <h6 class="fw-bold mb-3">Ubah Data Karyawan</h6>
  <div class="alert alert-warning rounded-4 small"><i class="bi bi-exclamation-triangle-fill"></i> Perubahan gaji pokok/tunjangan berlaku untuk <b>seluruh perhitungan payroll karyawan ini, termasuk periode yang sudah lewat</b>, karena upah dihitung dari data saat ini. Perubahan dicatat di Audit Log.</div>
  <form method="post" class="row g-2"><?= csrf_field() ?>
    <div class="col-md-4"><label class="form-label small">NIK *</label><input name="nik" class="form-control" maxlength="30" value="<?= e($x['nik']) ?>" required></div>
    <div class="col-md-8"><label class="form-label small">Nama lengkap *</label><input name="nama_lengkap" class="form-control" value="<?= e($x['nama_lengkap']) ?>" required></div>
    <div class="col-md-6"><label class="form-label small">Departemen</label><select name="department_id" class="form-select"><option value="">-</option>
      <?php foreach ($depts as $d): ?><option value="<?= $d['department_id'] ?>" <?= (int)$d['department_id'] === (int)$x['department_id'] ? 'selected' : '' ?>><?= e($d['department_name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-6"><label class="form-label small">Jabatan</label><input name="jabatan" class="form-control" value="<?= e($x['jabatan']) ?>"></div>
    <div class="col-md-4"><label class="form-label small">Gaji pokok (Rp)</label><input type="number" step="0.01" min="0" name="gaji_pokok" id="e_gp" class="form-control" value="<?= e((float)$x['gaji_pokok']) ?>"></div>
    <div class="col-md-4"><label class="form-label small">Tunjangan tetap (Rp)</label><input type="number" step="0.01" min="0" name="tunjangan_tetap" id="e_tj" class="form-control" value="<?= e((float)$x['tunjangan_tetap']) ?>"></div>
    <div class="col-md-4"><label class="form-label small">Upah per jam</label><div class="form-control bg-light" id="e_upah">-</div></div>
    <div class="col-12 small text-muted">Upah/jam = (gaji pokok + tunjangan tetap) ÷ <?= (int)$divisor ?>. Ketik angka tanpa titik ribuan.</div>
    <div class="col-12 d-flex gap-2 mt-2"><button class="btn btn-red">Simpan</button><a href="index.php?action=hrd_employees" class="btn btn-outline-secondary">Batal</a></div>
  </form></div>
<script>
const DIV = <?= (int)$divisor ?>, gp = document.getElementById('e_gp'), tj = document.getElementById('e_tj'), up = document.getElementById('e_upah');
const upd = () => up.textContent = 'Rp ' + Math.round(((parseFloat(gp.value) || 0) + (parseFloat(tj.value) || 0)) / DIV).toLocaleString('id-ID');
gp.addEventListener('input', upd); tj.addEventListener('input', upd); upd();
</script>
