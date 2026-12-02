<div class="row g-3">
<div class="col-lg-4"><div class="card-soft p-3"><h6 class="fw-bold">Tambah Divisi</h6>
<form method="post"><?= csrf_field() ?><input class="form-control mb-3" name="department_name" placeholder="Nama divisi / departemen" required>
<button class="btn btn-red w-100">Tambah</button></form></div></div>
<div class="col-lg-8"><div class="card-soft p-3"><table class="table align-middle mb-0"><thead><tr><th>Divisi (ubah nama langsung)</th><th>Karyawan</th><th></th></tr></thead><tbody>
<?php foreach ($depts as $d): ?><tr>
<td><form method="post" action="index.php?action=admin_rename_dept" class="d-flex gap-2"><?= csrf_field() ?><input type="hidden" name="department_id" value="<?= $d['department_id'] ?>">
 <input class="form-control form-control-sm" name="department_name" value="<?= e($d['department_name']) ?>" required>
 <button class="btn btn-sm btn-outline-secondary" title="Simpan nama"><i class="bi bi-check-lg"></i></button></form></td>
<td><?= (int)$d['jml_karyawan'] ?></td>
<td class="text-end"><form method="post" action="index.php?action=admin_delete_dept" onsubmit="return confirm('Hapus divisi ini?')"><?= csrf_field() ?>
<input type="hidden" name="department_id" value="<?= $d['department_id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></td></tr>
<?php endforeach; ?></tbody></table></div></div></div>
