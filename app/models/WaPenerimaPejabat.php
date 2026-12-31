<?php
/**
 * Model pengelola daftar nomor WhatsApp pejabat penerima notifikasi
 * (Rekap Keterlambatan Harian & Pengajuan Perizinan Guru/Pegawai).
 */
class WaPenerimaPejabat
{
    private const FITUR_KOLOM = [
        'terlambat' => 'terima_terlambat',
        'perizinan' => 'terima_perizinan',
    ];

    /** @var PDO */
    private $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Normalisasi nomor WhatsApp Indonesia ke format 62xxxxxxxxx (9–15 digit).
     * Mengembalikan string kosong jika tidak valid.
     */
    public static function normalisasiNomor(string $raw): string
    {
        $s = preg_replace('/[^\d+]/', '', trim($raw)) ?? '';
        if ($s === '') {
            return '';
        }
        $s = ltrim($s, '+');
        if ($s === '' || !ctype_digit($s)) {
            return '';
        }

        if ($s[0] === '0') {
            $s = '62' . ltrim($s, '0');
        } elseif ($s[0] === '8') {
            $s = '62' . $s;
        } elseif (strncmp($s, '62', 2) !== 0) {
            $s = '62' . ltrim($s, '0');
        }

        $len = strlen($s);
        if ($len < 9 || $len > 15) {
            return '';
        }

        return $s;
    }

