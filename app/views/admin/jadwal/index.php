<?php include '../app/views/layouts/header.php'; ?>
<?php include '../app/views/layouts/sidebar.php'; ?>


<style>
    /* Perbaiki lebar form control agar tidak melebihi parent */
    .form-control,
    .select2-container {
        width: 100% !important;
        max-width: 100% !important;
        box-sizing: border-box;
    }

    /* Hapus overflow horizontal di container utama */
    body,
    html {
        overflow-x: hidden;
    }

    /* Pastikan form container padding responsif */
    .card-body {
        padding-left: 1rem;
        padding-right: 1rem;
    }

    /* Responsif untuk padding dan layout */
    @media (max-width: 768px) {
        .col-md-4 {
            width: 100%;
        }

        .select2-container {
            width: 100% !important;
        }
    }

    /* Custom select2 tampilan tetap */
    .form-control {
        padding-left: 1rem !important;
    }

    .select2-results__option {
        padding-left: 1.5rem !important;
        position: relative;
    }

    .select2-results__option::before {
        content: "☐";
        position: absolute;
        left: 0.5rem;
        color: #aaa;
    }

    .select2-results__option--selected::before {
        content: "☑";
        color: #28a745;
    }
</style>





<style>
    /* Mengatur wadah nav-pills */
    #jadwalTab,
    #jadwalModeSwitch {
        background-color: #f8f9fa;
        border-radius: 0.75rem;
        padding: 0.5rem;
        display: inline-flex;
        flex-wrap: wrap;
        gap: 0.25rem;
        /* Agar background pas dengan isi */
    }

    /* Gaya untuk tombol/link hari */
    .nav-pills .nav-link {
        color: #6c757d;
        /* Warna teks untuk hari tidak aktif */
        font-weight: 600;
        padding: 0.5rem 1rem;
        border-radius: 0.5rem;
        transition: all 0.3s ease-in-out;
    }

    /* Gaya untuk tombol HARI YANG AKTIF */
    .nav-pills .nav-link.active {
        color: #fff;
        /* Gunakan gradient yang sama dengan header card Anda */
        background-color: #28a745;
    }

    /* Efek hover untuk tombol yang tidak aktif */
    .nav-pills .nav-link:not(.active):hover {
        background-color: #e9ecef;
        color: #344767;
    }
</style>



