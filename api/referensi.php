<?php
declare(strict_types=1);

define('IS_API', true);
require_once dirname(__DIR__) . '/core/bootstrap.php';

Auth::requireRoles(['admin'], true);

/**
 * Whitelist ketat untuk 8 tabel referensi sesuai guideline.
 */
$REF_MAP = [
    'pendidikan' => [
        'table'  => 'ref_pendidikan',
        'label'  => 'Pendidikan',
        'extra'  => 'urutan',
        'order'  => 'urutan ASC, nama ASC',
    ],
    'universitas' => [
        'table'  => 'ref_universitas',
        'label'  => 'Nama Universitas / Sekolah',
        'extra'  => null,
        'order'  => 'nama ASC',
    ],
    'prodi' => [
        'table'  => 'ref_prodi',
        'label'  => 'Jurusan / Prodi',
        'extra'  => null,
        'order'  => 'nama ASC',
    ],
    'bidang_studi' => [
        'table'  => 'ref_bidang_studi',
        'label'  => 'Bidang Studi',
        'extra'  => null,
        'order'  => 'nama ASC',
    ],
    'status_kepegawaian' => [
        'table'  => 'ref_status_kepegawaian',
        'label'  => 'Status Kepegawaian',
        'extra'  => 'kode',
        'order'  => 'id ASC',
    ],
    'tupoksi' => [
        'table'  => 'ref_tupoksi',
        'label'  => 'Tupoksi',
        'extra'  => 'is_guru',
        'order'  => 'is_guru DESC, nama ASC',
    ],
    'jabatan' => [
        'table'  => 'ref_jabatan',
        'label'  => 'Jabatan',
        'extra'  => null,
        'order'  => 'id ASC',
    ],
    'bank' => [
        'table'  => 'ref_bank',
        'label'  => 'Nama Bank',
        'extra'  => 'kode_bank',
        'order'  => 'nama ASC',
    ],
];

$action = $_GET['action'] ?? $_POST['action'] ?? 'list';
$type   = $_GET['type'] ?? $_POST['type'] ?? 'pendidikan';

if ($action === 'counts') {
    $counts = [];
    foreach ($REF_MAP as $key => $cfg) {
        $counts[$key] = (int)db()->query("SELECT COUNT(*) FROM `{$cfg['table']}`")->fetchColumn();
    }
    Response::success('OK', $counts);
}

if (!isset($REF_MAP[$type])) {
    Response::error('Jenis referensi tidak valid.', 422);
}

