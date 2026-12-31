<?php
/**
 * Uji WaPenerimaPejabat menggunakan SQLite in-memory (tanpa MySQL/HTTP).
 * Jalankan: php tests/wa_penerima_pejabat_test.php
 */
require_once __DIR__ . '/../app/models/WaPenerimaPejabat.php';

$pdo = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

$gagal = 0;

function cek(string $label, $harapan, $dapat): void
{
    global $gagal;
    $ok = ($harapan === $dapat);
    if (!$ok) {
        $gagal++;
    }
    printf(
        "%s %-60s harap=%s dapat=%s\n",
        $ok ? 'OK  ' : 'GAGAL',
        $label,
        var_export($harapan, true),
        var_export($dapat, true)
    );
}

// 1. Uji normalisasiNomor()
cek('normalisasi 08xxx', '6281234567890', WaPenerimaPejabat::normalisasiNomor('081234567890'));
cek('normalisasi +62 dengan spasi dan strip', '6281234567890', WaPenerimaPejabat::normalisasiNomor('+62 812-3456-7890'));
cek('normalisasi 62xxx', '6285790900076', WaPenerimaPejabat::normalisasiNomor('6285790900076'));
cek('normalisasi 8xxx tanpa awalan', '6285790900076', WaPenerimaPejabat::normalisasiNomor('85790900076'));
cek('normalisasi 008xxx', '6285790900076', WaPenerimaPejabat::normalisasiNomor('0085790900076'));
cek('normalisasi terlalu pendek', '', WaPenerimaPejabat::normalisasiNomor('08123'));
cek('normalisasi terlalu panjang', '', WaPenerimaPejabat::normalisasiNomor('628123456789012345'));
cek('normalisasi string kosong', '', WaPenerimaPejabat::normalisasiNomor('   '));
cek('normalisasi huruf saja', '', WaPenerimaPejabat::normalisasiNomor('bukan-nomor'));
cek('normalisasi tanda + di tengah ditolak', '', WaPenerimaPejabat::normalisasiNomor('0812+3456789'));

// 2. Uji saat tabel belum tersedia -> fallback aktif
$model = new WaPenerimaPejabat($pdo);
$fallback = ['6285790900076', '6285645810609'];

cek('tabelTersedia saat tabel belum dibuat', false, $model->tabelTersedia());
cek('getNomorAktif terlambat fallback saat tabel belum ada', $fallback, $model->getNomorAktif('terlambat', $fallback));
cek('getNomorAktif perizinan fallback saat tabel belum ada', $fallback, $model->getNomorAktif('perizinan', $fallback));
cek('getNomorAktif fitur tidak dikenal -> []', [], $model->getNomorAktif('tidak_valid', $fallback));

// 3. Buat skema tabel wa_penerima_pejabat (versi SQLite untuk uji)
$pdo->exec("
    CREATE TABLE wa_penerima_pejabat (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        nama VARCHAR(100) NOT NULL,
        jabatan VARCHAR(100) DEFAULT NULL,
        no_wa VARCHAR(25) NOT NULL UNIQUE,
        terima_terlambat INTEGER NOT NULL DEFAULT 1,
        terima_perizinan INTEGER NOT NULL DEFAULT 1,
        aktif INTEGER NOT NULL DEFAULT 1,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )
");

cek('tabelTersedia setelah tabel dibuat', true, $model->tabelTersedia());
cek('tabel kosong tidak fallback ke config', [], $model->getNomorAktif('terlambat', $fallback));

// 4. Uji CRUD: create, validasi, tolak duplikat
$gagalNama = $model->create('   ', 'Kepala', '081234567890', true, true);
cek('create tolak nama kosong', false, $gagalNama['ok']);

$gagalNomor = $model->create('Ustadz A', 'Kepala', '1234', true, true);
cek('create tolak nomor tidak valid', false, $gagalNomor['ok']);

$tambah1 = $model->create('Ustadz A', 'Kepala Sekolah', '0812-3456-7890', true, true, true);
cek('create pejabat 1 berhasil', true, $tambah1['ok']);

$tambah2 = $model->create('Ustadz B', 'Waka Kurikulum', '+62 813 1111 2222', true, false, true);
cek('create pejabat 2 (khusus terlambat)', true, $tambah2['ok']);

$tambah3 = $model->create('Ustadz C', 'Waka Kesiswaan', '81533334444', false, true, true);
cek('create pejabat 3 (khusus perizinan)', true, $tambah3['ok']);

$tambah4 = $model->create('Ustadz D', 'Nonaktif', '081644445555', true, true, false);
cek('create pejabat 4 (nonaktif)', true, $tambah4['ok']);

$duplikat = $model->create('Ustadz Duplikat', 'Tes', '6281234567890', true, true, true);
cek('create tolak nomor duplikat beda format', false, $duplikat['ok']);

cek('getAll mengembalikan 4 baris', 4, count($model->getAll()));
cek('getAll baris terakhir adalah yg nonaktif', 'Ustadz D', $model->getAll()[3]['nama'] ?? null);

// 5. Uji filter getNomorAktif()
cek(
    'getNomorAktif terlambat hanya aktif & terima_terlambat',
    ['6281234567890', '6281311112222'],
    $model->getNomorAktif('terlambat', $fallback)
);
cek(
    'getNomorAktif perizinan hanya aktif & terima_perizinan',
    ['6281234567890', '6281533334444'],
    $model->getNomorAktif('perizinan', $fallback)
);

// 6. Uji update()
$id1 = (int) $tambah1['id'];
$duplikatUpdate = $model->update($id1, 'Ustadz A', 'Kepala', '081311112222', true, true, true);
cek('update tolak nomor milik pejabat lain', false, $duplikatUpdate['ok']);

$updateOk = $model->update($id1, 'Ustadz A Revisi', 'Kepsek', '081299990000', false, true, true);
cek('update pejabat 1 berhasil', true, $updateOk['ok']);

$data1 = $model->find($id1);
cek('update menyimpan nama baru', 'Ustadz A Revisi', $data1['nama'] ?? null);
cek('update menyimpan nomor baru ternormalisasi', '6281299990000', $data1['no_wa'] ?? null);

cek(
    'getNomorAktif terlambat setelah pejabat 1 diubah',
    ['6281311112222'],
    $model->getNomorAktif('terlambat', $fallback)
);

// 7. Uji nonaktifkan semua -> tetap [] (tidak fallback)
$model->update((int) $tambah2['id'], 'Ustadz B', 'Waka Kurikulum', '6281311112222', true, false, false);
cek(
    'semua penerima terlambat nonaktif -> [] bukan fallback',
    [],
    $model->getNomorAktif('terlambat', $fallback)
);

// 8. Uji delete()
cek('delete pejabat 1 berhasil', true, $model->delete($id1));
cek('find setelah delete mengembalikan null', null, $model->find($id1));
cek('getAll tersisa 3 baris', 3, count($model->getAll()));

echo $gagal === 0 ? "\nSEMUA CEK LULUS\n" : "\n{$gagal} CEK GAGAL\n";
exit($gagal === 0 ? 0 : 1);
