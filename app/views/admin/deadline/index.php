<?php include '../app/views/layouts/header.php'; ?>
<?php include '../app/views/layouts/sidebar.php'; ?>

<!-- Tambahkan script sweetalert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <div class="card my-4">
                <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
                    <div class="bg-gradient-success shadow-success border-radius-lg pt-4 pb-3 d-flex flex-wrap justify-content-between align-items-center gap-2 pe-3">
                        <h6 class="text-white text-capitalize ps-3 mb-0">Pengaturan Deadline</h6>
                        <button type="button" class="btn btn-sm btn-outline-white mb-0" data-bs-toggle="modal" data-bs-target="#modalCloneDeadlinePerangkat">
                            <i class="material-icons-round text-xs me-1 align-middle">content_copy</i> Clone dari Tahun Lain
                        </button>
                    </div>
                </div>
                <div class="card-body px-4 pb-2">
                    <label for="tahunSelect">Pilih Tahun Pelajaran</label>
                    <select id="tahunSelect" class="form-select mb-3">
                        <option value="">-- Pilih --</option>
                        <?php foreach ($tahun_all as $tp) : ?>
                            <option value="<?= $tp['id_tahun_pelajaran'] ?>"><?= htmlspecialchars($tp['tahun_pelajaran']) ?> - <?= htmlspecialchars($tp['semester']) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped align-items-center mb-0" id="deadlineTable">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Jenis Perangkat</th>
                                    <th>Deadline</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr><td colspan="3" class="text-center">Silakan pilih tahun pelajaran</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('tahunSelect').addEventListener('change', function() {
    let idTahun = this.value;
    if (!idTahun) return;

    fetch(`?controller=deadlinePerangkat&method=getByTahun&id_tahun_pelajaran=${idTahun}`)
        .then(res => res.json())
        .then(res => {
            let tbody = document.querySelector("#deadlineTable tbody");
            tbody.innerHTML = "";
            if (res.success && res.data.length > 0) {
                res.data.forEach((item, i) => {
                    tbody.innerHTML += `
                        <tr>
                            <td>${i+1}</td>
                            <td>${item.jenis_perangkat}</td>
                            <td>
            <input type="date" class="form-select w-auto" style="min-width: 150px;" 
    value="${item.tanggal_deadline || ''}" 
    onchange="saveDeadline(${item.id_deadline !== null ? item.id_deadline : 'null'}, '${item.jenis_perangkat}', this.value)" />

        </td>
                        </tr>
                    `;
                });
            } else {
                tbody.innerHTML = `<tr><td colspan="3" class="text-center">Tidak ada data</td></tr>`;
            }
        });
});

function saveDeadline(id, jenis, tanggal) {
    let idTahun = document.getElementById('tahunSelect').value;

    let isUpdate = (id !== null && id !== "null" && id !== undefined);
    let url = isUpdate ? 
        `?controller=deadlinePerangkat&method=update` : 
        `?controller=deadlinePerangkat&method=storeSingle`;

    let bodyData = isUpdate ? 
        `id_deadline=${id}&tanggal_deadline=${tanggal}` : 
        `id_tahun_pelajaran=${idTahun}&jenis_perangkat=${encodeURIComponent(jenis)}&tanggal_deadline=${tanggal}`;

    fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: bodyData
    })
    .then(res => res.json())
    .then(res => {
        if (!res.success) {
            Swal.fire({
                icon: 'error',
                title: 'Gagal',
                text: res.message || 'Gagal menyimpan deadline',
                timer: 2000,
                showConfirmButton: false
            });
        } else {
            Swal.fire({
                icon: 'success',
                title: isUpdate ? 'Berhasil Diperbarui' : 'Berhasil Ditambahkan',
                text: 'Deadline berhasil disimpan',
                timer: 1500,
                showConfirmButton: false
            });
            if (!isUpdate) {
                document.getElementById('tahunSelect').dispatchEvent(new Event('change'));
            }
        }
    })
    .catch(err => {
        console.error(err);
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Terjadi kesalahan koneksi',
            timer: 2000,
            showConfirmButton: false
        });
    });
}
</script>

<?php
$clone_modal_id = 'modalCloneDeadlinePerangkat';
$clone_modal_title = 'Clone Deadline Perangkat Mengajar';
$clone_modal_desc = 'Salin seluruh jenis & tanggal deadline perangkat mengajar dari tahun pelajaran asal ke tahun tujuan. Sesuaikan tanggalnya setelah cloning bila diperlukan.';
$clone_modal_action = '?controller=deadlinePerangkat&method=cloneDeadline';
$clone_tahun_list = $tahun_all ?? [];
$clone_tahun_tujuan = (int) ($_GET['id_tahun'] ?? 0);
$clone_pilih_tujuan = true;
$clone_hidden_fields = [];
$clone_extra_html = '';
include '../app/views/partials/clone_modal.php';
?>

<?php include '../app/views/layouts/footer.php'; ?>
