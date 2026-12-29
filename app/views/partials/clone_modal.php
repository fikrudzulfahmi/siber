<?php
/**
 * Partial modal reusable untuk cloning data dari tahun pelajaran sebelumnya.
 *
 * Variabel opsional yang dibaca:
 *   $clone_modal_id       string  ID DOM modal (default 'modalCloneTahun')
 *   $clone_modal_title    string  Judul modal
 *   $clone_modal_desc     string  Penjelasan singkat
 *   $clone_modal_action   string  Action URL form POST
 *   $clone_tahun_list     array   Daftar tahun_pelajaran (id_tahun_pelajaran, tahun_pelajaran, semester, status)
 *   $clone_tahun_tujuan   int     ID tahun tujuan default (0 jika dipilih user di modal)
 *   $clone_pilih_tujuan   bool    Tampilkan dropdown tahun tujuan di dalam modal
 *   $clone_hidden_fields  array   Input hidden tambahan [name => value]
 *   $clone_extra_html     string  Field tambahan opsional (misal checkbox)
 */
$clone_modal_id      = $clone_modal_id ?? 'modalCloneTahun';
$clone_modal_title   = $clone_modal_title ?? 'Clone dari Tahun Pelajaran Lain';
$clone_modal_desc    = $clone_modal_desc ?? 'Data yang sudah ada di tahun pelajaran tujuan tidak akan digandakan.';
$clone_modal_action  = $clone_modal_action ?? '';
$clone_tahun_list    = $clone_tahun_list ?? [];
$clone_tahun_tujuan  = (int) ($clone_tahun_tujuan ?? 0);
$clone_pilih_tujuan  = !empty($clone_pilih_tujuan);
$clone_hidden_fields = $clone_hidden_fields ?? [];
$clone_extra_html    = $clone_extra_html ?? '';
?>
<div class="modal fade" id="<?= sec_e($clone_modal_id) ?>" tabindex="-1" aria-labelledby="<?= sec_e($clone_modal_id) ?>Label" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="<?= sec_e($clone_modal_action) ?>" method="POST">
                <?= sec_csrf_field() ?>
                <?php foreach ($clone_hidden_fields as $name => $val): ?>
                    <input type="hidden" name="<?= sec_e((string) $name) ?>" value="<?= sec_e((string) $val) ?>">
                <?php endforeach; ?>
                <?php if (!$clone_pilih_tujuan && $clone_tahun_tujuan > 0): ?>
                    <input type="hidden" name="id_tahun_tujuan" value="<?= $clone_tahun_tujuan ?>">
                <?php endif; ?>

                <div class="modal-header">
                    <h6 class="modal-title fw-bold mb-0" id="<?= sec_e($clone_modal_id) ?>Label">
                        <i class="material-icons-round text-info align-middle me-1" style="font-size: 20px;">content_copy</i>
                        <?= sec_e($clone_modal_title) ?>
                    </h6>
                    <button type="button" class="btn-close text-dark" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">
                    <p class="text-xs text-secondary mb-3"><?= sec_e($clone_modal_desc) ?></p>

                    <div class="mb-3">
                        <label class="form-label text-xs fw-bold text-dark mb-1" for="<?= sec_e($clone_modal_id) ?>Asal">Tahun Pelajaran Sumber (Asal)</label>
                        <select name="id_tahun_asal" id="<?= sec_e($clone_modal_id) ?>Asal" class="form-select form-select-sm border ps-2" required>
                            <option value="">-- Pilih Tahun Asal --</option>
                            <?php foreach ($clone_tahun_list as $tp): ?>
                                <?php
                                    $idTp = (int) $tp['id_tahun_pelajaran'];
                                    if (!$clone_pilih_tujuan && $clone_tahun_tujuan > 0 && $idTp === $clone_tahun_tujuan) {
                                        continue;
                                    }
                                ?>
                                <option value="<?= $idTp ?>">
                                    <?= sec_e($tp['tahun_pelajaran']) ?> - <?= sec_e($tp['semester']) ?><?= (strtolower((string) ($tp['status'] ?? '')) === 'aktif') ? ' (Aktif)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <?php if ($clone_pilih_tujuan): ?>
                        <div class="mb-3">
                            <label class="form-label text-xs fw-bold text-dark mb-1" for="<?= sec_e($clone_modal_id) ?>Tujuan">Tahun Pelajaran Tujuan</label>
                            <select name="id_tahun_tujuan" id="<?= sec_e($clone_modal_id) ?>Tujuan" class="form-select form-select-sm border ps-2" required>
                                <option value="">-- Pilih Tahun Tujuan --</option>
                                <?php foreach ($clone_tahun_list as $tp): ?>
                                    <?php $idTp = (int) $tp['id_tahun_pelajaran']; ?>
                                    <option value="<?= $idTp ?>" <?= ($clone_tahun_tujuan > 0 && $idTp === $clone_tahun_tujuan) ? 'selected' : '' ?>>
                                        <?= sec_e($tp['tahun_pelajaran']) ?> - <?= sec_e($tp['semester']) ?><?= (strtolower((string) ($tp['status'] ?? '')) === 'aktif') ? ' (Aktif)' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>

                    <?php if ($clone_extra_html !== ''): ?>
                        <?= $clone_extra_html ?>
                    <?php endif; ?>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm mb-0" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-info btn-sm mb-0">
                        <i class="material-icons-round text-xs me-1 align-middle">content_copy</i> Clone Sekarang
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
