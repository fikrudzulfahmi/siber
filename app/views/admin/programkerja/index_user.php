<?php include '../app/views/layouts/header.php'; ?>
<?php include '../app/views/layouts/sidebar.php'; ?>

<div class="container-fluid py-4">


    <div class="row">
        <div class="col-12">
            <div class="card my-4">

                <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
                    <div class="bg-gradient-success shadow-success border-radius-lg pt-4 pb-3 d-flex flex-wrap justify-content-between align-items-center gap-2 pe-3">
                        <h6 class="text-white ps-3 mb-0">Program Kerja</h6>
                        <?php if (!empty($tahunAktif)): ?>
                            <button type="button" class="btn btn-sm btn-outline-white mb-0" data-bs-toggle="modal" data-bs-target="#modalCloneProgramKerjaUser">
                                <i class="material-icons-round text-xs me-1 align-middle">content_copy</i> Clone dari Tahun Lain
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="my-4 mx-4">
                    <a href="?controller=programKerja&method=create" class="btn btn-success">
                        Tambah Program Kerja
                    </a>
                </div>

                <div class="card-body px-0 pb-2">
                    <div class="table-responsive p-4">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th width="40">No</th>
                                    <th>Program Kerja</th>
                                    <th>Pembuat</th>
                                    <th width="150">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($programKerja)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted">
                                            Belum ada program kerja
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php $no = 1;
                                    foreach ($programKerja as $row): ?>
                                        <tr>
                                            <td><?= $no++ ?></td>
                                            <td>
                                                <strong><?= htmlspecialchars($row['nama_program']) ?></strong><br>
                                                <small class="text-muted">
                                                    <?= nl2br(htmlspecialchars($row['deskripsi_default'])) ?>
                                                </small>
                                            </td>
                                            <td><?= sec_e($row['nama'] ?? '-') ?></td>
                                            <td>
                                                <a href="?controller=programKerja&method=edit&id=<?= sec_e($row['id_program']) ?>"
                                                    class="btn btn-success btn-sm">
                                                    Edit
                                                </a>
                                                <a href="?controller=programKerja&method=delete&id=<?= sec_e($row['id_program']) ?>"
                                                    class="btn btn-danger btn-sm delete-btn">
                                                    Hapus
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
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
                text: "Siswa yang dihapus tidak dapat dikembalikan!",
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

<?php if (!empty($tahunAktif)):
    $clone_modal_id = 'modalCloneProgramKerjaUser';
    $clone_modal_title = 'Clone Program Kerja Saya';
    $clone_modal_desc = 'Salin daftar program kerja milik Anda dari tahun pelajaran sebelumnya ke tahun pelajaran aktif. Program kerja dengan nama yang sama tidak akan digandakan.';
    $clone_modal_action = '?controller=programKerja&method=cloneProgramKerja';
    $clone_tahun_list = $tahunList ?? [];
    $clone_tahun_tujuan = (int) ($tahunAktif['id_tahun_pelajaran'] ?? 0);
    $clone_pilih_tujuan = false;
    $clone_hidden_fields = ['scope' => 'user'];
    $clone_extra_html = '';
    include '../app/views/partials/clone_modal.php';
endif; ?>

<?php include '../app/views/layouts/footer.php'; ?>