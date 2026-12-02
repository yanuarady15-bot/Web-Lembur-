<?php
require_once __DIR__ . '/../../models/Overtime.php';
require_once __DIR__ . '/../../models/Employee.php';
$u = current_user(); $act = $_GET['action'] ?? '';
$menus = [
 1 => [['admin_dashboard','bi-speedometer2','Dashboard'],['admin_users','bi-people','Pengguna'],['admin_departments','bi-diagram-3','Divisi / Departemen'],['admin_audit','bi-shield-check','Audit Log']],
 2 => [['manager_dashboard','bi-house','Dashboard'],['manager_create','bi-file-earmark-plus','Ajukan SPKL']],
 3 => [['dirops_dashboard','bi-check2-square','Persetujuan SPKL'],['dirops_riwayat','bi-clock-history','Riwayat Keputusan']],
 4 => [['hrd_dashboard','bi-binoculars','Monitoring & Cetak'],['hrd_laporan','bi-file-earmark-spreadsheet','Laporan & Ekspor'],['hrd_employees','bi-person-vcard','Data Karyawan'],['hrd_payroll','bi-calculator','Payroll Lembur']],
][$u['role_id']] ?? [];
$pend = in_array($u['role_id'], [1,3], true) ? Overtime::pendingCount() : 0;
$notif = $u['role_id'] === 2 ? Overtime::unreadCount($u['user_id']) : 0;
$incomp = $u['role_id'] === 4 ? Employee::countIncomplete() : 0;
?><!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title ?? 'WebPKU1') ?> - WebPKU1</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet"></head><body>
<aside class="sidebar">
  <div class="brand"><div class="logo"><img src="assets/img/logo.png" alt="Logo PT PKU 1" style="width:38px;height:38px;max-width:100%;object-fit:contain;display:block"></div><div><b>WebPKU1</b><small>Penjadwalan &amp; Lembur PT PKU 1</small></div></div>
  <div class="role-badge"><div class="fw-semibold"><?= e($u['nama']) ?></div><span class="r"><?= e($u['role']) ?></span></div>
  <nav class="nav flex-column mt-2">
    <?php foreach ($menus as [$a,$ic,$lb]): ?>
      <a class="nav-link <?= $act===$a?'active':'' ?>" href="index.php?action=<?= e($a) ?>"><i class="bi <?= e($ic) ?>"></i><?= e($lb) ?>
        <?php if ($a==='dirops_dashboard' && $pend): ?><span class="badge bg-light text-danger"><?= $pend ?></span><?php endif; ?>
        <?php if ($a==='hrd_employees' && $incomp): ?><span class="badge bg-light text-danger" title="Gaji belum lengkap"><?= $incomp ?></span><?php endif; ?>
        <?php if ($a==='manager_dashboard' && $notif): ?><span class="badge bg-light text-danger" title="Keputusan baru"><?= $notif ?></span><?php endif; ?></a>
    <?php endforeach; ?>
  </nav>
  <a class="nav-link mt-auto" href="#" data-bs-toggle="modal" data-bs-target="#logoutModal"><i class="bi bi-box-arrow-left"></i>Keluar</a>
</aside>
<div class="modal fade" id="logoutModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-sm"><div class="modal-content" style="border-radius:20px;border:0">
  <div class="modal-body text-center p-4"><i class="bi bi-box-arrow-left text-danger" style="font-size:2.4rem"></i>
   <h6 class="fw-bold mt-2">Apakah Anda yakin ingin logout?</h6><p class="small text-muted mb-3">Anda harus login kembali untuk mengakses sistem.</p>
   <div class="d-flex gap-2"><button type="button" class="btn btn-outline-secondary w-50" data-bs-dismiss="modal">Batal</button>
   <a href="index.php?action=logout" class="btn btn-red w-50">Ya, Logout</a></div></div></div></div></div>
<main class="main">
  <div class="topbar"><h4 class="fw-bold m-0"><?= e($title ?? '') ?></h4><span class="text-muted small"><?= e(tgl_id(date('Y-m-d'))) ?></span></div>
  <?php if ($f = flash()): ?><div class="alert alert-<?= e($f['t']) ?> rounded-4"><?= e($f['m']) ?></div><?php endif; ?>