$cfg   = $REF_MAP[$type];
$table = $cfg['table'];
$extra = $cfg['extra'];

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'list') {
    $q = trim((string)($_GET['q'] ?? ''));
    if ($q !== '') {
        $stmt = db()->prepare("SELECT * FROM `{$table}` WHERE nama LIKE :q ORDER BY {$cfg['order']}");
        $stmt->execute(['q' => '%' . $q . '%']);
    } else {
        $stmt = db()->query("SELECT * FROM `{$table}` ORDER BY {$cfg['order']}");
    }
    Response::success('Data referensi dimuat.', [
        'type'  => $type,
        'label' => $cfg['label'],
        'extra' => $extra,
        'items' => $stmt->fetchAll(),
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::error('Metode tidak diizinkan.', 405);
}

Security::requireCsrf();

switch ($action) {
    case 'save':
        $id   = (int)($_POST['id'] ?? 0);
        $nama = Security::cleanString($_POST['nama'] ?? '', 180);
        if ($nama === '') {
            Response::error('Nama referensi wajib diisi.', 422);
        }

        try {
            if ($id > 0) {
                if ($extra === 'urutan') {
                    $val = max(0, (int)($_POST['extra'] ?? 0));
                    $stmt = db()->prepare("UPDATE `{$table}` SET nama = :n, urutan = :e WHERE id = :id");
                    $stmt->execute(['n' => $nama, 'e' => $val, 'id' => $id]);
                } elseif ($extra === 'kode') {
                    $val = Security::cleanString($_POST['extra'] ?? '', 20);
                    $stmt = db()->prepare("UPDATE `{$table}` SET nama = :n, kode = :e WHERE id = :id");
                    $stmt->execute(['n' => $nama, 'e' => $val ?: null, 'id' => $id]);
                } elseif ($extra === 'is_guru') {
                    $val = ((int)($_POST['extra'] ?? 0)) === 1 ? 1 : 0;
                    $stmt = db()->prepare("UPDATE `{$table}` SET nama = :n, is_guru = :e WHERE id = :id");
                    $stmt->execute(['n' => $nama, 'e' => $val, 'id' => $id]);
                } elseif ($extra === 'kode_bank') {
                    $val = Security::cleanString($_POST['extra'] ?? '', 15);
                    $stmt = db()->prepare("UPDATE `{$table}` SET nama = :n, kode_bank = :e WHERE id = :id");
                    $stmt->execute(['n' => $nama, 'e' => $val ?: null, 'id' => $id]);
                } else {
                    $stmt = db()->prepare("UPDATE `{$table}` SET nama = :n WHERE id = :id");
                    $stmt->execute(['n' => $nama, 'id' => $id]);
                }
                Auth::log('update', 'referensi_' . $type, "Ubah ID {$id}: {$nama}");
                Response::success("{$cfg['label']} berhasil diperbarui.");
            } else {
                if ($extra === 'urutan') {
                    $val = max(0, (int)($_POST['extra'] ?? 0));
                    $stmt = db()->prepare("INSERT INTO `{$table}` (nama, urutan) VALUES (:n, :e)");
                    $stmt->execute(['n' => $nama, 'e' => $val]);
                } elseif ($extra === 'kode') {
                    $val = Security::cleanString($_POST['extra'] ?? '', 20);
                    $stmt = db()->prepare("INSERT INTO `{$table}` (nama, kode) VALUES (:n, :e)");
                    $stmt->execute(['n' => $nama, 'e' => $val ?: null]);
                } elseif ($extra === 'is_guru') {
                    $val = ((int)($_POST['extra'] ?? 0)) === 1 ? 1 : 0;
                    $stmt = db()->prepare("INSERT INTO `{$table}` (nama, is_guru) VALUES (:n, :e)");
                    $stmt->execute(['n' => $nama, 'e' => $val]);
                } elseif ($extra === 'kode_bank') {
                    $val = Security::cleanString($_POST['extra'] ?? '', 15);
                    $stmt = db()->prepare("INSERT INTO `{$table}` (nama, kode_bank) VALUES (:n, :e)");
                    $stmt->execute(['n' => $nama, 'e' => $val ?: null]);
                } else {
                    $stmt = db()->prepare("INSERT INTO `{$table}` (nama) VALUES (:n)");
                    $stmt->execute(['n' => $nama]);
                }
                Auth::log('create', 'referensi_' . $type, "Tambah: {$nama}");
                Response::success("{$cfg['label']} berhasil ditambahkan.");
            }
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                Response::error("Data '{$nama}' sudah ada pada {$cfg['label']}.", 422);
            }
            Response::error('Gagal menyimpan data referensi.', 500);
        }

    case 'delete':
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            Response::error('ID tidak valid.', 422);
        }
        $stmt = db()->prepare("DELETE FROM `{$table}` WHERE id = :id");
        $stmt->execute(['id' => $id]);
        Auth::log('delete', 'referensi_' . $type, "Hapus ID {$id}");
        Response::success("{$cfg['label']} berhasil dihapus.");

    case 'import':
        $rowsJson = (string)($_POST['rows'] ?? '[]');
        $rows = json_decode($rowsJson, true);
        if (!is_array($rows) || empty($rows)) {
            Response::error('Tidak ada baris data yang valid untuk diimpor.', 422);
        }

        $inserted = 0;
        $skipped  = 0;
        $pdo = db();
        $pdo->beginTransaction();

        try {
            if ($extra === 'urutan') {
                $stmt = $pdo->prepare("INSERT IGNORE INTO `{$table}` (nama, urutan) VALUES (:n, :e)");
            } elseif ($extra === 'kode') {
                $stmt = $pdo->prepare("INSERT IGNORE INTO `{$table}` (nama, kode) VALUES (:n, :e)");
            } elseif ($extra === 'is_guru') {
                $stmt = $pdo->prepare("INSERT IGNORE INTO `{$table}` (nama, is_guru) VALUES (:n, :e)");
            } elseif ($extra === 'kode_bank') {
                $stmt = $pdo->prepare("INSERT IGNORE INTO `{$table}` (nama, kode_bank) VALUES (:n, :e)");
            } else {
                $stmt = $pdo->prepare("INSERT IGNORE INTO `{$table}` (nama) VALUES (:n)");
            }

            foreach ($rows as $row) {
                $nama = Security::cleanString(is_array($row) ? ($row['nama'] ?? '') : (string)$row, 180);
                if ($nama === '') {
                    continue;
                }
                if ($extra !== null) {
                    $rawExtra = is_array($row) ? ($row['extra'] ?? '') : '';
                    if ($extra === 'urutan') {
                        $val = max(0, (int)$rawExtra);
                    } elseif ($extra === 'is_guru') {
                        $low = strtolower(trim((string)$rawExtra));
                        $val = in_array($low, ['1', 'ya', 'yes', 'guru', 'true'], true) ? 1 : 0;
                    } else {
                        $val = Security::cleanString((string)$rawExtra, 20) ?: null;
                    }
                    $stmt->execute(['n' => $nama, 'e' => $val]);
                } else {
                    $stmt->execute(['n' => $nama]);
                }

                if ($stmt->rowCount() > 0) {
                    $inserted++;
                } else {
                    $skipped++;
                }
            }

            $pdo->commit();
            Auth::log('import', 'referensi_' . $type, "Impor {$inserted} baru, {$skipped} duplikat dilewati");
            Response::success("Impor selesai: {$inserted} data baru ditambahkan, {$skipped} duplikat dilewati.", [
                'inserted' => $inserted,
                'skipped'  => $skipped,
            ]);
        } catch (Throwable $e) {
            $pdo->rollBack();
            Response::error('Gagal melakukan impor batch data.', 500);
        }

    default:
        Response::error('Aksi tidak dikenali.', 404);
}
