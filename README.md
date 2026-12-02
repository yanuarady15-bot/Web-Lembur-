# WebPKU1 – Penjadwalan & Perhitungan Lembur PT PKU 1
PHP 8+ (native MVC-like), MySQL, Bootstrap 5.

## Instalasi
1. `mysql -u root -p < database/schema.sql`
2. `mysql -u root -p < database/seed_employees.sql`  (138 karyawan dari file payroll Mei–Juni 2026, lengkap gaji pokok & tunjangan tetap)
3. Atur kredensial DB di `config/database.php` (atau env `DB_HOST/DB_NAME/DB_USER/DB_PASS`).
4. `php setup.php` → membuat akun `admin`, `manager`, `dirops`, `hrd` (password awal `pku1@2026`). **Hapus setup.php & ganti password.**
5. Jalankan: `php -S localhost:8000` lalu buka http://localhost:8000

## Aturan lembur (hasil analisis Excel)
Upah/jam = (Gaji Pokok + Tunjangan Tetap) / 173. Hari Kerja: jam ke-1 ×1,5; berikutnya ×2.
Hari Libur: 7 jam ×2, jam ke-8 ×3, ke-9+ ×4. Ubah di `config/payroll.php`.

## Versi 2 - fitur tambahan (sesuai Dokumen UAT)
- Konfirmasi logout, header anti-cache (tombol Back setelah logout tidak menampilkan halaman lama)
- Super Admin: ubah & hapus pengguna, ubah nama divisi, **Audit Log** (rantai hash, hanya-tambah)
- DirOps: alasan penolakan wajib; Manager menerima notifikasi (badge + banner) beserta alasannya
- PDF Surat Perintah Lembur dibuat otomatis saat disetujui (disimpan di `storage/spkl/`), unduh oleh Manager/HRD/DirOps
- HRD: ekspor laporan per bulan payroll ke Excel (.xlsx, 2 sheet), PDF, dan CSV

### Upgrade dari versi lama
Impor `database/migration_v2.sql` pada database yang sudah ada (instalasi baru cukup `schema.sql`).
Opsional: `database/audit_triggers_optional.sql`.

### Kebutuhan PHP
PHP 7.4+, ekstensi: pdo_mysql, mbstring, iconv, zip (untuk Excel). Folder `storage/spkl/` harus bisa ditulis web server.

## Data Karyawan (v2.1)
Menu **Data Karyawan** (Staff HRD): tambah/ubah NIK, nama, departemen, jabatan, gaji pokok, tunjangan tetap. Karyawan bergaji 0 diberi peringatan di menu, halaman Payroll, dan Quick Add Manager. Perubahan gaji dicatat di Audit Log (KARYAWAN_UBAH) dan berlaku untuk seluruh perhitungan payroll (tidak ada riwayat gaji per periode). Tidak perlu migrasi database.
