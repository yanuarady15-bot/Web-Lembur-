<div class="card-soft p-4" style="max-width:560px">
<form method="post"><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int)$x['user_id'] ?>">
 <label class="form-label small">Nama lengkap</label><input class="form-control mb-2" name="nama_lengkap" value="<?= e($x['nama_lengkap']) ?>" required>
 <label class="form-label small">NIK</label><input class="form-control mb-2" name="nik" value="<?= e($x['nik']) ?>">
 <label class="form-label small">Username</label><input class="form-control mb-2" name="username" value="<?= e($x['username']) ?>" required>
 <label class="form-label small">Password baru <span class="text-muted">(kosongkan bila tidak diganti)</span></label>
 <input class="form-control mb-2" type="password" name="password" minlength="8" autocomplete="new-password">
 <label class="form-label small">Role <?= $self ? '<span class="text-muted">(tidak dapat mengubah role akun sendiri)</span>' : '' ?></label>
 <select class="form-select mb-2" name="role_id" <?= $self ? 'disabled' : '' ?>><?php foreach ($roles as $r): ?><option value="<?= $r['role_id'] ?>" <?= (int)$r['role_id']===(int)$x['role_id']?'selected':'' ?>><?= e($r['role_name']) ?></option><?php endforeach; ?></select>
 <?php if ($self): ?><input type="hidden" name="role_id" value="<?= (int)$x['role_id'] ?>"><?php endif; ?>
 <label class="form-label small">Departemen</label>
 <select class="form-select mb-2" name="department_id"><option value="">-</option><?php foreach ($depts as $d): ?><option value="<?= $d['department_id'] ?>" <?= (int)$d['department_id']===(int)$x['department_id']?'selected':'' ?>><?= e($d['department_name']) ?></option><?php endforeach; ?></select>
 <label class="form-label small">Jabatan</label><input class="form-control mb-3" name="jabatan" value="<?= e($x['jabatan']) ?>">
 <div class="d-flex gap-2"><button class="btn btn-red">Simpan</button><a class="btn btn-outline-secondary" href="index.php?action=admin_users">Batal</a></div>
</form></div>
