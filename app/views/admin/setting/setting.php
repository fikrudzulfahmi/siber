<?php include '../app/views/layouts/header.php'; ?>
<?php include '../app/views/layouts/sidebar.php'; ?>

<div class="container-fluid py-4">
    <div class="row">

        <div class="col-lg-12 col-md-12 mx-auto">
            <div class="card mt-4">
                <div class="card-header p-3 pt-2">
                    <div class="icon icon-lg icon-shape bg-gradient-success shadow-success text-center border-radius-xl mt-n4 position-absolute">
                        <i class="material-icons opacity-10">mark_email_read</i>
                    </div>

                    <div class="text-end pt-1">
                        <p class="text-sm mb-0 text-capitalize">Konfigurasi Sistem</p>
                        <h4 class="mb-0">Pengaturan WhatsApp Gateway</h4>
                    </div>
                </div>

                <hr class="dark horizontal my-0">

                <div class="card-body p-3">
                    <div class="table-responsive">
                        <table class="table align-items-center mb-0">
                            <thead>
                                <tr>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Fitur Notifikasi</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Key Database</th>
                                    <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Status</th>
                                    <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($all_settings as $set): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex px-2 py-1">
                                                <div class="d-flex flex-column justify-content-center">
                                                    <h6 class="mb-0 text-sm"><?= sec_e($set['keterangan']) ?></h6>
                                                    <p class="text-xs text-secondary mb-0">Otomatisasi pengiriman pesan via gateway WhatsApp sekolah</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <p class="text-xs font-weight-bold mb-0"><code><?= sec_e($set['key_setting']) ?></code></p>
                                        </td>
                                        <td class="align-middle text-center text-sm">
                                            <span class="badge badge-sm badge-indicator" data-key="<?= sec_e($set['key_setting']) ?>">
                                                <?= ($set['status'] === 'true') ? 'AKTIF' : 'NON-AKTIF' ?>
                                            </span>
                                        </td>
                                        <td class="align-middle text-center">
                                            <div class="form-check form-switch d-inline-block">
                                                <input class="form-check-input btn-toggle-wa"
                                                    type="checkbox"
                                                    data-key="<?= sec_e($set['key_setting']) ?>"
                                                    <?= ($set['status'] === 'true') ? 'checked' : '' ?>>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer p-3">
                    <div id="statusMessage" class="text-center text-xs font-weight-bold" style="display:none;"></div>
                </div>
            </div>
        </div>

        <!-- Card Nomor WA Pejabat (Rekap Terlambat & Perizinan) -->
        <div class="col-lg-12 col-md-12 mx-auto mt-5" id="card-wa-pejabat">
            <div class="card">
                <div class="card-header p-3 pt-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center">
                        <div class="icon icon-lg icon-shape bg-gradient-info shadow-info text-center border-radius-xl mt-n4 position-absolute">
                            <i class="material-icons opacity-10">contact_phone</i>
                        </div>
                        <div class="ms-5 ps-3 pt-1">
                            <p class="text-sm mb-0 text-capitalize">Penerima Notifikasi</p>
                            <h4 class="mb-0">Nomor WA Pejabat</h4>
                            <p class="text-xs text-secondary mb-0">Daftar nomor tujuan untuk rekap terlambat &amp; pengajuan perizinan pegawai/guru.</p>
                        </div>
                    </div>
                    <div class="pt-1">
                        <button type="button" class="btn btn-sm btn-success mb-0"
                            data-bs-toggle="modal" data-bs-target="#modalTambahPejabat"
                            <?= empty($pejabat_tabel_ada) ? 'disabled' : '' ?>>
                            <i class="material-icons text-sm align-middle me-1">add</i> Tambah Pejabat
                        </button>
                    </div>
                </div>

                <hr class="dark horizontal my-0">

                <div class="card-body p-3">
                    <?php if (empty($pejabat_tabel_ada)): ?>
                        <div class="alert alert-warning text-white text-sm mb-0" role="alert">
                            <strong>Tabel belum tersedia:</strong> Tabel <code>wa_penerima_pejabat</code> belum dibuat di database.
                            Sistem saat ini masih menggunakan nomor fallback dari <code>app/config.php</code>.
                            Silakan jalankan file SQL <code>wa_penerima_pejabat.sql</code> di server database untuk mengaktifkan pengaturan ini.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table align-items-center mb-0">
                                <thead>
                                    <tr>
                                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Nama &amp; Jabatan</th>
                                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Nomor WA</th>
                                        <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Rekap Terlambat</th>
                                        <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Notif Perizinan</th>
                                        <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Status</th>
                                        <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($pejabat_list)): ?>
                                        <?php foreach ($pejabat_list as $p): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex flex-column justify-content-center px-2 py-1">
                                                        <h6 class="mb-0 text-sm"><?= sec_e($p['nama']) ?></h6>
                                                        <p class="text-xs text-secondary mb-0"><?= sec_e($p['jabatan'] ?: '-') ?></p>
                                                    </div>
                                                </td>
                                                <td>
                                                    <p class="text-xs font-weight-bold mb-0"><code><?= sec_e($p['no_wa']) ?></code></p>
                                                </td>
                                                <td class="align-middle text-center text-sm">
                                                    <?php if ((int) $p['terima_terlambat'] === 1): ?>
                                                        <span class="badge badge-sm bg-gradient-success">Ya</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-sm bg-gradient-secondary">Tidak</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="align-middle text-center text-sm">
                                                    <?php if ((int) $p['terima_perizinan'] === 1): ?>
                                                        <span class="badge badge-sm bg-gradient-success">Ya</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-sm bg-gradient-secondary">Tidak</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="align-middle text-center text-sm">
                                                    <?php if ((int) $p['aktif'] === 1): ?>
                                                        <span class="badge badge-sm bg-gradient-success">Aktif</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-sm bg-gradient-danger">Nonaktif</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="align-middle text-center">
                                                    <div class="d-inline-flex align-items-center gap-1">
                                                        <button type="button"
                                                            class="btn btn-sm btn-outline-info mb-0 py-1 px-2 btn-edit-pejabat"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#modalEditPejabat"
                                                            data-id="<?= (int) $p['id'] ?>"
                                                            data-nama="<?= sec_e($p['nama']) ?>"
                                                            data-jabatan="<?= sec_e($p['jabatan'] ?? '') ?>"
                                                            data-nowa="<?= sec_e($p['no_wa']) ?>"
                                                            data-terlambat="<?= (int) $p['terima_terlambat'] ?>"
                                                            data-perizinan="<?= (int) $p['terima_perizinan'] ?>"
                                                            data-aktif="<?= (int) $p['aktif'] ?>">
                                                            Edit
                                                        </button>
                                                        <form action="?controller=setting&method=hapusPejabat" method="POST" class="d-inline"
                                                            data-confirm="Hapus nomor WA pejabat '<?= sec_e($p['nama']) ?>'?">
                                                            <?= sec_csrf_field() ?>
                                                            <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                                            <button type="submit" class="btn btn-sm btn-outline-danger mb-0 py-1 px-2">
                                                                Hapus
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center text-sm text-secondary py-3">
                                                Belum ada nomor WA pejabat yang terdaftar. Klik <strong>Tambah Pejabat</strong> untuk menambahkan.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- 2 Kolom Backup & Restore -->
        <div class="row mt-4">
            <!-- Card Backup -->
            <div class="col-md-6 mb-4">
                <div class="card h-100 text-center p-4">
                    <div class="d-flex justify-content-center mb-3">
                        <div class="icon icon-shape icon-lg bg-light text-center border-radius-xl">
                            <i class="material-icons text-success text-gradient opacity-10">cloud_upload</i>
                        </div>
                    </div>
                    <h5 class="text-dark font-weight-bolder">Backup Database</h5>
                    <p class="text-sm text-secondary mb-4">Buat cadangan data aplikasi Anda saat ini. Proses ini akan menghasilkan file .sql berisi database, menyimpannya secara lokal, dan mengunggahnya ke Google Drive.</p>
                    <div>
                        <a href="?controller=backup&method=createBackup" class="btn btn-success" data-confirm="Apakah Anda yakin ingin memulai proses backup sekarang? Proses ini akan memakan waktu beberapa saat.">
                            Buat Backup Sekarang
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Card Restore -->
            <div class="col-md-6 mb-4">
                <div class="card h-100 text-center p-4">
                    <div class="d-flex justify-content-center mb-3">
                        <div class="icon icon-shape icon-lg bg-light text-center border-radius-xl">
                            <i class="material-icons text-danger text-gradient opacity-10">autorenew</i>
                        </div>
                    </div>
                    <h5 class="text-dark font-weight-bolder">Restore Database</h5>
                    <p class="text-sm text-secondary mb-4">Pulihkan database dari file `.sql` mentah hasil backup sebelumnya.</p>
                    
                    <form action="?controller=backup&method=restore" method="POST" enctype="multipart/form-data" data-confirm="PERINGATAN Keras! Semua data Anda saat ini akan dihapus permanen dan diganti dengan data dari file backup. Lanjutkan?">
                        <div class="d-flex justify-content-center align-items-center mb-3">
                            <input type="file" name="backup_file" class="form-control form-control-sm border px-2" accept=".sql" style="max-width: 250px;" required>
                        </div>
                        <button type="submit" class="btn btn-danger w-100" style="max-width: 250px;">
                            Restore Database
                        </button>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Card Konfigurasi Folder Google Drive -->
        <div class="row mt-4">
            <div class="col-lg-12 col-md-12 mx-auto mb-4">
                <div class="card">
                    <div class="card-header pb-0 p-3">
                        <h6 class="mb-0">Konfigurasi Folder Google Drive</h6>
                        <p class="text-sm text-secondary mb-0">Atur ID Folder Google Drive yang akan digunakan untuk menampung file backup Anda secara otomatis.</p>
                        <p class="text-sm text-secondary mb-0">Contoh : https://drive.google.com/drive/u/0/folders/<strong>1Addxxxxxxxxxxxxxxxxxxxxxxxxxxxx</strong></p>
                        <p class="text-sm text-secondary mb-0">Ambil kombinasi huruf dan angka di belakang /folders/.</p>
                    </div>
                    <div class="card-body p-3">
                        <?php
                            $realFolderId = '';
                            $configPath = __DIR__ . '/../../../config.php';
                            if (file_exists($configPath)) {
                                $cfg = file_get_contents($configPath);
                                if (preg_match("/define\('GOOGLE_DRIVE_FOLDER_ID',\s*'(.*?)'\);/", $cfg, $matches)) {
                                    $realFolderId = $matches[1];
                                }
                            }
                        ?>
                        <form action="?controller=setting&method=updateFolderIdConfig" method="POST">
                            <div class="row">
                                <div class="col-md-9">
                                    <div class="input-group input-group-outline mb-1 is-filled">
                                        <label class="form-label">Google Drive Folder ID</label>
                                        <input type="text" name="folder_id" class="form-control" value="<?= htmlspecialchars($realFolderId) ?>" placeholder="Contoh: 1A2b3C4d5E6f7G8h9I0j" required>
                                    </div>
                                    <small class="text-success text-xs fw-bold">ID Tersimpan saat ini: <?= htmlspecialchars($realFolderId ?: 'Belum ada') ?></small>
                                </div>
                                <div class="col-md-3">
                                    <button type="submit" class="btn btn-success w-100">Simpan ID Folder</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Card Riwayat Backup -->
        <div class="row">
            <div class="col-lg-12 col-md-12 mx-auto mb-4">
            <div class="card">
                <div class="card-header pb-0 p-3">
                    <h6 class="mb-0">Riwayat Backup</h6>
                </div>
                <div class="card-body p-3">
                    <div class="table-responsive">
                        <table class="table align-items-center mb-0">
                            <thead>
                                <tr>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Nama File</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Ukuran</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">Tanggal</th>
                                    <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($riwayat_backup)): ?>
                                    <?php foreach ($riwayat_backup as $rb): ?>
                                        <tr>
                                            <td>
                                                <p class="text-sm font-weight-bold mb-0 px-3"><?= htmlspecialchars($rb['nama_file']) ?></p>
                                            </td>
                                            <td>
                                                <p class="text-sm text-secondary mb-0"><?= htmlspecialchars($rb['ukuran']) ?></p>
                                            </td>
                                            <td>
                                                <p class="text-sm text-secondary mb-0"><?= htmlspecialchars($rb['tanggal']) ?></p>
                                            </td>
                                            <td class="align-middle text-center">
                                                <a href="?controller=backup&method=downloadBackup&file=<?= urlencode($rb['nama_file']) ?>" class="text-info font-weight-bold text-xs mx-2">
                                                    Unduh
                                                </a>
                                                <a href="?controller=backup&method=deleteBackup&file=<?= urlencode($rb['nama_file']) ?>" class="text-danger font-weight-bold text-xs mx-2" data-confirm="Yakin ingin menghapus file backup ini secara permanen?">
                                                    Hapus
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-sm text-secondary py-3">Belum ada riwayat backup lokal.</td>
                                    </tr>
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
    document.addEventListener("DOMContentLoaded", function() {
        const toggles = document.querySelectorAll('.btn-toggle-wa');
        const message = document.getElementById('statusMessage');

        // Fungsi untuk memperbarui tampilan Badge secara real-time
        const updateUI = (key, isChecked) => {
            const badge = document.querySelector(`.badge-indicator[data-key="${key}"]`);
            if (badge) {
                if (isChecked) {
                    badge.innerText = 'AKTIF';
                    badge.className = 'badge badge-sm badge-indicator bg-gradient-success';
                } else {
                    badge.innerText = 'NON-AKTIF';
                    badge.className = 'badge badge-sm badge-indicator bg-gradient-danger';
                }
            }
        };

        // Inisialisasi warna saat halaman dimuat
        toggles.forEach(t => updateUI(t.dataset.key, t.checked));

        toggles.forEach(toggle => {
            toggle.addEventListener('change', function() {
                const isChecked = this.checked;
                const key = this.dataset.key;

                // Fetch ke SettingController method updateAJAX
                fetch('?controller=setting&method=updateAJAX', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            key: key,
                            status: isChecked
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            updateUI(key, isChecked);
                            message.innerText = "Berhasil: " + key + " diubah menjadi " + data.db_value;
                            message.style.display = 'block';
                            message.className = 'text-center text-xs font-weight-bold text-success';
                            setTimeout(() => {
                                message.style.display = 'none';
                            }, 3000);
                        } else {
                            SiberToast.error("Gagal memperbarui database.");
                            this.checked = !isChecked;
                        }
                    })
                    .catch(err => {
                        console.error(err);
                        this.checked = !isChecked;
                    });
            });
        });
    });
