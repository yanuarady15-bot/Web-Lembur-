<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Login - WebPKU1</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet"></head>
<body class="login"><div class="login-card">
  <div class="login-head"><div class="logo"><img src="assets/img/logo.png" alt="Logo PT PKU 1" style="width:58px;height:58px;max-width:100%;object-fit:contain;display:block"></div><h5 class="fw-bold mb-0">WebPKU1</h5>
    <small>Sistem Penjadwalan &amp; Lembur PT PKU 1</small></div>
  <form method="post" action="index.php?action=login" class="p-4"><?= csrf_field() ?>
    <?php if (!empty($flash)): ?><div class="alert alert-<?= e($flash['t']) ?> py-2 small"><?= e($flash['m']) ?></div><?php endif; ?>
    <div class="input-group mb-3"><span class="input-group-text"><i class="bi bi-person"></i></span>
      <input name="username" class="form-control" placeholder="Username" required autofocus autocomplete="username"></div>
    <div class="input-group mb-4"><span class="input-group-text"><i class="bi bi-lock"></i></span>
      <input type="password" name="password" class="form-control" placeholder="Password" required autocomplete="current-password"></div>
    <button class="btn btn-red w-100 py-2 fw-semibold">Masuk</button>
  </form></div></body></html>
