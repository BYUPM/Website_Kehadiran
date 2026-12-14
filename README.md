# PKL Hadir+ — Sistem Absensi Siswa PKL (PHP 8+ Native, PDO MySQL, Tailwind CSS, WebRTC)

Aplikasi web absensi siswa PKL berdesain **Mobile-First PWA Look-Alike** dengan Bottom Navigation Bar di layar HP, Sidebar responsif di Desktop, Dynamic Role-Switcher instan, Live Camera Capture (WebRTC), Geolocation GPS, Verifikasi Izin dengan Thumbnail Modal, serta Super Audit Log Real-Time.

## Struktur Folder Proyek

```text
websitePKL/
├── config/
│   ├── app.php                 # Konstanta aplikasi, timezone, helper URL & JSON
│   └── database.php            # Koneksi MySQL PDO aman (prepared statements)
├── includes/
│   ├── auth.php                # Session aman, CSRF token, guard & multi-role helper
│   ├── logger.php              # Perekam auth_role_logs & activity_logs
│   └── upload.php              # Validasi MIME & penyimpanan foto ke uploads/
├── api/
│   ├── switch_role.php         # Endpoint Dynamic Role-Switcher + log perpindahan
│   ├── attendance.php          # Endpoint Check-In / Check-Out selfie + GPS
│   ├── leave.php               # Endpoint pengajuan izin + lampiran surat
│   ├── leave_review.php        # Endpoint Guru Approve/Reject pengajuan izin
│   ├── teacher_session.php     # Endpoint Guru buka/tutup sesi + selfie & foto kelas
│   ├── admin_users.php         # CRUD Pengguna & Multi-Role + log aktivitas
│   ├── admin_classes.php       # CRUD Kelas PKL + log aktivitas
│   └── audit_logs.php          # JSON feed real-time untuk Super Audit Log
├── views/
│   ├── role_murid.php          # Tampilan Dashboard Siswa PKL
│   ├── role_guru.php           # Tampilan Dashboard Guru Pembimbing
│   └── role_admin.php          # Tampilan Dashboard Admin & Super Audit Log
├── assets/
│   ├── css/app.css             # Styling tambahan PWA & safe-area mobile
│   ├── js/app.js               # Navigasi tab, Role-Switcher, Modal, GPS, Toast
│   ├── js/camera.js            # Controller WebRTC Camera (depan/belakang + canvas)
│   ├── js/roles.js             # Handler AJAX per role & polling Super Audit Log
│   └── icons/icon.svg          # Ikon aplikasi PWA
├── uploads/
│   ├── .htaccess               # Blokir eksekusi skrip PHP di folder upload
│   ├── attendance/             # Foto selfie Check-In & Check-Out siswa
│   ├── leave/                  # Lampiran foto surat izin / surat dokter
│   └── sessions/               # Foto selfie guru & dokumentasi kondisi kelas
├── database.sql                # Skema lengkap MySQL + data dummy realistis
├── manifest.webmanifest        # Manifest PWA
├── index.php                   # Entry point router
├── login.php                   # Halaman Login responsif + log auth otomatis
├── logout.php                  # Handler Logout + log auth otomatis
└── dashboard.php               # Unified Dashboard terpadu semua role
```

## Panduan Instalasi di Laragon

1. **Letakkan Proyek**
   Pastikan folder berada di `C:\laragon\www\websitePKL`.
2. **Jalankan Laragon**
   Buka Laragon, klik **Start All** agar service **Apache** dan **MySQL** berjalan.
3. **Impor Database MySQL**
   - Klik tombol **Database** di Laragon (HeidiSQL / phpMyAdmin), atau jalankan via Terminal Laragon:
     ```bash
     mysql -u root < C:\laragon\www\websitePKL\database.sql
     ```
   - File `database.sql` akan otomatis membuat database `db_absensi_pkl`, seluruh tabel, relasi foreign key, dan data dummy awal.
4. **Cek Konfigurasi Koneksi (Opsional)**
   Buka [config/database.php](config/database.php). Secara default dikonfigurasi untuk Laragon:
   - Host: `127.0.0.1`
   - Database: `db_absensi_pkl`
   - User: `root`
   - Password: *(kosong)*
5. **Buka Aplikasi di Browser**
   - Via Virtual Host Laragon: `http://websitepkl.test`
   - Atau via Localhost: `http://localhost/websitePKL`
   > **Catatan Kamera WebRTC & GPS:** Browser mengizinkan akses kamera (`getUserMedia`) dan GPS (`geolocation`) secara otomatis pada `localhost` maupun HTTPS. Jika diakses dari HP lewat IP jaringan lokal (mis. `http://192.168.1.x/websitePKL`), aktifkan SSL/HTTPS di Laragon (**Menu -> Apache -> SSL -> Enabled**) agar kamera HP diizinkan oleh browser mobile.

## Akun Demo Uji Coba

| Username | Password | Role Tersedia | Keterangan |
| :--- | :--- | :--- | :--- |
| `admin` | `admin123` | `admin`, `guru`, `murid` | Akun Multi-Role untuk uji **Dynamic Role-Switcher** instan |
| `budi.santoso` | `guru123` | `guru`, `murid` | Guru Pembimbing XII RPL 1 & XII TKJ 1 |
| `siti.rahma` | `guru123` | `guru`, `admin` | Guru Pembimbing XII RPL 2 |
| `andi.pratama` | `murid123` | `murid` | Siswa PKL XII RPL 1 |
| `nadia.putri` | `murid123` | `murid` | Siswa PKL XII RPL 1 |