</script>

<!-- Modal Tambah Pejabat -->
<div class="modal fade" id="modalTambahPejabat" tabindex="-1" aria-labelledby="modalTambahPejabatLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="?controller=setting&method=simpanPejabat" method="POST">
                <?= sec_csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTambahPejabatLabel">Tambah Nomor WA Pejabat</h5>
                    <button type="button" class="btn-close text-dark" data-bs-dismiss="modal" aria-label="Tutup">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="tambahPejabatNama" class="form-label fw-bold text-sm">Nama Pejabat</label>
                        <input type="text" class="form-control border px-2" id="tambahPejabatNama" name="nama" maxlength="100" placeholder="Contoh: Kepala Sekolah" required>
                    </div>
                    <div class="mb-3">
                        <label for="tambahPejabatJabatan" class="form-label fw-bold text-sm">Jabatan <span class="text-secondary fw-normal">(opsional)</span></label>
                        <input type="text" class="form-control border px-2" id="tambahPejabatJabatan" name="jabatan" maxlength="100" placeholder="Contoh: Waka Kurikulum">
                    </div>
                    <div class="mb-3">
                        <label for="tambahPejabatNoWa" class="form-label fw-bold text-sm">Nomor WhatsApp</label>
                        <input type="text" class="form-control border px-2" id="tambahPejabatNoWa" name="no_wa" maxlength="25" placeholder="Contoh: 081234567890 atau 6281234567890" required>
                        <small class="text-secondary text-xs">Otomatis dinormalisasi ke format <code>628xxx</code>.</small>
                    </div>
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" id="tambahTerimaTerlambat" name="terima_terlambat" value="1" checked>
                        <label class="form-check-label text-sm" for="tambahTerimaTerlambat">Terima notifikasi <strong>Rekap Terlambat</strong></label>
                    </div>
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" id="tambahTerimaPerizinan" name="terima_perizinan" value="1" checked>
                        <label class="form-check-label text-sm" for="tambahTerimaPerizinan">Terima notifikasi <strong>Pengajuan Perizinan</strong></label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary mb-0" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success mb-0">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Pejabat -->
