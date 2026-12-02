<?php
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Overtime.php';
require_once __DIR__ . '/../models/AuditLog.php';

class AdminController
{
    public static function dashboard(): void {
        render('admin/dashboard', ['title'=>'Dashboard Admin','stat'=>Overtime::countByStatus(),
            'queue'=>Overtime::pending(),'jmlUser'=>count(User::all())]);
    }
    public static function users(): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            $d = array_map('trim', $_POST);
            if ($d['nama_lengkap']==='' || $d['username']==='' || strlen($d['password']) < 8) {
                flash('Nama, username wajib diisi dan password minimal 8 karakter.', 'danger'); redirect('admin_users');
            }
            try { User::create($d); AuditLog::record('USER_TAMBAH', 'Akun baru: ' . $d['username']); flash('Pengguna berhasil ditambahkan.'); }
            catch (PDOException $ex) { flash('Username sudah dipakai.', 'danger'); }
            redirect('admin_users');
        }
        render('admin/users', ['title'=>'Manajemen Pengguna','users'=>User::all(),'roles'=>User::roles(),'depts'=>User::departments()]);
    }
    public static function editUser(): void {
        $id = (int)($_GET['id'] ?? $_POST['user_id'] ?? 0); $x = User::find($id);
        if (!$x) { flash('Pengguna tidak ditemukan.', 'danger'); redirect('admin_users'); }
        $self = $id === current_user()['user_id'];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            $d = array_map('trim', $_POST);
            if ($d['nama_lengkap']==='' || $d['username']==='' || ($d['password']!=='' && strlen($d['password']) < 8)) {
                flash('Nama dan username wajib diisi; password baru minimal 8 karakter (kosongkan bila tidak diganti).', 'danger');
                redirect('admin_user_edit', ['id'=>$id]);
            }
            if ($self) $d['role_id'] = $x['role_id']; // tidak boleh mengubah role akun sendiri
            try {
                User::update($id, $d);
                if ($self) { $_SESSION['user']['nama'] = $d['nama_lengkap']; $_SESSION['user']['username'] = $d['username']; }
                AuditLog::record('USER_UBAH', 'Ubah akun #' . $id . ' (' . $d['username'] . ')' . ($d['password']!=='' ? ', password diganti' : ''));
                flash('Data pengguna diperbarui.'); redirect('admin_users');
            } catch (PDOException $ex) { flash('Username sudah dipakai.', 'danger'); redirect('admin_user_edit', ['id'=>$id]); }
        }
        render('admin/user_edit', ['title'=>'Ubah Pengguna','x'=>$x,'self'=>$self,'roles'=>User::roles(),'depts'=>User::departments()]);
    }
    public static function toggleUser(): void {
        csrf_verify(); $id = (int)($_POST['user_id'] ?? 0);
        if ($id === current_user()['user_id']) { flash('Tidak dapat memblokir akun sendiri.', 'danger'); redirect('admin_users'); }
        User::toggleStatus($id); AuditLog::record('USER_STATUS', 'Ubah status akun #' . $id);
        flash('Status akun diperbarui.'); redirect('admin_users');
    }
    public static function deleteUser(): void {
        csrf_verify(); $id = (int)($_POST['user_id'] ?? 0); $x = User::find($id);
        if (!$x) { flash('Pengguna tidak ditemukan.', 'danger'); redirect('admin_users'); }
        if ($id === current_user()['user_id']) { flash('Tidak dapat menghapus akun sendiri.', 'danger'); redirect('admin_users'); }
        try { User::delete($id); AuditLog::record('USER_HAPUS', 'Hapus akun #' . $id . ' (' . $x['username'] . ')'); flash('Akun dihapus.'); }
        catch (PDOException $e) { flash('Akun tidak dapat dihapus karena sudah memiliki riwayat SPKL. Gunakan tombol Blokir untuk menonaktifkannya.', 'danger'); }
        redirect('admin_users');
    }
    public static function departments(): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify(); $n = trim($_POST['department_name'] ?? '');
            if ($n === '') flash('Nama divisi wajib diisi.', 'danger');
            else { try { User::addDepartment($n); AuditLog::record('DIVISI_TAMBAH', $n); flash('Divisi ditambahkan.'); } catch (PDOException $e) { flash('Divisi sudah ada.', 'danger'); } }
            redirect('admin_departments');
        }
        render('admin/departments', ['title'=>'Divisi / Departemen','depts'=>User::departmentUsage()]);
    }
    public static function renameDepartment(): void {
        csrf_verify(); $id = (int)($_POST['department_id'] ?? 0); $n = trim($_POST['department_name'] ?? '');
        if ($n === '') { flash('Nama divisi wajib diisi.', 'danger'); redirect('admin_departments'); }
        try { User::renameDepartment($id, $n); AuditLog::record('DIVISI_UBAH', 'Divisi #' . $id . ' diubah menjadi ' . $n); flash('Nama divisi diperbarui.'); }
        catch (PDOException $e) { flash('Nama divisi sudah dipakai.', 'danger'); }
        redirect('admin_departments');
    }
    public static function deleteDepartment(): void {
        csrf_verify(); $id = (int)$_POST['department_id'];
        try { User::deleteDepartment($id); AuditLog::record('DIVISI_HAPUS', 'Divisi #' . $id); flash('Divisi dihapus.'); }
        catch (PDOException $e) { flash('Divisi tidak dapat dihapus karena masih dipakai pengajuan SPKL.', 'danger'); }
        redirect('admin_departments');
    }
    public static function audit(): void {
        $ok = fn($d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$d);
        $aksi = trim($_GET['aksi'] ?? ''); $user = trim($_GET['user'] ?? '');
        $from = $ok($_GET['from'] ?? '') ? $_GET['from'] : null; $to = $ok($_GET['to'] ?? '') ? $_GET['to'] : null;
        render('admin/audit', ['title'=>'Audit Log','rows'=>AuditLog::search($aksi ?: null, $user ?: null, $from, $to),
            'actions'=>AuditLog::actions(),'integrity'=>AuditLog::verify(),'f'=>['aksi'=>$aksi,'user'=>$user,'from'=>$from,'to'=>$to]]);
    }
}
