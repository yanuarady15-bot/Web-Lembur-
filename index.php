<?php
/** Front Controller WebPKU1 */
require __DIR__ . '/core/helpers.php';
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

foreach (['Auth','Admin','Manager','DirOps','Hrd','Spkl','Employee'] as $c) require_once __DIR__ . "/controllers/{$c}Controller.php";

const R_ADMIN = 1, R_MANAGER = 2, R_DIROPS = 3, R_HRD = 4;

// action => [Controller, method, role yang diizinkan (null = publik, [] = semua yang login)]
$routes = [
  'login'              => ['AuthController','login', null],
  'logout'             => ['AuthController','logout', []],
  'home'               => ['AuthController','home', []],
  'admin_dashboard'    => ['AdminController','dashboard', [R_ADMIN]],
  'admin_users'        => ['AdminController','users', [R_ADMIN]],
  'admin_toggle_user'  => ['AdminController','toggleUser', [R_ADMIN]],
  'admin_user_edit'    => ['AdminController','editUser', [R_ADMIN]],
  'admin_delete_user'  => ['AdminController','deleteUser', [R_ADMIN]],
  'admin_rename_dept'  => ['AdminController','renameDepartment', [R_ADMIN]],
  'admin_audit'        => ['AdminController','audit', [R_ADMIN]],
  'admin_departments'  => ['AdminController','departments', [R_ADMIN]],
  'admin_delete_dept'  => ['AdminController','deleteDepartment', [R_ADMIN]],
  'manager_dashboard'  => ['ManagerController','dashboard', [R_MANAGER]],
  'manager_create'     => ['ManagerController','create', [R_MANAGER]],
  'manager_quick_add'  => ['ManagerController','quickAddEmployee', [R_MANAGER]],
  'manager_detail'     => ['ManagerController','detail', [R_MANAGER]],
  'manager_mark_read'  => ['ManagerController','markRead', [R_MANAGER]],
  'dirops_dashboard'   => ['DirOpsController','dashboard', [R_DIROPS]],
  'dirops_decide'      => ['DirOpsController','decide', [R_DIROPS]],
  'dirops_riwayat'     => ['DirOpsController','riwayat', [R_DIROPS]],
  'hrd_dashboard'      => ['HrdController','dashboard', [R_HRD]],
  'hrd_laporan'        => ['HrdController','laporan', [R_HRD]],
  'hrd_export_csv'     => ['HrdController','exportCsv', [R_HRD]],
  'hrd_payroll'        => ['HrdController','payroll', [R_HRD]],
  'hrd_export_payroll' => ['HrdController','exportPayroll', [R_HRD]],
  'hrd_export_xlsx'    => ['HrdController','exportXlsx', [R_HRD]],
  'hrd_export_pdf'     => ['HrdController','exportPdf', [R_HRD]],
  'spkl_pdf'           => ['SpklController','download', [R_MANAGER, R_DIROPS, R_HRD, R_ADMIN]],
  'hrd_print'          => ['HrdController','printSpkl', [R_HRD]],
  'hrd_employees'      => ['EmployeeController','index', [R_HRD]],
  'hrd_employee_create'=> ['EmployeeController','create', [R_HRD]],
  'hrd_employee_edit'  => ['EmployeeController','edit', [R_HRD]],
];

function checkRoleAccess(?array $roles): void {
    if ($roles === null) return;
    $u = current_user();
    if (!$u) { redirect('login'); }
    if ($roles && !in_array($u['role_id'], $roles, true)) {
        http_response_code(403); exit('Akses ditolak untuk role Anda.');
    }
}

$action = $_GET['action'] ?? (current_user() ? 'home' : 'login');
if (!isset($routes[$action])) { http_response_code(404); exit('Halaman tidak ditemukan.'); }
[$class, $method, $roles] = $routes[$action];
checkRoleAccess($roles);
$class::$method();