<div class="modal fade" id="modalEditPejabat" tabindex="-1" aria-labelledby="modalEditPejabatLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="?controller=setting&method=ubahPejabat" method="POST">
                <?= sec_csrf_field() ?>
                <input type="hidden" name="id" id="editPejabatId" value="">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalEditPejabatLabel">Edit Nomor WA Pejabat</h5>
                    <button type="button" class="btn-close text-dark" data-bs-dismiss="modal" aria-label="Tutup">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="editPejabatNama" class="form-label fw-bold text-sm">Nama Pejabat</label>
                        <input type="text" class="form-control border px-2" id="editPejabatNama" name="nama" maxlength="100" required>
                    </div>
                    <div class="mb-3">
                        <label for="editPejabatJabatan" class="form-label fw-bold text-sm">Jabatan <span class="text-secondary fw-normal">(opsional)</span></label>
                        <input type="text" class="form-control border px-2" id="editPejabatJabatan" name="jabatan" maxlength="100">
                    </div>
                    <div class="mb-3">
                        <label for="editPejabatNoWa" class="form-label fw-bold text-sm">Nomor WhatsApp</label>
                        <input type="text" class="form-control border px-2" id="editPejabatNoWa" name="no_wa" maxlength="25" placeholder="08xxx atau 628xxx" required>
                        <small class="text-secondary text-xs">Otomatis dinormalisasi ke format <code>628xxx</code>.</small>
                    </div>
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" id="editTerimaTerlambat" name="terima_terlambat" value="1">
                        <label class="form-check-label text-sm" for="editTerimaTerlambat">Terima notifikasi <strong>Rekap Terlambat</strong></label>
                    </div>
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" id="editTerimaPerizinan" name="terima_perizinan" value="1">
                        <label class="form-check-label text-sm" for="editTerimaPerizinan">Terima notifikasi <strong>Pengajuan Perizinan</strong></label>
                    </div>
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" id="editPejabatAktif" name="aktif" value="1">
                        <label class="form-check-label text-sm" for="editPejabatAktif">Status <strong>Aktif</strong></label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary mb-0" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success mb-0">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        document.querySelectorAll('.btn-edit-pejabat').forEach(btn => {
            btn.addEventListener('click', function() {
                document.getElementById('editPejabatId').value = this.dataset.id || '';
                document.getElementById('editPejabatNama').value = this.dataset.nama || '';
                document.getElementById('editPejabatJabatan').value = this.dataset.jabatan || '';
                document.getElementById('editPejabatNoWa').value = this.dataset.nowa || '';
                document.getElementById('editTerimaTerlambat').checked = this.dataset.terlambat === '1';
                document.getElementById('editTerimaPerizinan').checked = this.dataset.perizinan === '1';
                document.getElementById('editPejabatAktif').checked = this.dataset.aktif === '1';
            });
        });
    });
</script>

<?php include '../app/views/layouts/footer.php'; ?>