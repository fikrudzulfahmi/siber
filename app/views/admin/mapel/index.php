<?php include '../app/views/layouts/header.php'; ?>
<?php include '../app/views/layouts/sidebar.php'; ?>


<div class="container-fluid py-4">





    <div class="row">
        <div class="col-12">
            <div class="card my-4">
                <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
                    <div class="bg-gradient-success shadow-success border-radius-lg pt-4 pb-3">
                        <h6 class="text-white text-capitalize ps-3">Daftar Mata Pelajaran</h6>
                    </div>
                </div>

                <?php if (!isLevel($id_level, 7)): ?>
                    <div class="my-4 mx-4 d-flex flex-wrap gap-2">
                        <a href="?controller=mapel&method=create" class="btn btn-success mb-0">Tambah Mata Pelajaran</a>
                        <button type="button" class="btn btn-outline-info mb-0" data-bs-toggle="modal" data-bs-target="#modalCloneMapelAll">
                            <i class="material-icons-round text-xs me-1 align-middle">content_copy</i> Clone Kelas & Guru
                        </button>
                    </div>
                <?php endif; ?>
                <div class="card-body px-0 pb-2">
                    <div class="table-responsive p-4">
                        <table id="datatable" class="table table-bordered table-striped align-items-center mb-0">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Kode Mapel</th>
                                    <th>Mata Pelajaran</th>
                                    <th>Tingkat</th>
                                    <th>Kelas & Guru</th>
                                    <?php if (!isLevel($id_level, 7)): ?>
                                        <th>Aksi</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($mapel as $row): ?>
                                    <tr>
                                        <td></td>
                                        <td><?= sec_e($row['kode_mapel']) ?></td>
                                        <td><?= sec_e($row['nama_mapel']) ?></td>
                                        <td><?= sec_e($row['tingkat_mapel']) ?></td>
                                        <td>
                                            <a href="?controller=mapel&method=guru&id=<?= sec_e($row['id_mapel']) ?>" class="btn btn-secondary btn-sm">Lihat</a>
                                        </td>
                                        <?php if (!isLevel($id_level, 7)): ?>
                                            <td>
                                                <a href="?controller=mapel&method=edit&id=<?= sec_e($row['id_mapel']) ?>" class="btn btn-success btn-sm">Edit</a>
                                                <a href="?controller=mapel&method=delete&id=<?= sec_e($row['id_mapel']) ?>"
                                                    class="btn btn-danger btn-sm delete-btn">
                                                    Hapus
                                                </a>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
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
                text: "Mapel yang dihapus tidak dapat dikembalikan!",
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
    $clone_modal_id = 'modalCloneMapelAll';
    $clone_modal_title = 'Clone Semua Kelas & Guru';
    $clone_modal_desc = 'Salin seluruh pembagian Kelas & Guru pengampu (semua mapel) dari tahun pelajaran sebelumnya. Kombinasi yang sudah ada akan dilewati.';
    $clone_modal_action = '?controller=mapel&method=cloneGuru';
    $clone_tahun_list = $tahun_list ?? [];
    $clone_tahun_tujuan = (int) ($tahun_aktif['id_tahun_pelajaran'] ?? 0);
    $clone_pilih_tujuan = false;
    $clone_hidden_fields = [];
    $clone_extra_html = '';
    include '../app/views/partials/clone_modal.php';
endif; ?>

<?php include '../app/views/layouts/footer.php'; ?>