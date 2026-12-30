<?php
/**
 * Model terpusat untuk cloning data antar tahun pelajaran.
 * Semua operasi bersifat idempoten (tidak menggandakan data yang sudah ada)
 * dan dibungkus transaksi agar atomik.
 */
class CloneTahunModel
{
    private PDO $db;

    public function __construct(PDO $pdo)
    {
        $this->db = $pdo;
    }

    public function getSemuaTahun(): array
    {
        return $this->db->query(
            "SELECT id_tahun_pelajaran, tahun_pelajaran, semester, status
             FROM tahun_pelajaran
             ORDER BY id_tahun_pelajaran DESC"
        )->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getTahunAktif(): ?array
    {
        $stmt = $this->db->query(
            "SELECT id_tahun_pelajaran, tahun_pelajaran, semester, status
             FROM tahun_pelajaran
             WHERE status = 'Aktif'
             LIMIT 1"
        );
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Clone pembagian mapel_guru dari tahun asal ke tahun tujuan.
     * Jika $id_mapel diisi, hanya mapel tersebut yang disalin.
     *
     * @return array{berhasil:int, dilewati:int}
     */
    public function cloneMapelGuru(int $id_tahun_asal, int $id_tahun_tujuan, ?int $id_mapel = null): array
    {
        if ($id_tahun_asal <= 0 || $id_tahun_tujuan <= 0 || $id_tahun_asal === $id_tahun_tujuan) {
            return ['berhasil' => 0, 'dilewati' => 0];
        }

        $punyaUrutan = $this->hasColumn('mapel_guru', 'urutan');
        $kolomUrutan = $punyaUrutan ? ', urutan' : '';

        $sql = "SELECT id_mapel, id_kelas, id_guru{$kolomUrutan}
                FROM mapel_guru
                WHERE id_tahun_pelajaran = ?";
        $params = [$id_tahun_asal];
        if ($id_mapel !== null && $id_mapel > 0) {
            $sql .= " AND id_mapel = ?";
            $params[] = $id_mapel;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($rows)) {
            return ['berhasil' => 0, 'dilewati' => 0];
        }

        $cek = $this->db->prepare(
            "SELECT COUNT(*) FROM mapel_guru
             WHERE id_mapel = ? AND id_kelas = ? AND id_guru = ? AND id_tahun_pelajaran = ?"
        );
        $insSql = $punyaUrutan
            ? "INSERT INTO mapel_guru (id_mapel, id_kelas, id_guru, id_tahun_pelajaran, urutan) VALUES (?, ?, ?, ?, ?)"
            : "INSERT INTO mapel_guru (id_mapel, id_kelas, id_guru, id_tahun_pelajaran) VALUES (?, ?, ?, ?)";
        $ins = $this->db->prepare($insSql);

        $berhasil = 0;
        $dilewati = 0;

        $this->db->beginTransaction();
        try {
            foreach ($rows as $row) {
                $cek->execute([
                    $row['id_mapel'],
                    $row['id_kelas'],
                    $row['id_guru'],
                    $id_tahun_tujuan,
                ]);
                if ((int) $cek->fetchColumn() > 0) {
                    $dilewati++;
                    continue;
                }

                $values = [
                    $row['id_mapel'],
                    $row['id_kelas'],
                    $row['id_guru'],
                    $id_tahun_tujuan,
                ];
                if ($punyaUrutan) {
                    $values[] = (int) ($row['urutan'] ?? 0);
                }
                $ins->execute($values);
                $berhasil++;
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return ['berhasil' => $berhasil, 'dilewati' => $dilewati];
    }

    /**
     * Clone jadwal_pelajaran dari tahun asal ke tahun tujuan.
     * Mencocokkan id_mapel_guru di tahun tujuan berdasarkan (id_mapel, id_kelas, id_guru).
     *
     * @return array{berhasil:int, dilewati:int, tanpa_mapel_guru:int}
     */
    public function cloneJadwal(int $id_tahun_asal, int $id_tahun_tujuan, ?int $id_kelas = null): array
    {
        if ($id_tahun_asal <= 0 || $id_tahun_tujuan <= 0 || $id_tahun_asal === $id_tahun_tujuan) {
            return ['berhasil' => 0, 'dilewati' => 0, 'tanpa_mapel_guru' => 0];
        }

        $sql = "SELECT j.hari, j.jam_mulai, j.jam_selesai, mg.id_mapel, mg.id_kelas, mg.id_guru
                FROM jadwal_pelajaran j
                JOIN mapel_guru mg ON j.id_mapel_guru = mg.id_mapel_guru
                WHERE j.id_tahun_pelajaran = ?";
        $params = [$id_tahun_asal];
        if ($id_kelas !== null && $id_kelas > 0) {
            $sql .= " AND mg.id_kelas = ?";
            $params[] = $id_kelas;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($rows)) {
            return ['berhasil' => 0, 'dilewati' => 0, 'tanpa_mapel_guru' => 0];
        }

        $findMg = $this->db->prepare(
            "SELECT id_mapel_guru FROM mapel_guru
             WHERE id_mapel = ? AND id_kelas = ? AND id_guru = ? AND id_tahun_pelajaran = ?
             LIMIT 1"
        );
        $cekBentrok = $this->db->prepare(
            "SELECT COUNT(*) FROM jadwal_pelajaran j
             JOIN mapel_guru mg ON j.id_mapel_guru = mg.id_mapel_guru
             WHERE mg.id_kelas = ?
               AND j.id_tahun_pelajaran = ?
               AND j.hari = ?
               AND (
                   (? >= j.jam_mulai AND ? < j.jam_selesai) OR
                   (? > j.jam_mulai AND ? <= j.jam_selesai) OR
                   (j.jam_mulai >= ? AND j.jam_selesai <= ?)
               )"
        );
        $ins = $this->db->prepare(
            "INSERT INTO jadwal_pelajaran (id_mapel_guru, id_tahun_pelajaran, hari, jam_mulai, jam_selesai)
             VALUES (?, ?, ?, ?, ?)"
        );

        $berhasil = 0;
        $dilewati = 0;
        $tanpaMg = 0;

        $this->db->beginTransaction();
        try {
            foreach ($rows as $row) {
                $findMg->execute([
                    $row['id_mapel'],
                    $row['id_kelas'],
                    $row['id_guru'],
                    $id_tahun_tujuan,
                ]);
                $idMgTujuan = $findMg->fetchColumn();
                if (!$idMgTujuan) {
                    $tanpaMg++;
                    continue;
                }

                $cekBentrok->execute([
                    $row['id_kelas'],
                    $id_tahun_tujuan,
                    $row['hari'],
                    $row['jam_mulai'], $row['jam_mulai'],
                    $row['jam_selesai'], $row['jam_selesai'],
                    $row['jam_mulai'], $row['jam_selesai'],
                ]);
                if ((int) $cekBentrok->fetchColumn() > 0) {
                    $dilewati++;
                    continue;
                }

                $ins->execute([
                    (int) $idMgTujuan,
                    $id_tahun_tujuan,
                    $row['hari'],
                    $row['jam_mulai'],
                    $row['jam_selesai'],
                ]);
                $berhasil++;
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return [
            'berhasil' => $berhasil,
            'dilewati' => $dilewati,
            'tanpa_mapel_guru' => $tanpaMg,
        ];
    }

    /**
     * Clone rapor_setting dari tahun asal ke tahun tujuan.
     * Status hasil clone selalu non-aktif dan terkunci agar aman.
     *
     * @return array{berhasil:int, dilewati:int}
     */
    public function cloneSettingRapor(int $id_tahun_asal, int $id_tahun_tujuan): array
    {
        if ($id_tahun_asal <= 0 || $id_tahun_tujuan <= 0 || $id_tahun_asal === $id_tahun_tujuan) {
            return ['berhasil' => 0, 'dilewati' => 0];
        }

        $stmt = $this->db->prepare("SELECT * FROM rapor_setting WHERE id_tahun_pelajaran = ?");
        $stmt->execute([$id_tahun_asal]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($rows)) {
            return ['berhasil' => 0, 'dilewati' => 0];
        }

        $punyaKertasRapor = $this->hasColumn('rapor_setting', 'kertas_rapor');
        $punyaKertasPeringkat = $this->hasColumn('rapor_setting', 'kertas_peringkat');

        $cek = $this->db->prepare(
            "SELECT COUNT(*) FROM rapor_setting WHERE id_tahun_pelajaran = ? AND jenis_rapor = ?"
        );

        $cols = ['id_tahun_pelajaran', 'jenis_rapor', 'tgl_pembagian', 'is_kenaikan', 'is_active', 'is_locked'];
        if ($punyaKertasRapor) {
            $cols[] = 'kertas_rapor';
        }
        if ($punyaKertasPeringkat) {
            $cols[] = 'kertas_peringkat';
        }
        $placeholders = implode(', ', array_fill(0, count($cols), '?'));
        $ins = $this->db->prepare(
            "INSERT INTO rapor_setting (" . implode(', ', $cols) . ") VALUES ({$placeholders})"
        );

        $berhasil = 0;
        $dilewati = 0;

        $this->db->beginTransaction();
        try {
            foreach ($rows as $row) {
                $cek->execute([$id_tahun_tujuan, $row['jenis_rapor']]);
                if ((int) $cek->fetchColumn() > 0) {
                    $dilewati++;
                    continue;
                }

                $values = [
                    $id_tahun_tujuan,
                    $row['jenis_rapor'],
                    $row['tgl_pembagian'],
                    (int) ($row['is_kenaikan'] ?? 0),
                    0, // is_active = non-aktif
                    1, // is_locked = terkunci sampai ditinjau admin
                ];
                if ($punyaKertasRapor) {
                    $values[] = in_array($row['kertas_rapor'] ?? '', ['A4', 'F4'], true) ? $row['kertas_rapor'] : 'A4';
                }
                if ($punyaKertasPeringkat) {
                    $values[] = in_array($row['kertas_peringkat'] ?? '', ['A4', 'F4'], true) ? $row['kertas_peringkat'] : 'A4';
                }
                $ins->execute($values);
                $berhasil++;
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return ['berhasil' => $berhasil, 'dilewati' => $dilewati];
    }

    /**
     * Clone urutan mapel rapor (mapel_guru.urutan) dari tahun asal ke tahun tujuan.
     *
     * @return array{berhasil:int, dilewati:int}
     */
    public function cloneUrutanMapel(int $id_tahun_asal, int $id_tahun_tujuan, ?int $id_kelas = null): array
    {
        if ($id_tahun_asal <= 0 || $id_tahun_tujuan <= 0 || $id_tahun_asal === $id_tahun_tujuan) {
            return ['berhasil' => 0, 'dilewati' => 0];
        }

        if (!$this->hasColumn('mapel_guru', 'urutan')) {
            return ['berhasil' => 0, 'dilewati' => 0];
        }

        $sql = "SELECT id_kelas, id_mapel, urutan
                FROM mapel_guru
                WHERE id_tahun_pelajaran = ? AND urutan > 0";
        $params = [$id_tahun_asal];
        if ($id_kelas !== null && $id_kelas > 0) {
            $sql .= " AND id_kelas = ?";
            $params[] = $id_kelas;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($rows)) {
            return ['berhasil' => 0, 'dilewati' => 0];
        }

        $upd = $this->db->prepare(
            "UPDATE mapel_guru SET urutan = ?
             WHERE id_tahun_pelajaran = ? AND id_kelas = ? AND id_mapel = ?"
        );

        $berhasil = 0;
        $dilewati = 0;

        $this->db->beginTransaction();
        try {
            foreach ($rows as $row) {
                $upd->execute([
                    (int) $row['urutan'],
                    $id_tahun_tujuan,
                    (int) $row['id_kelas'],
                    (int) $row['id_mapel'],
                ]);
                if ($upd->rowCount() > 0) {
                    $berhasil += $upd->rowCount();
                } else {
                    $dilewati++;
                }
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return ['berhasil' => $berhasil, 'dilewati' => $dilewati];
    }

    /**
     * Clone urutan absen siswa (ploting_siswa.urutan) satu kelas dari tahun asal ke tahun tujuan.
     * Hanya berlaku bagi siswa yang sama (id_siswa) dan sudah diploting di kelas/tahun tujuan.
     *
     * @return array{berhasil:int, dilewati:int}
     */
    public function cloneUrutanSiswa(int $id_tahun_asal, int $id_tahun_tujuan, int $id_kelas): array
    {
        if ($id_tahun_asal <= 0 || $id_tahun_tujuan <= 0 || $id_kelas <= 0 || $id_tahun_asal === $id_tahun_tujuan) {
            return ['berhasil' => 0, 'dilewati' => 0];
        }

        $stmt = $this->db->prepare(
            "SELECT id_siswa, urutan
             FROM ploting_siswa
             WHERE id_kelas = ? AND id_tahun = ? AND urutan IS NOT NULL AND urutan > 0
             ORDER BY urutan ASC"
        );
        $stmt->execute([$id_kelas, $id_tahun_asal]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($rows)) {
            return ['berhasil' => 0, 'dilewati' => 0];
        }

        $upd = $this->db->prepare(
            "UPDATE ploting_siswa SET urutan = ?
             WHERE id_kelas = ? AND id_tahun = ? AND id_siswa = ?"
        );

        $berhasil = 0;
        $dilewati = 0;

        $this->db->beginTransaction();
        try {
            foreach ($rows as $row) {
                $upd->execute([
                    (int) $row['urutan'],
                    $id_kelas,
                    $id_tahun_tujuan,
                    (int) $row['id_siswa'],
                ]);
                if ($upd->rowCount() > 0) {
                    $berhasil++;
                } else {
                    $dilewati++;
                }
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return ['berhasil' => $berhasil, 'dilewati' => $dilewati];
    }

    /**
     * Clone ekstrakurikuler dari tahun asal ke tahun tujuan.
     * Opsional ikut salin anggota siswa yang sudah terdaftar di ploting_siswa tahun tujuan.
     *
     * @return array{berhasil:int, dilewati:int, anggota_berhasil:int}
     */
    public function cloneEkstra(int $id_tahun_asal, int $id_tahun_tujuan, bool $ikut_anggota = false): array
    {
        if ($id_tahun_asal <= 0 || $id_tahun_tujuan <= 0 || $id_tahun_asal === $id_tahun_tujuan) {
            return ['berhasil' => 0, 'dilewati' => 0, 'anggota_berhasil' => 0];
        }

        $stmt = $this->db->prepare(
            "SELECT id_ekstra, nama_ekstra, id_guru_pengampu, keterangan
             FROM ekstra
             WHERE id_tahun_pelajaran = ?"
        );
        $stmt->execute([$id_tahun_asal]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($rows)) {
            return ['berhasil' => 0, 'dilewati' => 0, 'anggota_berhasil' => 0];
        }

        $cekEkstra = $this->db->prepare(
            "SELECT id_ekstra FROM ekstra
             WHERE id_tahun_pelajaran = ? AND LOWER(TRIM(nama_ekstra)) = LOWER(TRIM(?))
             LIMIT 1"
        );
        $insEkstra = $this->db->prepare(
            "INSERT INTO ekstra (nama_ekstra, id_guru_pengampu, id_tahun_pelajaran, keterangan)
             VALUES (?, ?, ?, ?)"
        );
        $getAnggotaAsal = $this->db->prepare(
            "SELECT ps.id_siswa
             FROM ekstra_anggota ae
             JOIN ploting_siswa ps ON ae.id_ploting_siswa = ps.id_ploting
             WHERE ae.id_ekstra = ?"
        );
        $findPlotingTujuan = $this->db->prepare(
            "SELECT id_ploting FROM ploting_siswa
             WHERE id_siswa = ? AND id_tahun = ?
             LIMIT 1"
        );
        $cekAnggota = $this->db->prepare(
            "SELECT COUNT(*) FROM ekstra_anggota WHERE id_ekstra = ? AND id_ploting_siswa = ?"
        );
        $insAnggota = $this->db->prepare(
            "INSERT INTO ekstra_anggota (id_ekstra, id_ploting_siswa) VALUES (?, ?)"
        );

        $berhasil = 0;
        $dilewati = 0;
        $anggotaBerhasil = 0;

        $this->db->beginTransaction();
        try {
            foreach ($rows as $row) {
                $cekEkstra->execute([$id_tahun_tujuan, $row['nama_ekstra']]);
                $idEkstraTujuan = $cekEkstra->fetchColumn();

                if ($idEkstraTujuan) {
                    $dilewati++;
                    $idEkstraTujuan = (int) $idEkstraTujuan;
                } else {
                    $insEkstra->execute([
                        $row['nama_ekstra'],
                        $row['id_guru_pengampu'],
                        $id_tahun_tujuan,
                        $row['keterangan'],
                    ]);
                    $idEkstraTujuan = (int) $this->db->lastInsertId();
                    $berhasil++;
                }

                if ($ikut_anggota && $idEkstraTujuan > 0) {
                    $getAnggotaAsal->execute([$row['id_ekstra']]);
                    foreach ($getAnggotaAsal->fetchAll(PDO::FETCH_COLUMN) as $idSiswa) {
                        $findPlotingTujuan->execute([(int) $idSiswa, $id_tahun_tujuan]);
                        $idPlotingTujuan = $findPlotingTujuan->fetchColumn();
                        if (!$idPlotingTujuan) {
                            continue;
                        }
                        $cekAnggota->execute([$idEkstraTujuan, (int) $idPlotingTujuan]);
                        if ((int) $cekAnggota->fetchColumn() > 0) {
                            continue;
                        }
                        $insAnggota->execute([$idEkstraTujuan, (int) $idPlotingTujuan]);
                        $anggotaBerhasil++;
                    }
                }
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return [
            'berhasil' => $berhasil,
            'dilewati' => $dilewati,
            'anggota_berhasil' => $anggotaBerhasil,
        ];
    }

    /**
     * Clone deadline_perangkat dari tahun asal ke tahun tujuan.
     *
     * @return array{berhasil:int, dilewati:int}
     */
    public function cloneDeadlinePerangkat(int $id_tahun_asal, int $id_tahun_tujuan): array
    {
        return $this->cloneDeadlineTable(
            'deadline_perangkat',
            'jenis_perangkat',
            $id_tahun_asal,
            $id_tahun_tujuan
        );
    }

    /**
     * Clone deadline_program_struktural dari tahun asal ke tahun tujuan.
     *
     * @return array{berhasil:int, dilewati:int}
     */
    public function cloneDeadlineProgramStruktural(int $id_tahun_asal, int $id_tahun_tujuan): array
    {
        return $this->cloneDeadlineTable(
            'deadline_program_struktural',
            'jenis_program',
            $id_tahun_asal,
            $id_tahun_tujuan
        );
    }

    /**
     * Helper bersama untuk tabel deadline perangkat & program struktural.
     *
     * @return array{berhasil:int, dilewati:int}
     */
    private function cloneDeadlineTable(string $table, string $jenisCol, int $id_tahun_asal, int $id_tahun_tujuan): array
    {
        if ($id_tahun_asal <= 0 || $id_tahun_tujuan <= 0 || $id_tahun_asal === $id_tahun_tujuan) {
            return ['berhasil' => 0, 'dilewati' => 0];
        }

        $allowed = [
            'deadline_perangkat' => 'jenis_perangkat',
            'deadline_program_struktural' => 'jenis_program',
        ];
        if (!isset($allowed[$table]) || $allowed[$table] !== $jenisCol) {
            throw new InvalidArgumentException('Tabel deadline tidak dikenal.');
        }

        $stmt = $this->db->prepare(
            "SELECT {$jenisCol} AS jenis, tanggal_deadline FROM {$table} WHERE id_tahun_pelajaran = ?"
        );
        $stmt->execute([$id_tahun_asal]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($rows)) {
            return ['berhasil' => 0, 'dilewati' => 0];
        }

        $cek = $this->db->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE id_tahun_pelajaran = ? AND {$jenisCol} = ?"
        );
        $ins = $this->db->prepare(
            "INSERT INTO {$table} (id_tahun_pelajaran, {$jenisCol}, tanggal_deadline, dibuat_pada)
             VALUES (?, ?, ?, NOW())"
        );

        $berhasil = 0;
        $dilewati = 0;

        $this->db->beginTransaction();
        try {
            foreach ($rows as $row) {
                $cek->execute([$id_tahun_tujuan, $row['jenis']]);
                if ((int) $cek->fetchColumn() > 0) {
                    $dilewati++;
                    continue;
                }
                $ins->execute([$id_tahun_tujuan, $row['jenis'], $row['tanggal_deadline']]);
                $berhasil++;
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return ['berhasil' => $berhasil, 'dilewati' => $dilewati];
    }

    /**
     * Clone program_kerja dari tahun asal ke tahun tujuan.
     * Jika $created_by diisi (> 0), hanya program kerja milik user tersebut yang disalin.
     * Duplikasi dicegah berdasarkan (created_by, id_tahun_pelajaran, LOWER(TRIM(nama_program))).
     *
     * @return array{berhasil:int, dilewati:int}
     */
    public function cloneProgramKerja(int $id_tahun_asal, int $id_tahun_tujuan, ?int $created_by = null): array
    {
        if ($id_tahun_asal <= 0 || $id_tahun_tujuan <= 0 || $id_tahun_asal === $id_tahun_tujuan) {
            return ['berhasil' => 0, 'dilewati' => 0];
        }

        $sql = "SELECT nama_program, deskripsi_default, created_by
                FROM program_kerja
                WHERE id_tahun_pelajaran = ?";
        $params = [$id_tahun_asal];
        if ($created_by !== null && $created_by > 0) {
            $sql .= " AND created_by = ?";
            $params[] = $created_by;
        }
        $sql .= " ORDER BY id_program ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($rows)) {
            return ['berhasil' => 0, 'dilewati' => 0];
        }

        $cek = $this->db->prepare(
            "SELECT COUNT(*) FROM program_kerja
             WHERE id_tahun_pelajaran = ? AND created_by = ? AND LOWER(TRIM(nama_program)) = LOWER(TRIM(?))"
        );
        $ins = $this->db->prepare(
            "INSERT INTO program_kerja (nama_program, deskripsi_default, id_tahun_pelajaran, created_by, created_at)
             VALUES (?, ?, ?, ?, ?)"
        );

        $now = date('Y-m-d H:i:s');
        $berhasil = 0;
        $dilewati = 0;

        $this->db->beginTransaction();
        try {
            foreach ($rows as $row) {
                $cek->execute([
                    $id_tahun_tujuan,
                    $row['created_by'],
                    $row['nama_program'],
                ]);
                if ((int) $cek->fetchColumn() > 0) {
                    $dilewati++;
                    continue;
                }

                $ins->execute([
                    $row['nama_program'],
                    $row['deskripsi_default'],
                    $id_tahun_tujuan,
                    $row['created_by'],
                    $now,
                ]);
                $berhasil++;
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return ['berhasil' => $berhasil, 'dilewati' => $dilewati];
    }

    private function hasColumn(string $table, string $column): bool
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?"
            );
            $stmt->execute([$table, $column]);
            return (int) $stmt->fetchColumn() > 0;
        } catch (Throwable $e) {
            return false;
        }
    }
}
