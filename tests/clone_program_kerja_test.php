<?php
/**
 * Unit test CloneTahunModel::cloneProgramKerja() menggunakan SQLite in-memory.
 * Jalankan: php tests/clone_program_kerja_test.php
 */
require_once __DIR__ . '/../app/models/CloneTahunModel.php';

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$db->exec("
    CREATE TABLE program_kerja (
        id_program INTEGER PRIMARY KEY AUTOINCREMENT,
        nama_program TEXT NOT NULL,
        deskripsi_default TEXT,
        id_tahun_pelajaran INTEGER NOT NULL,
        created_by INTEGER NOT NULL,
        created_at TEXT
    )
");

$ins = $db->prepare("
    INSERT INTO program_kerja (nama_program, deskripsi_default, id_tahun_pelajaran, created_by, created_at)
    VALUES (?, ?, ?, ?, '2025-07-01 08:00:00')
");
// Tahun asal = 1
$ins->execute(['Supervisi Akademik', 'SOP Supervisi semester 1', 1, 10]);
$ins->execute(['Rapat Kurikulum', 'SOP Rapat bulanan', 1, 10]);
$ins->execute(['Pengembangan Karakter', 'SOP Pembinaan siswa', 1, 20]);

// Data existing di tahun tujuan = 2 dengan beda huruf besar/kecil & spasi tepi
$ins->execute(['  supervisi akademik  ', 'SOP lama tujuan', 2, 10]);

$model = new CloneTahunModel($db);
$gagal = 0;

function cek(string $label, $harapan, $dapat): void
{
    global $gagal;
    $ok = $harapan === $dapat;
    if (!$ok) {
        $gagal++;
    }
    printf(
        "%s %-62s harap=%s dapat=%s\n",
        $ok ? 'OK   ' : 'GAGAL',
        $label,
        var_export($harapan, true),
        var_export($dapat, true)
    );
}

// 1. Guard: tahun asal == tahun tujuan dan tahun asal tidak valid/kosong
cek('guard: tahun asal == tahun tujuan', ['berhasil' => 0, 'dilewati' => 0], $model->cloneProgramKerja(1, 1, null));
cek('guard: tahun asal <= 0', ['berhasil' => 0, 'dilewati' => 0], $model->cloneProgramKerja(0, 2, null));
cek('guard: tahun asal kosong (99)', ['berhasil' => 0, 'dilewati' => 0], $model->cloneProgramKerja(99, 2, null));

// 2. Clone spesifik user 10 (1 duplikat beda case+spasi dilewati, 1 baru ditambahkan)
$hasilUser10 = $model->cloneProgramKerja(1, 2, 10);
cek('clone user 10: hasil', ['berhasil' => 1, 'dilewati' => 1], $hasilUser10);

$stmt = $db->prepare("SELECT nama_program, deskripsi_default, created_by FROM program_kerja WHERE id_tahun_pelajaran = 2 ORDER BY id_program ASC");
$stmt->execute();
$rowsTujuan = $stmt->fetchAll(PDO::FETCH_ASSOC);
cek('clone user 10: jumlah baris di tahun tujuan', 2, count($rowsTujuan));
cek('clone user 10: nama_program tersalin', 'Rapat Kurikulum', $rowsTujuan[1]['nama_program'] ?? null);
cek('clone user 10: deskripsi_default tersalin', 'SOP Rapat bulanan', $rowsTujuan[1]['deskripsi_default'] ?? null);
cek('clone user 10: created_by tetap 10', 10, isset($rowsTujuan[1]['created_by']) ? (int) $rowsTujuan[1]['created_by'] : null);

// 3. Idempotensi: jalankan ulang clone user 10
$hasilUlang = $model->cloneProgramKerja(1, 2, 10);
cek('idempotensi user 10: hasil ulang', ['berhasil' => 0, 'dilewati' => 2], $hasilUlang);
$totalTujuan = (int) $db->query("SELECT COUNT(*) FROM program_kerja WHERE id_tahun_pelajaran = 2")->fetchColumn();
cek('idempotensi user 10: jumlah baris tetap 2', 2, $totalTujuan);

// 4. Clone semua user (user 10 dilewati 2, user 20 ditambahkan 1)
$hasilSemua = $model->cloneProgramKerja(1, 2, null);
cek('clone semua user: hasil', ['berhasil' => 1, 'dilewati' => 2], $hasilSemua);
$totalTujuanSemua = (int) $db->query("SELECT COUNT(*) FROM program_kerja WHERE id_tahun_pelajaran = 2")->fetchColumn();
cek('clone semua user: jumlah baris menjadi 3', 3, $totalTujuanSemua);

$stmtUser20 = $db->query("SELECT nama_program, deskripsi_default FROM program_kerja WHERE id_tahun_pelajaran = 2 AND created_by = 20");
$rowUser20 = $stmtUser20->fetch(PDO::FETCH_ASSOC);
cek('clone semua user: nama user 20 tersalin', 'Pengembangan Karakter', $rowUser20['nama_program'] ?? null);
cek('clone semua user: deskripsi user 20 tersalin', 'SOP Pembinaan siswa', $rowUser20['deskripsi_default'] ?? null);

// 5. Pastikan created_at terisi format tanggal valid
$createdAt = (string) $db->query("SELECT created_at FROM program_kerja WHERE id_tahun_pelajaran = 2 AND created_by = 20")->fetchColumn();
cek('created_at terisi format Y-m-d H:i:s', 1, preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $createdAt));

echo $gagal === 0 ? "\nSEMUA CEK LULUS\n" : "\n{$gagal} CEK GAGAL\n";
exit($gagal === 0 ? 0 : 1);
