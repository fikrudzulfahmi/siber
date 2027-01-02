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
                    $hariList = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                    $hariAktif = $_GET['hari'] ?? $hariList[0];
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
                                href="?controller=jadwal&method=index&mode=guru">
                                <i class="material-icons-round text-sm me-1 align-middle">people</i> Guru Per Hari
                            </a>
                        </li>
                    </ul>

                    <?php if ($mode === 'guru'): ?>
                        <?php $guruPerHari = $guruPerHari ?? []; ?>

                        <!-- Pencarian Cepat -->
                        <div class="row g-2 mb-3">
                            <div class="col-12 col-md-6 col-lg-5">
                                <input type="text"
                                    id="searchGuruPerHari"
                                    class="form-control border rounded-3"
                                    placeholder="Cari nama guru, kelas, atau mata pelajaran..."
                                    aria-label="Cari guru, kelas, atau mata pelajaran">
                            </div>
                        </div>

                        <!-- Tab hari -->
                        <ul class="nav nav-pills mb-3" id="jadwalTab" role="tablist">
                            <?php foreach ($hariList as $hari): ?>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link <?= (strtolower($hari) == strtolower($hariAktif)) ? 'active' : '' ?>"
                                        id="guru-<?= strtolower($hari) ?>-tab"
                                        data-bs-toggle="tab"
                                        data-bs-target="#guru-<?= strtolower($hari) ?>"
                                        type="button" role="tab">
                                        <?= $hari ?>
                                    </button>
                                </li>
                            <?php endforeach; ?>
                        </ul>

                        <!-- Isi tab per hari -->
                        <div class="tab-content mt-3" id="guruTabContent">
                            <?php foreach ($hariList as $hari):
                                $listGuruHari = $guruPerHari[$hari] ?? [];
                            ?>
                                <div class="tab-pane fade <?= (strtolower($hari) == strtolower($hariAktif)) ? 'show active' : '' ?>"
                                    id="guru-<?= strtolower($hari) ?>" role="tabpanel">
                                    <div class="mb-3">
                                        <span class="badge bg-success"><?= count($listGuruHari) ?> Guru Terjadwal</span>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-striped align-items-center mb-0 tabel-guru-per-hari">
                                            <thead>
                                                <tr>
                                                    <th style="width: 50px;">No</th>
                                                    <th>Nama Guru</th>
                                                    <th>Jadwal Mengajar (Jam · Kelas · Mapel)</th>
                                                    <th class="text-center" style="width: 90px;">Total JP</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (empty($listGuruHari)): ?>
                                                    <tr>
                                                        <td colspan="4" class="text-center py-4 text-muted">
                                                            Tidak ada guru yang terjadwal mengajar pada hari <?= sec_e($hari) ?>.
                                                        </td>
                                                    </tr>
                                                <?php else: ?>
                                                    <?php foreach ($listGuruHari as $i => $g):
                                                        $searchParts = [$g['nama_guru'] ?? ''];
                                                        foreach ($g['mengajar'] as $m) {
                                                            $searchParts[] = $m['nama_kelas'] ?? '';
                                                            $searchParts[] = $m['nama_mapel'] ?? '';
                                                        }
                                                        $searchText = strtolower(implode(' ', $searchParts));
                                                    ?>
                                                        <tr class="row-guru-hari" data-search="<?= sec_e($searchText) ?>">
                                                            <td class="align-top"><?= $i + 1 ?></td>
                                                            <td class="align-top fw-bold text-dark"><?= sec_e($g['nama_guru']) ?></td>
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
                                                    <tr class="row-guru-hari-empty d-none">
                                                        <td colspan="4" class="text-center py-4 text-muted">
                                                            Tidak ada data guru yang sesuai dengan pencarian.
                                                        </td>
                                                    </tr>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <script>
                            (function () {
                                const searchInput = document.getElementById('searchGuruPerHari');
                                if (!searchInput) {
                                    return;
                                }

                                function applySearch() {
                                    const q = searchInput.value.trim().toLowerCase();
                                    document.querySelectorAll('.tabel-guru-per-hari').forEach(function (table) {
                                        const rows = table.querySelectorAll('.row-guru-hari');
                                        const emptyRow = table.querySelector('.row-guru-hari-empty');
                                        if (!rows.length) {
                                            return;
                                        }
                                        let visible = 0;
                                        rows.forEach(function (row) {
                                            const show = q === '' || (row.dataset.search || '').includes(q);
                                            row.classList.toggle('d-none', !show);
                                            if (show) {
                                                visible++;
                                            }
                                        });
                                        if (emptyRow) {
                                            emptyRow.classList.toggle('d-none', visible > 0);
                                        }
                                    });
                                }

                                searchInput.addEventListener('input', applySearch);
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