IMPLEMENTASI FITUR LAPORAN PKL HADIR+

File yang diperbarui:
1. dashboard.php  - menambahkan menu Laporan untuk role murid, guru, dan admin.
2. laporan.php    - halaman filter periode dan laporan cetak.

CARA MEMASANG:
1. Backup dashboard.php lama.
2. Ganti dashboard.php di root project dengan dashboard.php dari paket ini.
3. Salin laporan.php ke root project (sejajar dengan dashboard.php).
4. Pastikan folder includes/ dan file includes/auth.php tetap ada di project asli.
5. Login sebagai murid/guru/admin. Menu Laporan akan muncul pada navigasi.
6. Pilih tanggal awal dan akhir, lalu klik "Buat PDF / Cetak Laporan".
7. Pada dialog cetak browser, pilih tujuan "Save as PDF" lalu simpan.

ISI LAPORAN:
- Ringkasan status hadir, telat, izin, sakit, dan alpha.
- Detail absensi: tanggal, nama, NIS/NIP, kelas, Check-In, Check-Out, status, catatan.
- Riwayat pengajuan izin dan hasil verifikasi.
- Log aktivitas sistem (activity_logs).
- Riwayat login, logout, login gagal, dan perpindahan role (auth_role_logs).

BATASAN AKSES:
- Murid: hanya baris data miliknya sendiri.
- Guru: absensi dan pengajuan izin untuk kelas yang terdaftar pada teacher_classes; log terkait dibatasi ke akun guru/aktivitas pada kelas binaannya.
- Admin: seluruh data pada rentang tanggal yang dipilih.

CATATAN PDF:
Implementasi menggunakan fitur Print browser, bukan generator PDF server-side. Ini menghindari ketergantungan Dompdf/TCPDF/Composer. Untuk hasil PDF, pilih "Save as PDF" di dialog cetak. Layout cetak diatur A4 landscape.

KOMPATIBILITAS:
Kode menggunakan tabel dan kolom yang ditemukan di database.sql yang diunggah: attendances, leave_requests, activity_logs, auth_role_logs, users, classes, teacher_classes. Tidak ada perubahan skema database yang diperlukan.

PENTING:
Folder includes/ dan views/ tidak termasuk pada file upload yang tersedia saat implementasi. Karena itu file laporan dibuat sebagai halaman mandiri dan tidak mengubah file view per-role. Uji coba runtime tetap perlu dilakukan pada project lengkap yang memiliki includes/auth.php dan koneksi database aktif.
