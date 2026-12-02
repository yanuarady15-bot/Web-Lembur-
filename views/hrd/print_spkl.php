<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>SPKL <?= e($r['nomor_pengajuan']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="assets/css/style.css" rel="stylesheet"></head>
<body><div class="text-center mt-3 no-print"><button class="btn btn-red" onclick="window.print()">Cetak</button></div>
<div class="sheet">
 <div class="kop"><div class="logo"><img src="assets/img/logo.png" alt="Logo PT PKU 1" style="width:60px;height:60px;max-width:100%;object-fit:contain;display:block"></div><div><h5 class="fw-bold mb-0">PT PERKEBUNAN KALTIM UTAMA 1</h5><small>Perkebunan Kelapa Sawit</small></div></div>
 <h5 class="text-center fw-bold text-decoration-underline mb-0">SURAT PERINTAH KERJA LEMBUR (SPKL)</h5>
 <p class="text-center mb-3">Nomor: <?= e($r['nomor_pengajuan']) ?></p>
 <table class="mb-3" style="font-size:.92rem"><tr><td width="150">Departemen</td><td>: <?= e($r['department_name']) ?></td></tr>
  <tr><td>Hari / Tanggal</td><td>: <?= e(tgl_id($r['tanggal_lembur'])) ?> (<?= $r['jenis_hari']==='HK'?'Hari Kerja':'Hari Libur' ?>)</td></tr>
  <tr><td>Waktu</td><td>: <?= e(substr($r['jam_mulai'],0,5)) ?> s/d <?= e(substr($r['jam_selesai'],0,5)) ?> (<?= $durasi ?> jam)</td></tr>
  <tr><td>Uraian Pekerjaan</td><td>: <?= e($r['alasan']) ?></td></tr></table>
 <table class="t"><thead><tr><th width="40">No</th><th>NIK</th><th>Nama</th><th>Jabatan</th><th width="90">Paraf</th></tr></thead><tbody>
 <?php foreach ($emps as $i=>$x): ?><tr><td class="text-center"><?= $i+1 ?></td><td><?= e($x['nik']) ?></td><td><?= e($x['nama_lengkap']) ?></td><td><?= e($x['jabatan']) ?></td><td></td></tr><?php endforeach; ?></tbody></table>
 <div class="ttd"><div>Diajukan,<div class="sp"></div><u><?= e($r['manager_nama']) ?></u><br>Manager</div>
  <div>Diperiksa,<div class="sp"></div><u>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</u><br>Staff HRD</div>
  <div>Disetujui,<div class="sp"></div><u>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</u><br>Direktur Operasional</div></div>
</div></body></html>
