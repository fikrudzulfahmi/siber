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
    #jadwalTab {
        background-color: #f8f9fa;
        border-radius: 0.75rem;
        padding: 0.5rem;
        display: inline-flex;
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
                    <form action="" method="GET" class="d-flex flex-wrap gap-2 align-items-center mb-3">
            <input type="hidden" name="controller" value="jadwal">
            <input type="hidden" name="method" value="index">
            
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

                </div>
            </div>
        </div>
    </div>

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

    <?php include '../app/views/layouts/footer.php'; ?>