# SIMPTK — Yayasan Wachid Hasyim Surabaya

Sistem Informasi Manajemen Pendidik & Tenaga Kependidikan (**SIMPTK**) untuk **Yayasan Wachid Hasyim Surabaya**.  
Dibangun menggunakan **PHP Native (PDO)**, **MySQL/MariaDB**, **Tailwind CSS**, dan **jQuery / JavaScript** dengan fokus pada kecepatan, hemat resource, keamanan berlapis, dan skalabilitas.

## Fitur Utama (3 Role: Admin Yayasan, Kepala Sekolah, PTK)
- **Autentikasi & Keamanan**: Login, ganti username & password, proteksi CSRF, Bcrypt, PDO prepared statements, RBAC, validasi upload MIME & ukuran, serta `.htaccess` hardening.
- **UI Tema Kuning–Biru–Putih**: Desain modern responsif, custom preloader & AJAX loader, serta **Menu Pengaturan** untuk mengubah **Logo Aplikasi**, **Favicon**, dan identitas instansi.
- **Master Referensi & Import Excel**: 8 kategori referensi (*Pendidikan, Universitas, Prodi, Bidang Studi, Status Kepegawaian, Tupoksi, Jabatan, Bank*) + Kop Surat per periode tahun.
- **Data Sekolah & Data PTK**: CRUD, Import/Export Excel, **Auto-NIY** (otomatis muncul jika masa kerja ≥ 1 Tahun 0 Bulan), **Auto Masa Kerja**, **Auto Tanggal Pensiun** (Guru 60 th / Non-Guru 58 th), mekanisme **Save & Submit Lock + Dialog Warning**, Pengajuan Perubahan Data & Approval, serta Manajemen Akun PTK.
- **Registrasi Periodik**: Aktivasi periode, pengecekan data & checklist pernyataan PTK, Approval bertingkat (Kepala Sekolah & Admin dengan Checkbox All), cetak **Format Registrasi** & **Surat Permohonan Registrasi**, dan pelacakan progress.
- **Penerbitan 5 Jenis SK Tugas**: *Periodik SK* (aturan TST pensiun otomatis sesuai tanggal lahir), *SK 0 Tahun*, *SK Aktif Kembali*, *SK Pensiun*, dan *SK Struktural* lengkap dengan Kop Surat dinamis & watermark **SPECIMEN**.
- **Pengajuan Layanan & Rekapitulasi**: Pengajuan Tambah PTK (auto masuk Data PTK & antrean SK 0 Tahun), Verval DAPODIK (upload SKPBM maks. 1 MB), Perbaikan SK (upload SK salah maks. 1 MB), serta Rekapitulasi 4 kategori dengan Export Excel & Cetak PDF.

## Instalasi Lokal (XAMPP)
1. Clone repository ke `htdocs/simptk`:
   ```bash
   git clone https://github.com/fikrandev/simptk-wachid-hasyim.git simptk
   ```
2. Impor skema database & data referensi awal dari `database/schema.sql` ke MySQL/MariaDB (database `simptk_ywh`).
3. Sesuaikan konfigurasi database di `config/app.php` bila perlu (default: `127.0.0.1`, user `root`, password kosong).
4. Akses aplikasi di `http://localhost/simptk/login.php`.

## Akun Demo Awal (Password: `admin123`)
- **Admin Yayasan**: `admin`
- **Kepala Sekolah**: `kepsek`
- **PTK**: `ptk`
