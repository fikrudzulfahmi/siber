<?php
class JadwalModel
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function getActiveTahunPelajaran()
    {
        $stmt = $this->db->prepare("SELECT * FROM tahun_pelajaran WHERE status = 'Aktif' LIMIT 1");
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getKelas()
    {
        $stmt = $this->db->query("SELECT id_kelas, kelas FROM kelas");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

   public function getJadwalByKelas($id_kelas, $id_tahun)
{
    // Tambahkan filter: AND j.id_tahun_pelajaran = :id_tahun
    $sql = "SELECT j.*, m.nama_mapel, m.kode_mapel, e.nama AS nama_guru 
            FROM jadwal_pelajaran j
            JOIN mapel_guru mg ON j.id_mapel_guru = mg.id_mapel_guru
            JOIN mapel m ON mg.id_mapel = m.id_mapel
            JOIN employe e ON mg.id_guru = e.id_employe
            WHERE mg.id_kelas = :id_kelas 
            AND j.id_tahun_pelajaran = :id_tahun  -- <--- INI KUNCINYA
            ORDER BY FIELD(j.hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), j.jam_mulai ASC";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([
        'id_kelas' => $id_kelas,
        'id_tahun' => $id_tahun
    ]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}


    public function getJadwalBentrok($id_kelas, $hari, $jam_mulai, $jam_selesai, $id_tahun)
    {
        // Logika: Cari jadwal di kelas yang sama, tahun sama, hari sama,
        // dimana jam input beririsan dengan jam yang sudah ada.
        $sql = "SELECT j.id_jadwal, j.hari, j.jam_mulai, j.jam_selesai,
                       k.kelas AS nama_kelas,
                       m.nama_mapel,
                       e.nama AS nama_guru
                FROM jadwal_pelajaran j
                JOIN mapel_guru mg ON j.id_mapel_guru = mg.id_mapel_guru
                JOIN kelas k ON mg.id_kelas = k.id_kelas
                JOIN mapel m ON mg.id_mapel = m.id_mapel
                JOIN employe e ON mg.id_guru = e.id_employe
                WHERE mg.id_kelas = :id_kelas
                AND j.id_tahun_pelajaran = :id_tahun
                AND j.hari = :hari
                AND (
                    (:jam_mulai >= j.jam_mulai AND :jam_mulai < j.jam_selesai) OR
                    (:jam_selesai > j.jam_mulai AND :jam_selesai <= j.jam_selesai) OR
                    (j.jam_mulai >= :jam_mulai AND j.jam_selesai <= :jam_selesai)
                )
                ORDER BY j.jam_mulai ASC, j.jam_selesai ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'id_kelas'    => $id_kelas,
            'id_tahun'    => $id_tahun,
            'hari'        => $hari,
            'jam_mulai'   => $jam_mulai,
            'jam_selesai' => $jam_selesai
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function cekJadwalBentrok($id_kelas, $hari, $jam_mulai, $jam_selesai, $id_tahun)
    {
        return !empty($this->getJadwalBentrok($id_kelas, $hari, $jam_mulai, $jam_selesai, $id_tahun));
    }

    // 4. Ambil Jam yang sudah terpakai (Untuk JS updateJamOptions)
   
    // Di dalam file: JadwalModel.php

    public function getMapelGuruByKelas($id_kelas, $id_tahun) {
        $sql = "SELECT mg.id_mapel_guru, m.nama_mapel, m.kode_mapel, e.nama as nama_guru
                FROM mapel_guru mg
                JOIN mapel m ON mg.id_mapel = m.id_mapel
                JOIN employe e ON mg.id_guru = e.id_employe
                WHERE mg.id_kelas = :id_kelas AND mg.id_tahun_pelajaran = :id_tahun";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id_kelas' => $id_kelas, 'id_tahun' => $id_tahun]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    public function getMapelGuru()
    {
        $stmt = $this->db->prepare("
        SELECT mg.id_mapel_guru, m.nama_mapel, e.nama AS nama_guru
        FROM mapel_guru mg
        JOIN mapel m ON mg.id_mapel = m.id_mapel
        JOIN employe e ON mg.id_guru = e.id_employe
    ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Di dalam file: JadwalModel.php

     public function getJamTerpakai($id_kelas, $hari, $id_tahun)
    {
        $sql = "SELECT jam_mulai, jam_selesai FROM jadwal_pelajaran j
                JOIN mapel_guru mg ON j.id_mapel_guru = mg.id_mapel_guru
                WHERE mg.id_kelas = :id_kelas 
                AND j.hari = :hari 
                AND j.id_tahun_pelajaran = :id_tahun";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'id_kelas' => $id_kelas, 
            'hari' => $hari,
            'id_tahun' => $id_tahun
        ]);
        
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Convert range jam ke array flat (misal 1-3 jadi [1, 2, 3])
        $jamTerpakai = [];
        foreach ($result as $row) {
            for ($i = $row['jam_mulai']; $i < $row['jam_selesai']; $i++) { 
                // Catatan: logika < jam_selesai atau <= tergantung sistem sekolah Anda.
                // Biasanya jika jam 1-2, berarti selesai sebelum jam 3 mulai, atau selesai di akhir jam 2.
                // Asumsi disini: input jam 1 s/d 1 = 1 jam pelajaran.
                // Mari pakai logika inclusive:
            }
             for ($i = $row['jam_mulai']; $i <= $row['jam_selesai']; $i++) {
                 $jamTerpakai[] = (int)$i;
             }
        }
        return array_unique($jamTerpakai);
    }

    public function insertJadwal($data)
    {
       $sql = "INSERT INTO jadwal_pelajaran 
                (id_mapel_guru, id_tahun_pelajaran, hari, jam_mulai, jam_selesai) 
                VALUES (:id_mapel_guru, :id_tahun, :hari, :jam_mulai, :jam_selesai)";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'id_mapel_guru' => $data['id_mapel_guru'],
            'id_tahun'      => $data['id_tahun_pelajaran'], // Ambil dari Controller
            'hari'          => $data['hari'],
            'jam_mulai'     => $data['jam_mulai'],
            'jam_selesai'   => $data['jam_selesai']
        ]);
    }

    // Di dalam file: JadwalModel.php

    public function deleteJadwal($id_jadwal)
    {
        // Gunakan prepared statement untuk keamanan
        $stmt = $this->db->prepare("DELETE FROM jadwal_pelajaran WHERE id_jadwal = ?");
        return $stmt->execute([$id_jadwal]);
    }

    /**
     * Ambil daftar guru yang terjadwal mengajar pada tanggal tertentu lintas kelas,
     * digabung dengan status presensi aktual (attendance & jadwal kerja) secara batch.
     */
    public function getGuruMasukHarian($tanggal, $id_tahun)
    {
        $ts = strtotime($tanggal);
        $tanggalNorm = ($ts !== false) ? date('Y-m-d', $ts) : date('Y-m-d');
        $hariInggris = date('l', strtotime($tanggalNorm));

        $mapHari = [
            'Sunday'    => 'Minggu',
            'Monday'    => 'Senin',
            'Tuesday'   => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday'  => 'Kamis',
            'Friday'    => 'Jumat',
            'Saturday'  => 'Sabtu',
        ];
        $hariIndo = $mapHari[$hariInggris] ?? $hariInggris;

        // 1. Cek hari libur nasional / lembaga
        $stmtLibur = $this->db->prepare("
            SELECT * FROM hari_libur
            WHERE :tanggal BETWEEN tanggal_mulai AND tanggal_selesai
            LIMIT 1
        ");
        $stmtLibur->execute(['tanggal' => $tanggalNorm]);
        $libur = $stmtLibur->fetch(PDO::FETCH_ASSOC) ?: null;

        // 2. Ambil seluruh jadwal mengajar lintas kelas pada hari & tahun aktif
        $sqlJadwal = "
            SELECT
                e.id_employe,
                e.nama AS nama_guru,
                e.pin,
                k.id_kelas,
                k.kelas AS nama_kelas,
                m.nama_mapel,
                m.kode_mapel,
                j.jam_mulai,
                j.jam_selesai
            FROM jadwal_pelajaran j
            JOIN mapel_guru mg ON j.id_mapel_guru = mg.id_mapel_guru
            JOIN kelas k ON mg.id_kelas = k.id_kelas
            JOIN mapel m ON mg.id_mapel = m.id_mapel
            JOIN employe e ON mg.id_guru = e.id_employe
            WHERE j.id_tahun_pelajaran = :id_tahun
              AND LOWER(j.hari) = LOWER(:hari)
            ORDER BY e.nama ASC, j.jam_mulai ASC, k.kelas ASC
        ";
        $stmtJadwal = $this->db->prepare($sqlJadwal);
        $stmtJadwal->execute([
            'id_tahun' => $id_tahun,
            'hari'     => $hariIndo,
        ]);
        $rows = $stmtJadwal->fetchAll(PDO::FETCH_ASSOC);

        // Kelompokkan jadwal mengajar per guru & kumpulkan daftar PIN unik non-kosong
        $guruMap = [];
        $pinSet = [];
        foreach ($rows as $row) {
            $idGuru = (int) $row['id_employe'];
            $pin = trim((string) ($row['pin'] ?? ''));

            if (!isset($guruMap[$idGuru])) {
                $guruMap[$idGuru] = [
                    'id_employe'   => $idGuru,
                    'nama_guru'    => (string) ($row['nama_guru'] ?? ''),
                    'pin'          => $pin,
                    'mengajar'     => [],
                    'total_jp'     => 0,
                    'status'       => '',
                    'status_key'   => '',
                    'waktu_datang' => '-',
                    'waktu_pulang' => '-',
                    'terlambat'    => false,
                ];
            }

            $jamMulai = (int) ($row['jam_mulai'] ?? 0);
            $jamSelesai = (int) ($row['jam_selesai'] ?? $jamMulai);
            $jumlahJp = max(1, $jamSelesai - $jamMulai + 1);

            $guruMap[$idGuru]['mengajar'][] = [
                'id_kelas'    => (int) $row['id_kelas'],
                'nama_kelas'  => (string) ($row['nama_kelas'] ?? '-'),
                'nama_mapel'  => (string) ($row['nama_mapel'] ?? '-'),
                'kode_mapel'  => (string) ($row['kode_mapel'] ?? ''),
                'jam_mulai'   => $jamMulai,
                'jam_selesai' => $jamSelesai,
                'jumlah_jp'   => $jumlahJp,
            ];
            $guruMap[$idGuru]['total_jp'] += $jumlahJp;

            if ($pin !== '') {
                $pinSet[$pin] = true;
            }
        }

        $pins = array_keys($pinSet);
        $attendanceMap = [];
        $jadwalKerjaMap = [];

        if (!empty($pins)) {
            $placeholders = implode(',', array_fill(0, count($pins), '?'));

            // 3. Batch query presensi aktual (attendance)
            $sqlAbsen = "
                SELECT pin, status, scan_date, keterangan
                FROM attendance
                WHERE DATE(scan_date) = ? AND pin IN ($placeholders)
                ORDER BY scan_date ASC
            ";
            $stmtAbsen = $this->db->prepare($sqlAbsen);
            $stmtAbsen->execute(array_merge([$tanggalNorm], $pins));
            foreach ($stmtAbsen->fetchAll(PDO::FETCH_ASSOC) as $absen) {
                $p = trim((string) ($absen['pin'] ?? ''));
                if ($p === '') {
                    continue;
                }
                if (!isset($attendanceMap[$p])) {
                    $attendanceMap[$p] = ['datang' => null, 'pulang' => null];
                }
                $st = strtolower(trim((string) ($absen['status'] ?? '')));
                if ($st === 'datang' && $attendanceMap[$p]['datang'] === null) {
                    $attendanceMap[$p]['datang'] = $absen;
                }
                if ($st === 'pulang') {
                    $attendanceMap[$p]['pulang'] = $absen;
                }
            }

            // 4. Batch query jadwal kerja pegawai (jadwal.day memakai bahasa Inggris)
            $sqlKerja = "
                SELECT id_employee AS pin, MIN(waktu_datang) AS jam_masuk, MAX(waktu_pulang) AS jam_pulang
                FROM jadwal
                WHERE day = ? AND id_employee IN ($placeholders)
                GROUP BY id_employee
            ";
            $stmtKerja = $this->db->prepare($sqlKerja);
            $stmtKerja->execute(array_merge([$hariInggris], $pins));
            foreach ($stmtKerja->fetchAll(PDO::FETCH_ASSOC) as $kj) {
                $p = trim((string) ($kj['pin'] ?? ''));
                if ($p !== '') {
                    $jadwalKerjaMap[$p] = $kj;
                }
            }
        }

        // Hitung status presensi & ringkasan
        $hariIni = date('Y-m-d');
        $summary = [
            'total_guru'  => count($guruMap),
            'hadir'       => 0,
            'terlambat'   => 0,
            'izin'        => 0,
            'belum_absen' => 0,
            'libur'       => 0,
        ];

        $guruList = [];
        foreach ($guruMap as $guru) {
            $pin = $guru['pin'];
            $datang = ($pin !== '' && isset($attendanceMap[$pin])) ? $attendanceMap[$pin]['datang'] : null;
            $pulang = ($pin !== '' && isset($attendanceMap[$pin])) ? $attendanceMap[$pin]['pulang'] : null;
            $jadwalKerja = ($pin !== '' && isset($jadwalKerjaMap[$pin])) ? $jadwalKerjaMap[$pin] : null;

            if ($datang) {
                $ketAbsen = strtolower(trim((string) ($datang['keterangan'] ?? '')));
                if ($ketAbsen !== '' && $ketAbsen !== 'hadir') {
                    $guru['status'] = ucwords($ketAbsen);
                    $guru['status_key'] = 'izin';
                    $guru['waktu_datang'] = '-';
                    $guru['waktu_pulang'] = '-';
                    $guru['terlambat'] = false;
                    $summary['izin']++;
                } else {
                    $guru['status'] = 'Hadir';
                    $guru['status_key'] = 'hadir';

                    $infoIn = date('H:i', strtotime($datang['scan_date']));
                    $infoOut = $pulang ? date('H:i', strtotime($pulang['scan_date'])) : '-';

                    $jamJadwalMasuk = (!empty($jadwalKerja['jam_masuk'])) ? $jadwalKerja['jam_masuk'] : '08:00:00';
                    $jamJadwalPulang = (!empty($jadwalKerja['jam_pulang'])) ? $jadwalKerja['jam_pulang'] : '16:00:00';

                    $waktuDatangAktual = strtotime($datang['scan_date']);
                    $waktuDatangJadwal = strtotime($tanggalNorm . ' ' . $jamJadwalMasuk);
                    if ($waktuDatangAktual > $waktuDatangJadwal) {
                        $selisih = (int) round(($waktuDatangAktual - $waktuDatangJadwal) / 60);
                        if ($selisih > 0) {
                            $infoIn .= " (Terlambat {$selisih} menit)";
                            $guru['terlambat'] = true;
                            $summary['terlambat']++;
                        }
                    }

                    if ($pulang) {
                        $waktuPulangAktual = strtotime($pulang['scan_date']);
                        $waktuPulangJadwal = strtotime($tanggalNorm . ' ' . $jamJadwalPulang);
                        if ($waktuPulangAktual < $waktuPulangJadwal) {
                            $selisihPulang = (int) round(($waktuPulangJadwal - $waktuPulangAktual) / 60);
                            if ($selisihPulang > 0) {
                                $infoOut .= " (Pulang Cepat {$selisihPulang} menit)";
                            }
                        }
                    }

                    $guru['waktu_datang'] = $infoIn;
                    $guru['waktu_pulang'] = $infoOut;
                    $summary['hadir']++;
                }
            } elseif ($libur) {
                $guru['status'] = 'Libur ' . ($libur['keterangan'] ?? '');
                $guru['status_key'] = 'libur';
                $summary['libur']++;
            } elseif ($tanggalNorm >= $hariIni) {
                $guru['status'] = 'Belum Scan';
                $guru['status_key'] = 'belum_scan';
                $summary['belum_absen']++;
            } else {
                $guru['status'] = 'Alpa';
                $guru['status_key'] = 'alpa';
                $summary['belum_absen']++;
            }

            $guruList[] = $guru;
        }

        return [
            'tanggal'   => $tanggalNorm,
            'hari'      => $hariIndo,
            'libur'     => $libur,
            'summary'   => $summary,
            'guru_list' => $guruList,
        ];
    }
}