<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="card my-4">
                <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
                    <div class="bg-gradient-success shadow-success border-radius-lg pt-4 pb-3">
                        <h6 class="text-white text-capitalize ps-3">Jadwal Pelajaran</h6>
                    </div>
                </div>

                <div class="card-body px-4 py-4">
                    <?php
                    $mode = $mode ?? 'kelas';
                    $tanggal = $tanggal ?? date('Y-m-d');
                    $tanggalIndo = $tanggalIndo ?? $tanggal;
                    ?>

                    <!-- Switch Mode Tampilan (Opsi A) -->
                    <ul class="nav nav-pills mb-4" id="jadwalModeSwitch" role="tablist">
                        <li class="nav-item" role="presentation">
                            <a class="nav-link <?= ($mode === 'kelas') ? 'active' : '' ?>"
                                href="?controller=jadwal&method=index&mode=kelas&id_kelas=<?= sec_e($id_kelas) ?>">
                                <i class="material-icons-round text-sm me-1 align-middle">view_list</i> Jadwal Per Kelas
                            </a>
                        </li>
                        <li class="nav-item" role="presentation">
                            <a class="nav-link <?= ($mode === 'guru') ? 'active' : '' ?>"
                                href="?controller=jadwal&method=index&mode=guru&tanggal=<?= sec_e($tanggal) ?>">
                                <i class="material-icons-round text-sm me-1 align-middle">people</i> Guru Masuk Harian
                            </a>
                        </li>
                    </ul>

                    <?php if ($mode === 'guru'): ?>
                        <?php
                        $summary = $guruMasukData['summary'] ?? [
                            'total_guru' => 0,
                            'hadir' => 0,
                            'terlambat' => 0,
                            'izin' => 0,
                            'belum_absen' => 0,
                            'libur' => 0,
                        ];
                        $guruList = $guruMasukData['guru_list'] ?? [];
                        $liburInfo = $guruMasukData['libur'] ?? null;
                        $hariTerpilih = $guruMasukData['hari'] ?? '';
                        ?>

                        <!-- Filter Tanggal -->
                        <form action="" method="GET" class="d-flex flex-wrap gap-2 align-items-center mb-3">
                            <input type="hidden" name="controller" value="jadwal">
                            <input type="hidden" name="method" value="index">
                            <input type="hidden" name="mode" value="guru">

                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <label for="filterTanggalGuru" class="form-label mb-0 text-sm fw-bold text-dark">Tanggal:</label>
                                <input type="date"
                                    id="filterTanggalGuru"
                                    name="tanggal"
                                    value="<?= sec_e($tanggal) ?>"
                                    class="form-control border focus-ring focus-ring-success rounded-3"
                                    style="max-width: 200px;"
                                    onchange="this.form.submit()">
                                <a href="?controller=jadwal&method=index&mode=guru" class="btn btn-outline-success btn-sm mb-0">
                                    Hari Ini
                                </a>
                            </div>

                            <span class="badge bg-info text-white ms-md-auto py-2 px-3">
                                <?= sec_e($tanggalIndo) ?>
                            </span>
                        </form>

                        <?php if ($liburInfo): ?>
                            <div class="alert alert-info text-white mb-4">
                                <i class="material-icons-round text-sm me-1 align-middle">event_busy</i>
                                Hari libur: <strong><?= sec_e($liburInfo['keterangan'] ?? 'Libur') ?></strong>
                            </div>
                        <?php endif; ?>

                        <!-- 4 Kartu Ringkasan -->
                        <div class="row g-3 mb-4">
                            <div class="col-6 col-md-3">
                                <div class="card border shadow-none h-100">
                                    <div class="card-body p-3">
                                        <p class="text-xs text-muted mb-1 fw-bold text-uppercase">Total Guru Mengajar</p>
                                        <h5 class="fw-bolder text-dark mb-0"><?= (int) $summary['total_guru'] ?></h5>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="card border shadow-none h-100">
                                    <div class="card-body p-3">
                                        <p class="text-xs text-muted mb-1 fw-bold text-uppercase">Hadir</p>
                                        <h5 class="fw-bolder text-success mb-0"><?= (int) $summary['hadir'] ?></h5>
                                        <?php if ((int) $summary['terlambat'] > 0): ?>
                                            <small class="text-warning fw-bold"><?= (int) $summary['terlambat'] ?> terlambat</small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="card border shadow-none h-100">
                                    <div class="card-body p-3">
                                        <p class="text-xs text-muted mb-1 fw-bold text-uppercase">Izin / Sakit / Dinas</p>
                                        <h5 class="fw-bolder text-warning mb-0"><?= (int) $summary['izin'] ?></h5>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="card border shadow-none h-100">
                                    <div class="card-body p-3">
                                        <p class="text-xs text-muted mb-1 fw-bold text-uppercase">Belum Scan / Alpa</p>
                                        <h5 class="fw-bolder text-danger mb-0"><?= (int) $summary['belum_absen'] ?></h5>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Filter Cepat Client-Side -->
                        <div class="row g-2 mb-3">
                            <div class="col-12 col-md-6">
                                <input type="text"
                                    id="searchGuruMasuk"
                                    class="form-control border rounded-3"
                                    placeholder="Cari nama guru, kelas, atau mata pelajaran..."
                                    aria-label="Cari guru, kelas, atau mata pelajaran">
                            </div>
                            <div class="col-12 col-md-3">
                                <select id="filterStatusGuru" class="form-select border rounded-3 ps-3" aria-label="Filter status kehadiran">
                                    <option value="">Semua Status</option>
                                    <option value="hadir">Hadir</option>
                                    <option value="izin">Izin / Sakit / Dinas</option>
                                    <option value="belum_absen">Belum Scan / Alpa</option>
                                    <option value="libur">Libur</option>
                                </select>
                            </div>
                        </div>

                        <!-- Tabel Guru Masuk Harian -->
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped align-items-center mb-0" id="tabelGuruMasuk">
                                <thead>
                                    <tr>
                                        <th style="width: 50px;">No</th>
                                        <th>Nama Guru</th>
                                        <th>Status Kehadiran</th>
                                        <th>Datang / Pulang</th>
                                        <th>Jadwal Mengajar (Jam · Kelas · Mapel)</th>
                                        <th class="text-center" style="width: 90px;">Total JP</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($guruList)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-4 text-muted">
                                                Tidak ada guru yang terjadwal mengajar pada hari <?= sec_e($hariTerpilih ?: '-') ?>.
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php
                                        $badgeMap = [
                                            'Hadir'      => 'success',
                                            'Belum Scan' => 'light text-dark border',
                                            'Alpa'       => 'danger',
                                            'Izin'       => 'warning',
                                            'Sakit'      => 'dark',
                                            'Dinas-Luar' => 'primary',
                                        ];
                                        foreach ($guruList as $i => $g):
                                            $statusText = (string) ($g['status'] ?? '-');
                                            $statusKey = (string) ($g['status_key'] ?? '');
                                            $filterGroup = ($statusKey === 'belum_scan' || $statusKey === 'alpa') ? 'belum_absen' : $statusKey;
                                            $badgeClass = $badgeMap[$statusText] ?? ($statusKey === 'libur' ? 'info' : 'secondary');

                                            $searchParts = [$g['nama_guru'] ?? ''];
                                            foreach ($g['mengajar'] as $m) {
                                                $searchParts[] = $m['nama_kelas'] ?? '';
                                                $searchParts[] = $m['nama_mapel'] ?? '';
                                            }
                                            $searchText = strtolower(implode(' ', $searchParts));
                                        ?>
                                            <tr class="row-guru-masuk"
                                                data-status="<?= sec_e($filterGroup) ?>"
                                                data-search="<?= sec_e($searchText) ?>">
                                                <td class="align-top"><?= $i + 1 ?></td>
                                                <td class="align-top fw-bold text-dark"><?= sec_e($g['nama_guru']) ?></td>
                                                <td class="align-top">
                                                    <span class="badge bg-<?= $badgeClass ?>"><?= sec_e($statusText) ?></span>
                                                </td>
                                                <td class="align-top text-sm">
                                                    <div><span class="text-muted">Datang:</span> <?= sec_e($g['waktu_datang']) ?></div>
                                                    <div><span class="text-muted">Pulang:</span> <?= sec_e($g['waktu_pulang']) ?></div>
                                                </td>
                                                <td class="align-top">
                                                    <ul class="list-unstyled mb-0 small">
                                                        <?php foreach ($g['mengajar'] as $m):
                                                            $labelJam = ((int) $m['jam_mulai'] === (int) $m['jam_selesai'])
                                                                ? 'Jam ' . (int) $m['jam_mulai']
                                                                : 'Jam ' . (int) $m['jam_mulai'] . '–' . (int) $m['jam_selesai'];
                                                        ?>
                                                            <li class="mb-1">
                                                                <span class="badge bg-light text-dark border me-1"><?= sec_e($labelJam) ?></span>
                                                                <strong><?= sec_e($m['nama_kelas']) ?></strong>
                                                                &middot; <?= sec_e($m['nama_mapel']) ?>
                                                            </li>
                                                        <?php endforeach; ?>
                                                    </ul>
                                                </td>
                                                <td class="align-top text-center fw-bold"><?= (int) $g['total_jp'] ?> JP</td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <tr id="rowGuruMasukEmpty" class="d-none">
                                            <td colspan="6" class="text-center py-4 text-muted">
                                                Tidak ada data guru yang sesuai dengan filter pencarian.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <script>
                            (function () {
                                const searchInput = document.getElementById('searchGuruMasuk');
                                const statusSelect = document.getElementById('filterStatusGuru');
                                const rows = document.querySelectorAll('.row-guru-masuk');
                                const emptyRow = document.getElementById('rowGuruMasukEmpty');

                                if (!searchInput || !statusSelect || !rows.length) {
                                    return;
                                }

                                function applyFilter() {
                                    const q = searchInput.value.trim().toLowerCase();
                                    const st = statusSelect.value;
                                    let visible = 0;

                                    rows.forEach(function (row) {
                                        const matchSearch = q === '' || (row.dataset.search || '').includes(q);
                                        const matchStatus = st === '' || (row.dataset.status || '') === st;
                                        const show = matchSearch && matchStatus;
                                        row.classList.toggle('d-none', !show);
                                        if (show) {
                                            visible++;
                                        }
                                    });

                                    if (emptyRow) {
                                        emptyRow.classList.toggle('d-none', visible > 0);
                                    }
                                }

                                searchInput.addEventListener('input', applyFilter);
                                statusSelect.addEventListener('change', applyFilter);
                            })();
                        </script>
                    <?php else: ?>
                    <form action="" method="GET" class="d-flex flex-wrap gap-2 align-items-center mb-3">
            <input type="hidden" name="controller" value="jadwal">
            <input type="hidden" name="method" value="index">
            <input type="hidden" name="mode" value="kelas">
            
            <select name="id_kelas" class="form-control border focus-ring focus-ring-success rounded-3 flex-grow-1" style="max-width: 320px;" onchange="this.form.submit()">
                <?php foreach ($kelasList as $k): ?>
                    <option value="<?= sec_e($k['id_kelas']) ?>" <?= ($id_kelas == $k['id_kelas']) ? 'selected' : '' ?>>
                        <?= sec_e($k['kelas']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <?php if (!isLevel($id_level, 7)): ?>
                <button type="button" class="btn btn-outline-info btn-sm mb-0" data-bs-toggle="modal" data-bs-target="#modalCloneJadwal">
                    <i class="material-icons-round text-xs me-1 align-middle">content_copy</i> Clone dari Tahun Lain
                </button>
            <?php endif; ?>
        </form>




                    <!-- Tab hari -->
                    <?php $hariList = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                    $hariAktif = $_GET['hari'] ?? $hariList[0];  ?>
                    <ul class="nav nav-pills mb-3" id="jadwalTab" role="tablist">
                        <?php foreach ($hariList as $hari): ?>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link <?= (strtolower($hari) == strtolower($hariAktif)) ? 'active' : '' ?>"
                                    id="<?= strtolower($hari) ?>-tab"
                                    data-bs-toggle="tab"
                                    data-bs-target="#<?= strtolower($hari) ?>"
                                    type="button" role="tab">
                                    <?= $hari ?>
                                </button>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <!-- Isi tab -->
                    <div class="tab-content mt-3" id="jadwalTabContent">
                        <?php foreach ($hariList as $hari): ?>
                            <div class="tab-pane fade <?= (strtolower($hari) == strtolower($hariAktif)) ? 'show active' : '' ?>"
                                id="<?= strtolower($hari) ?>" role="tabpanel">
                                <?php if (!isLevel($id_level, 7)): ?>
                                    <div class="my-4 mx-4">
    <a href="?controller=jadwal&method=create&id_kelas=<?= $id_kelas; ?>&hari=<?= $hari; ?>" class="btn btn-success mb-3">Tambah Jadwal</a>
                                    </div>
                                <?php endif; ?>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped align-items-center mb-0">
                                    <thead>
                                        <tr>
                                            <th>Jam</th>
                                            <th>Mata Pelajaran</th>
                                            <th>Guru</th>
                                            <?php if (!isLevel($id_level, 7)): ?>
                                                <th>Aksi</th>
                                            <?php endif; ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $found = false;
                                        foreach ($jadwal as $j):
                                            if ($j['hari'] == $hari): $found = true; ?>
                                                <tr>
                                                    <td><?= sec_e($j['jam_mulai']) ?> - <?= sec_e($j['jam_selesai']) ?></td>
                                                    <td><?= sec_e($j['nama_mapel']) ?></td>
                                                    <td><?= sec_e($j['nama_guru']) ?></td>
                                                    <?php if (!isLevel($id_level, 7)): ?>
                                                        <td>
                                                            <a href="?controller=jadwal&method=delete&id=<?= $j['id_jadwal'] ?>&id_kelas=<?= $id_kelas ?>&hari=<?= $hari; ?>"
                                                                class="btn btn-danger btn-sm delete-btn">
                                                                Hapus
                                                            </a>

                                                        </td>
                                                    <?php endif; ?>
                                                </tr>
                                        <?php endif;
                                        endforeach; ?>
                                        <?php if (!$found): ?>
                                            <tr>
                                                <td colspan="4" class="text-center">Tidak ada jadwal</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
</div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                </div>
            </div>
        </div>
    </div>

    <?php if ($mode === 'kelas'): ?>
    <script>
        document.querySelectorAll('.delete-btn').forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault(); // Mencegah link langsung berjalan
                const href = this.getAttribute('href');
                Swal.fire({
                    title: 'Apakah Anda yakin?',
                    text: "Jadwal yang dihapus tidak dapat dikembalikan!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Ya, hapus!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = href; // Lanjutkan ke link hapus jika dikonfirmasi
                    }
                });
            });
        });
    </script>

    <?php if (!isLevel($id_level, 7)):
        $clone_modal_id = 'modalCloneJadwal';
        $clone_modal_title = 'Clone Jadwal Pelajaran';
        $clone_modal_desc = 'Salin jadwal dari tahun pelajaran sebelumnya ke tahun aktif. Pastikan Kelas & Guru mapel sudah di-clone terlebih dahulu. Jadwal bentrok akan dilewati.';
        $clone_modal_action = '?controller=jadwal&method=cloneJadwal';
        $clone_tahun_list = $tahun_list ?? [];
        $clone_tahun_tujuan = (int) ($tahun_aktif['id_tahun_pelajaran'] ?? 0);
        $clone_pilih_tujuan = false;
        $clone_hidden_fields = ['id_kelas' => (int) $id_kelas];
        $clone_extra_html = '<div class="mb-2"><label class="form-label text-xs fw-bold text-dark mb-1">Cakupan Cloning</label>'
            . '<select name="cakupan" class="form-select form-select-sm border ps-2">'
            . '<option value="kelas">Hanya kelas yang sedang dipilih</option>'
            . '<option value="semua">Semua kelas</option>'
            . '</select></div>';
        include '../app/views/partials/clone_modal.php';
    endif; ?>
    <?php endif; ?>

    <?php include '../app/views/layouts/footer.php'; ?>