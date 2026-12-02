<form method="post" class="row g-3" id="spklForm"><?= csrf_field() ?>
<div class="col-lg-5"><div class="card-soft p-3">
 <h6 class="fw-bold">Detail Lembur</h6>
 <label class="form-label small">Departemen</label>
 <select name="department_id" class="form-select mb-2"><?php foreach ($depts as $d): ?><option value="<?= $d['department_id'] ?>" <?= (int)$d['department_id']===(int)($me['department_id']??0)?'selected':'' ?>><?= e($d['department_name']) ?></option><?php endforeach; ?></select>
 <div class="row g-2 mb-2"><div class="col-7"><label class="form-label small">Tanggal</label><input type="date" name="tanggal_lembur" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
 <div class="col-5"><label class="form-label small">Jenis hari</label><select name="jenis_hari" class="form-select"><option value="HK">Hari Kerja</option><option value="HL">Hari Libur</option></select></div></div>
 <div class="row g-2 mb-2"><div class="col"><label class="form-label small">Mulai</label><input type="time" name="jam_mulai" class="form-control" required></div>
 <div class="col"><label class="form-label small">Selesai</label><input type="time" name="jam_selesai" class="form-control" required></div></div>
 <label class="form-label small">Uraian pekerjaan</label><textarea name="alasan" rows="4" class="form-control mb-3" required></textarea>
 <button class="btn btn-red w-100"><i class="bi bi-send"></i> Ajukan SPKL (<span id="cnt">0</span> karyawan)</button>
</div></div>
<div class="col-lg-7"><div class="card-soft p-3">
 <div class="d-flex justify-content-between mb-2"><h6 class="fw-bold m-0">Pilih Karyawan</h6>
 <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="collapse" data-bs-target="#quick"><i class="bi bi-person-plus"></i> Quick Add</button></div>
 <div id="quick" class="collapse mb-3"><div class="p-3 rounded-4 bg-light"><div class="row g-2">
  <div class="col-6"><input id="q_nik" class="form-control form-control-sm" placeholder="NIK"></div>
  <div class="col-6"><input id="q_nama" class="form-control form-control-sm" placeholder="Nama lengkap"></div>
  <div class="col-6"><input id="q_jab" class="form-control form-control-sm" placeholder="Jabatan"></div>
  <div class="col-6"><select id="q_dept" class="form-select form-select-sm"><option value="">Departemen</option><?php foreach ($depts as $d): ?><option value="<?= $d['department_id'] ?>"><?= e($d['department_name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-6"><input id="q_gp" type="number" class="form-control form-control-sm" placeholder="Gaji pokok (untuk upah lembur)"></div>
  <div class="col-6"><input id="q_tj" type="number" class="form-control form-control-sm" placeholder="Tunjangan tetap"></div>
  <div class="col-12"><button type="button" id="q_save" class="btn btn-sm btn-red">Simpan &amp; pilih</button> <small id="q_msg" class="text-danger"></small></div></div></div></div>
 <input id="search" class="form-control mb-2" placeholder="Cari nama / NIK / jabatan...">
 <div class="emp-list" id="empList">
 <?php foreach ($employees as $x): ?>
  <label class="emp-item" data-s="<?= e(strtolower($x['nama_lengkap'].' '.$x['nik'].' '.$x['jabatan'])) ?>">
   <input type="checkbox" class="form-check-input" name="employees[]" value="<?= $x['employee_id'] ?>">
   <span><b><?= e($x['nama_lengkap']) ?></b><br><small class="text-muted"><?= e($x['nik']) ?> • <?= e($x['jabatan']) ?> • <?= e($x['department_name']) ?></small></span></label>
 <?php endforeach; ?></div>
</div></div></form>
<script>
const csrf = <?= json_encode(csrf_token()) ?>, list = document.getElementById('empList'), cnt = document.getElementById('cnt');
const upd = () => cnt.textContent = list.querySelectorAll('input:checked').length;
list.addEventListener('change', upd);
document.getElementById('search').addEventListener('input', ev => {
  const q = ev.target.value.toLowerCase();
  list.querySelectorAll('.emp-item').forEach(i => i.style.display = i.dataset.s.includes(q) ? '' : 'none');
});
document.getElementById('q_save').addEventListener('click', async () => {
  const f = new FormData(), g = id => document.getElementById(id).value, msg = document.getElementById('q_msg');
  f.append('csrf', csrf); f.append('nik', g('q_nik')); f.append('nama_lengkap', g('q_nama')); f.append('jabatan', g('q_jab'));
  f.append('department_id', g('q_dept')); f.append('gaji_pokok', g('q_gp') || 0); f.append('tunjangan_tetap', g('q_tj') || 0);
  const res = await fetch('index.php?action=manager_quick_add', {method: 'POST', body: f}), j = await res.json();
  if (!res.ok) { msg.textContent = j.error || 'Gagal menyimpan.'; return; }
  msg.className = j.warning ? 'text-warning' : 'text-danger'; msg.textContent = j.warning || '';
  const x = j.employee, lb = document.createElement('label'); lb.className = 'emp-item';
  lb.dataset.s = (x.nama_lengkap + ' ' + x.nik + ' ' + (x.jabatan || '')).toLowerCase();
  const cb = Object.assign(document.createElement('input'), {type: 'checkbox', name: 'employees[]', value: x.employee_id, checked: true});
  cb.className = 'form-check-input';
  const sp = document.createElement('span'), b = document.createElement('b'), sm = document.createElement('small');
  b.textContent = x.nama_lengkap; sm.className = 'text-muted'; sm.textContent = x.nik + ' • ' + (x.jabatan || '') + ' • ' + (x.department_name || '');
  sp.append(b, document.createElement('br'), sm); lb.append(cb, sp); list.prepend(lb); upd();
  ['q_nik','q_nama','q_jab','q_gp','q_tj'].forEach(id => document.getElementById(id).value = '');
});
</script>
