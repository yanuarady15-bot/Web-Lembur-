<?php
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/AuditLog.php';

class AuthController
{
    public static function login(): void {
        if (current_user()) redirect('home');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            $now = time();
            if (($_SESSION['login_fail'] ?? 0) >= 5 && $now - ($_SESSION['login_last'] ?? 0) < 60) {
                flash('Terlalu banyak percobaan. Coba lagi dalam 1 menit.', 'danger'); redirect('login');
            }
            $uname = trim($_POST['username'] ?? '');
            $u = User::findByUsername($uname);
            if ($u && $u['status'] === 'aktif' && password_verify($_POST['password'] ?? '', $u['password'])) {
                session_regenerate_id(true);
                $_SESSION['user'] = ['user_id'=>(int)$u['user_id'],'nama'=>$u['nama_lengkap'],'username'=>$u['username'],
                    'role_id'=>(int)$u['role_id'],'role'=>$u['role_name'],'department_id'=>$u['department_id'],'jabatan'=>$u['jabatan']];
                unset($_SESSION['login_fail']);
                AuditLog::record('LOGIN', 'Login berhasil');
                redirect('home');
            }
            $_SESSION['login_fail'] = ($_SESSION['login_fail'] ?? 0) + 1; $_SESSION['login_last'] = $now;
            AuditLog::record('LOGIN_GAGAL', $u && $u['status'] === 'blokir' ? 'Akun diblokir' : 'Kredensial salah', $uname);
            flash($u && $u['status'] === 'blokir' ? 'Akun Anda diblokir.' : 'Username atau password salah.', 'danger');
            redirect('login');
        }
        render('auth/login', ['flash' => flash()], false);
    }
    public static function logout(): void {
        if (current_user()) AuditLog::record('LOGOUT', 'Logout');
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $c = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $c['path'], $c['domain'], (bool)$c['secure'], (bool)$c['httponly']);
        }
        session_destroy(); session_start(); flash('Anda telah keluar.', 'success'); redirect('login');
    }
    public static function home(): void {
        $map = [1=>'admin_dashboard', 2=>'manager_dashboard', 3=>'dirops_dashboard', 4=>'hrd_dashboard'];
        redirect($map[current_user()['role_id']] ?? 'logout');
    }
}