    /**
     * Cek apakah tabel wa_penerima_pejabat sudah tersedia di database.
     * Aman dijalankan di MySQL maupun SQLite (untuk pengujian).
     */
    public function tabelTersedia(): bool
    {
        try {
            $this->db->query('SELECT 1 FROM wa_penerima_pejabat LIMIT 1');
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Ambil seluruh data penerima pejabat (aktif di atas, urut id naik).
     */
    public function getAll(): array
    {
        $stmt = $this->db->query('SELECT * FROM wa_penerima_pejabat ORDER BY aktif DESC, id ASC');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Ambil satu data penerima berdasarkan ID.
     */
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM wa_penerima_pejabat WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row !== false ? $row : null;
    }

    /**
     * Ambil daftar nomor WA aktif untuk fitur tertentu ('terlambat' atau 'perizinan').
     *
     * Bila tabel ada tetapi kosong / semua nonaktif, tetap mengembalikan []
     * agar keputusan admin dihormati. Fallback hanya dipakai bila tabel belum
     * dibuat atau query gagal dengan PDOException.
     *
     * @param string   $fitur    'terlambat' | 'perizinan'
     * @param string[] $fallback daftar nomor cadangan bila tabel belum ada
     * @return string[]
     */
    public function getNomorAktif(string $fitur, array $fallback = []): array
    {
        if (!isset(self::FITUR_KOLOM[$fitur])) {
            return [];
        }

        $kolom = self::FITUR_KOLOM[$fitur];

        try {
            $sql = "SELECT no_wa FROM wa_penerima_pejabat WHERE aktif = 1 AND {$kolom} = 1 ORDER BY id ASC";
            $stmt = $this->db->query($sql);
            $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);

            $hasil = [];
            foreach ($rows as $raw) {
                $norm = self::normalisasiNomor((string) $raw);
                if ($norm !== '') {
                    $hasil[] = $norm;
                }
            }

            return array_values(array_unique($hasil));
        } catch (PDOException $e) {
            error_log('[WA-PEJABAT] fallback ke config: ' . $e->getMessage());
            return $fallback;
        }
    }

    /**
     * Tambah data penerima WA pejabat baru.
     *
     * @return array{ok: bool, error: ?string, id?: int}
     */
    public function create(
        string $nama,
        ?string $jabatan,
        string $noWa,
        bool $terimaTerlambat,
        bool $terimaPerizinan,
        bool $aktif = true
    ): array {
        $valid = $this->validasiInput($nama, $jabatan, $noWa);
        if (!$valid['ok']) {
            return ['ok' => false, 'error' => $valid['error']];
        }

        $stmtCek = $this->db->prepare('SELECT id FROM wa_penerima_pejabat WHERE no_wa = :no_wa LIMIT 1');
        $stmtCek->execute([':no_wa' => $valid['no_wa']]);
        if ($stmtCek->fetchColumn() !== false) {
            return ['ok' => false, 'error' => 'Nomor WA tersebut sudah terdaftar.'];
        }

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO wa_penerima_pejabat (nama, jabatan, no_wa, terima_terlambat, terima_perizinan, aktif)
                 VALUES (:nama, :jabatan, :no_wa, :terima_terlambat, :terima_perizinan, :aktif)'
            );
            $stmt->execute([
                ':nama'             => $valid['nama'],
                ':jabatan'          => $valid['jabatan'],
                ':no_wa'            => $valid['no_wa'],
                ':terima_terlambat' => $terimaTerlambat ? 1 : 0,
                ':terima_perizinan' => $terimaPerizinan ? 1 : 0,
                ':aktif'            => $aktif ? 1 : 0,
            ]);

            return [
                'ok'    => true,
                'error' => null,
                'id'    => (int) $this->db->lastInsertId(),
            ];
        } catch (PDOException $e) {
            error_log('[WA-PEJABAT] gagal tambah: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Gagal menyimpan data penerima WA pejabat.'];
        }
    }

    /**
     * Perbarui data penerima WA pejabat.
     *
     * @return array{ok: bool, error: ?string}
     */
    public function update(
        int $id,
        string $nama,
        ?string $jabatan,
        string $noWa,
        bool $terimaTerlambat,
        bool $terimaPerizinan,
        bool $aktif
    ): array {
        if ($id <= 0) {
            return ['ok' => false, 'error' => 'ID penerima tidak valid.'];
        }

        $valid = $this->validasiInput($nama, $jabatan, $noWa);
        if (!$valid['ok']) {
            return ['ok' => false, 'error' => $valid['error']];
        }

        if ($this->find($id) === null) {
            return ['ok' => false, 'error' => 'Data penerima tidak ditemukan.'];
        }

        $stmtCek = $this->db->prepare(
            'SELECT id FROM wa_penerima_pejabat WHERE no_wa = :no_wa AND id != :id LIMIT 1'
        );
        $stmtCek->execute([
            ':no_wa' => $valid['no_wa'],
            ':id'    => $id,
        ]);
        if ($stmtCek->fetchColumn() !== false) {
            return ['ok' => false, 'error' => 'Nomor WA tersebut sudah digunakan pejabat lain.'];
        }

        try {
            $stmt = $this->db->prepare(
                'UPDATE wa_penerima_pejabat
                 SET nama = :nama,
                     jabatan = :jabatan,
                     no_wa = :no_wa,
                     terima_terlambat = :terima_terlambat,
                     terima_perizinan = :terima_perizinan,
                     aktif = :aktif
                 WHERE id = :id'
            );
            $stmt->execute([
                ':nama'             => $valid['nama'],
                ':jabatan'          => $valid['jabatan'],
                ':no_wa'            => $valid['no_wa'],
                ':terima_terlambat' => $terimaTerlambat ? 1 : 0,
                ':terima_perizinan' => $terimaPerizinan ? 1 : 0,
                ':aktif'            => $aktif ? 1 : 0,
                ':id'               => $id,
            ]);

            return ['ok' => true, 'error' => null];
        } catch (PDOException $e) {
            error_log('[WA-PEJABAT] gagal ubah: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Gagal memperbarui data penerima WA pejabat.'];
        }
    }

    /**
     * Hapus data penerima WA pejabat berdasarkan ID.
     */
    public function delete(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $stmt = $this->db->prepare('DELETE FROM wa_penerima_pejabat WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Validasi & sanitasi input nama, jabatan, dan nomor WA.
     *
     * @return array{ok: bool, error: ?string, nama?: string, jabatan?: ?string, no_wa?: string}
     */
    private function validasiInput(string $nama, ?string $jabatan, string $noWa): array
    {
        $namaClean = trim($nama);
        if ($namaClean === '') {
            return ['ok' => false, 'error' => 'Nama pejabat wajib diisi.'];
        }
        if ($this->panjangTeks($namaClean) > 100) {
            return ['ok' => false, 'error' => 'Nama pejabat maksimal 100 karakter.'];
        }

        $jabatanClean = $jabatan !== null ? trim($jabatan) : '';
        if ($jabatanClean !== '' && $this->panjangTeks($jabatanClean) > 100) {
            return ['ok' => false, 'error' => 'Jabatan maksimal 100 karakter.'];
        }

        $noWaClean = self::normalisasiNomor($noWa);
        if ($noWaClean === '') {
            return ['ok' => false, 'error' => 'Nomor WA tidak valid. Gunakan format 08xxx atau 628xxx (9–15 digit).'];
        }

        return [
            'ok'      => true,
            'error'   => null,
            'nama'    => $namaClean,
            'jabatan' => $jabatanClean !== '' ? $jabatanClean : null,
            'no_wa'   => $noWaClean,
        ];
    }

    private function panjangTeks(string $teks): int
    {
        return function_exists('mb_strlen') ? mb_strlen($teks, 'UTF-8') : strlen($teks);
    }
}
