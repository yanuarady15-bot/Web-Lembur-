<?php
require_once __DIR__ . '/../models/Overtime.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/AuditLog.php';

class ManagerController
{
    public static function dashboard(): void {
        $uid = current_user()['user_id'];
        render('manager/dashboard', ['title'=>'Dashboard Manager','rows'=>Overtime::byManager($uid),'unread'=>Overtime::unreadForManager($uid)]);
    }
    public static function markRead(): void {
        csrf_verify(); Overtime::markRead(current_user()['user_id']); redirect('manager_dashboard');
    }
    public static function create(): void {
        $me = current_user();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            $d = [
                'department_id'  => (int)($_POST['department_id'] ?? 0),
                'tanggal_lembur' => $_POST['tanggal_lembur'] ?? '',
                'jenis_hari'     => ($_POST['jenis_hari'] ?? 'HK') === 'HL' ? 'HL' : 'HK',
                'jam_mulai'      => $_POST['jam_mulai'] ?? '',
                'jam_selesai'    => $_POST['jam_selesai'] ?? '',
                'alasan'         => trim($_POST['alasan'] ?? ''),
                'manager_id'     => $me['user_id'],
            ];
            $emps = $_POST['employees'] ?? [];
            $okTgl = (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['tanggal_lembur']);
            $okJam = preg_match('/^\d{2}:\d{2}$/', $d['jam_mulai']) && preg_match('/^\d{2}:\d{2}$/', $d['jam_selesai']);
            if (!$okTgl || !$okJam || $d['alasan'] === '' || !is_array($emps) || !$emps || $d['jam_mulai'] === $d['jam_selesai']) {
                flash('Lengkapi tanggal, jam (mulai ≠ selesai), uraian pekerjaan, dan pilih minimal 1 karyawan.', 'danger');
                redirect('manager_create');
            }
            $id = Overtime::create($d, $emps);
            $r = Overtime::find($id);
            AuditLog::record('SPKL_AJUKAN', ($r['nomor_pengajuan'] ?? '#' . $id) . ' - ' . count($emps) . ' karyawan, ' . $d['tanggal_lembur']);
            flash('SPKL berhasil diajukan dan menunggu persetujuan Direktur.');
            redirect('manager_dashboard');
        }
        render('manager/create_request', ['title'=>'Ajukan SPKL','employees'=>Overtime::employees(),'depts'=>User::departments(),'me'=>$me]);
    }
    /** AJAX: tambah karyawan cepat. Mengembalikan JSON. */
    public static function quickAddEmployee(): void {
        csrf_verify(); header('Content-Type: application/json; charset=utf-8');
        $nik = trim($_POST['nik'] ?? ''); $nama = trim($_POST['nama_lengkap'] ?? '');
        if ($nik === '' || $nama === '') { http_response_code(422); echo json_encode(['error'=>'NIK dan nama wajib diisi.']); return; }
        try {
            $emp = Overtime::addEmployee($nik, $nama, (int)($_POST['department_id'] ?? 0) ?: null, trim($_POST['jabatan'] ?? ''),
                max(0, (float)($_POST['gaji_pokok'] ?? 0)), max(0, (float)($_POST['tunjangan_tetap'] ?? 0)));
            AuditLog::record('KARYAWAN_TAMBAH', $nik . ' - ' . $nama);
            echo json_encode(['ok'=>true,'employee'=>$emp,'warning'=>((float)$emp['gaji_pokok'] <= 0 ? 'Gaji belum diisi - upah lembur Rp 0 sampai HRD melengkapinya.' : null)]);
        } catch (PDOException $e) { http_response_code(409); echo json_encode(['error'=>'NIK sudah terdaftar.']); }
    }
    public static function detail(): void {
        $r = Overtime::find((int)($_GET['id'] ?? 0));
        if (!$r || (int)$r['manager_id'] !== current_user()['user_id']) { flash('Data tidak ditemukan.', 'danger'); redirect('manager_dashboard'); }
        render('manager/detail', ['title'=>'Detail SPKL','r'=>$r,'emps'=>Overtime::employeesOf($r['request_id'])]);
    }
}
