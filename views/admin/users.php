<div class="row g-3">
<div class="col-lg-4"><div class="card-soft p-3"><h6 class="fw-bold">Tambah Pengguna</h6>
<form method="post"><?= csrf_field() ?>
 <input class="form-control mb-2" name="nama_lengkap" placeholder="Nama lengkap" required>
 <input class="form-control mb-2" name="nik" placeholder="NIK (opsional)">
 <input class="form-control mb-2" name="username" placeholder="Username" required>
 <input class="form-control mb-2" type="password" name="password" placeholder="Password (min. 8 karakter)" minlength="8" required>
 <select class="form-select mb-2" name="role_id" required><?php foreach ($roles as $r): ?><option value="<?= $r['role_id'] ?>"><?= e($r['role_name']) ?></option><?php endforeach; ?></select>
 <select class="form-select mb-2" name="department_id"><option value="">- Departemen -</option><?php foreach ($depts as $d): ?><option value="<?= $d['department_id'] ?>"><?= e($d['department_name']) ?></option><?php endforeach; ?></select>
 <input class="form-control mb-3" name="jabatan" placeholder="Jabatan">
 <button class="btn btn-red w-100">Simpan</button></form></div></div>
<div class="col-lg-8"><div class="card-soft p-3"><div class="table-responsive"><table class="table align-middle mb-0">
<thead><tr><th>Nama</th><th>Username</th><th>Role</th><th>Departemen</th><th>Status</th><th class="text-end">Aksi</th></tr></thead><tbody>
<?php foreach ($users as $x): ?><tr><td><?= e($x['nama_lengkap']) ?></td><td><?= e($x['username']) ?></td><td><?= e($x['role_name']) ?></td>
<td><?= e($x['department_name']) ?></td>
<td><span class="badge bg-<?= $x['status']==='aktif'?'success':'secondary' ?>"><?= e($x['status']) ?></span></td>
<td class="text-end text-nowrap">
 <a class="btn btn-sm btn-outline-secondary" href="index.php?action=admin_user_edit&id=<?= $x['user_id'] ?>"><i class="bi bi-pencil"></i> Ubah</a>
 <form method="post" action="index.php?action=admin_toggle_user" class="d-inline"><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= $x['user_id'] ?>">
  <button class="btn btn-sm btn-outline-warning"><?= $x['status']==='aktif'?'Blokir':'Aktifkan' ?></button></form>
 <form method="post" action="index.php?action=admin_delete_user" class="d-inline" onsubmit="return confirm('Hapus akun <?= e(addslashes($x['username'])) ?>? Tindakan ini tidak dapat dibatalkan.')"><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= $x['user_id'] ?>">
  <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Hapus</button></form></td></tr>
<?php endforeach; ?></tbody></table></div></div></div></div>
