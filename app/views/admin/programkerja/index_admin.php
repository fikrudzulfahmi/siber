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
                            <button type="button" class="btn btn-sm btn-outline-white mb-0" data-bs-toggle="modal" data-bs-target="#modalCloneProgramKerjaAdmin">
                                <i class="material-icons-round text-xs me-1 align-middle">content_copy</i> Clone dari Tahun Lain
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card-body">

                    <!-- FILTER USER -->
                    <form method="get" class="row mb-3">
                        <input type="hidden" name="controller" value="programKerja">
                        <input type="hidden" name="method" value="indexAdmin">

                        <div class="col-md-4">
                            <select name="user" class="form-control border focus-ring focus-ring-success rounded-3">
                                <option value="">-- Semua User --</option>
                                <?php foreach ($users as $u): ?>
                                    <option value="<?= $u['id_employe']; ?>"
                                        <?= ($_GET['user'] ?? '') == $u['id_employe'] ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($u['nama']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-2">
                            <button class="btn btn-success">Filter</button>
                        </div>
                    </form>

                    <!-- TABEL -->
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama User</th>
                                    <th>Program Kerja</th>
                                    <th>SOP Program Kerja</th>
                                    <th>Dibuat</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($programKerja)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center">Data tidak tersedia</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($programKerja as $i => $pk): ?>
                                        <tr>
                                            <td><?= $i + 1 ?></td>
                                            <td><?= htmlspecialchars($pk['nama']) ?></td>
                                            <td><?= htmlspecialchars($pk['nama_program']) ?></td>
                                            <td><?= nl2br(htmlspecialchars($pk['deskripsi_default'])) ?></td>
                                            <td><?= date('d-m-Y', strtotime($pk['created_at'])) ?></td>
                                        </tr>
                                    <?php endforeach ?>
                                <?php endif ?>
                            </tbody>
                        </table>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>


<?php if (!empty($tahunAktif)):
    $clone_modal_id = 'modalCloneProgramKerjaAdmin';
    $clone_modal_title = 'Clone Semua Program Kerja';
    $clone_modal_desc = 'Salin seluruh program kerja dari semua pejabat struktural pada tahun pelajaran asal ke tahun pelajaran aktif. Program kerja dengan nama yang sama untuk user yang sama tidak akan digandakan.';
    $clone_modal_action = '?controller=programKerja&method=cloneProgramKerja';
    $clone_tahun_list = $tahunList ?? [];
    $clone_tahun_tujuan = (int) ($tahunAktif['id_tahun_pelajaran'] ?? 0);
    $clone_pilih_tujuan = false;
    $clone_hidden_fields = ['scope' => 'admin'];
    $clone_extra_html = '';
    include '../app/views/partials/clone_modal.php';
endif; ?>

<?php include '../app/views/layouts/footer.php'; ?>