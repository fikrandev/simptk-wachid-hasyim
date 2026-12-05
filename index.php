<?php
declare(strict_types=1);

require_once __DIR__ . '/core/bootstrap.php';

Auth::requireLogin(false);

$page = preg_replace('/[^a-z0-9_]/', '', strtolower($_GET['page'] ?? 'dashboard'));
if ($page === '') {
    $page = 'dashboard';
}

// Routing tabel halaman yang aman (whitelist)
$routes = [
    'dashboard'    => ['file' => 'dashboard.php',   'title' => 'Dashboard',                  'roles' => ['admin', 'kepala_sekolah', 'ptk'], 'xlsx' => false],
    'profil'       => ['file' => 'profil.php',      'title' => 'Profil & Keamanan Akun',     'roles' => ['admin', 'kepala_sekolah', 'ptk'], 'xlsx' => false],
    'referensi'    => ['file' => 'referensi.php',   'title' => 'Referensi & Import Data',    'roles' => ['admin'],                          'xlsx' => true],
    'kop_surat'    => ['file' => 'kop_surat.php',   'title' => 'Manajemen Kop Surat',        'roles' => ['admin'],                          'xlsx' => false],
    'pengaturan'   => ['file' => 'pengaturan.php',  'title' => 'Pengaturan Aplikasi',        'roles' => ['admin'],                          'xlsx' => false],
    // Modul Tahap 2 (Aktif)
    'sekolah'      => ['file' => 'sekolah.php',     'title' => 'Data Sekolah',               'roles' => ['admin', 'kepala_sekolah', 'ptk'], 'xlsx' => true],
    'ptk'          => ['file' => 'ptk.php',         'title' => 'Data PTK',                   'roles' => ['admin', 'kepala_sekolah', 'ptk'], 'xlsx' => true],
    'akun_ptk'     => ['file' => 'akun_ptk.php',    'title' => 'Manajemen Akun PTK',         'roles' => ['admin'],                          'xlsx' => false],
    'registrasi'   => ['file' => 'registrasi.php',  'title' => 'Registrasi Periodik',        'roles' => ['admin', 'kepala_sekolah', 'ptk'], 'xlsx' => false],
    'sk_tugas'     => ['file' => 'sk_tugas.php',    'title' => 'Penerbitan SK Tugas',        'roles' => ['admin', 'kepala_sekolah', 'ptk'], 'xlsx' => true],
    'pengajuan'    => ['file' => 'pengajuan.php',   'title' => 'Pengajuan Layanan',          'roles' => ['admin', 'kepala_sekolah', 'ptk'], 'xlsx' => true],
    'rekapitulasi' => ['file' => 'rekapitulasi.php','title' => 'Rekapitulasi Data',          'roles' => ['admin', 'kepala_sekolah'],        'xlsx' => true],
];

if (!isset($routes[$page])) {
    $page = 'dashboard';
}

$route = $routes[$page];
Auth::requireRoles($route['roles'], false);

$activePage = $page;
$pageTitle  = $route['title'];
$loadXlsx   = $route['xlsx'];
$pageScript = '';

require ROOT_PATH . '/views/layouts/header.php';
require ROOT_PATH . '/views/pages/' . $route['file'];
require ROOT_PATH . '/views/layouts/footer.php';
