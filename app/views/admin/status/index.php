<?php
require_once __DIR__ . '/../../layouts/header.php';
require_once __DIR__ . '/../../layouts/sidebar.php';

/** @var array $data */
$f   = $data['finger'] ?? ['ok' => false, 'error' => 'data tidak tersedia'];
$w   = $data['wa'] ?? ['ok' => false, 'error' => 'data tidak tersedia'];
$sesi = $w['sesi'] ?? null;

$badge = static function ($ok, $teksOk = 'ONLINE', $teksGagal = 'OFFLINE') {
    return $ok
        ? '<span class="badge bg-success">● ' . sec_e($teksOk) . '</span>'
        : '<span class="badge bg-danger">● ' . sec_e($teksGagal) . '</span>';
};
$statusVerifikasi = [
    'sent'      => ['bg-secondary', 'terkirim'],
    'delivered' => ['bg-info', 'sampai'],
    'read'      => ['bg-success', 'dibaca'],
    'played'    => ['bg-success', 'diputar'],
    'failed'    => ['bg-danger', 'gagal'],
    'queued'    => ['bg-warning', 'antre'],
    'sending'   => ['bg-warning', 'mengirim'],
];
?>
<div class="container-fluid py-4">
    <div class="row mb-3">
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="mb-0">Status Layanan</h5>
                <p class="text-sm text-secondary mb-0">
                    Presensi &amp; WhatsApp Gateway — diperbarui server pada <?= sec_e($data['diambil'] ?? '-') ?>
                    (otomatis 30 detik, QR tiap 4 detik)
                </p>
            </div>
            <a href="?controller=status&method=index" class="btn btn-sm btn-outline-primary mb-0">Muat ulang</a>
        </div>
    </div>

    <div class="row">
        <!-- ============================ PRESENSI ============================ -->
        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-header pb-0">
                    <div class="d-flex justify-content-between align-items-center">
                        <h6 class="mb-0"><i class="material-icons text-sm me-1">fingerprint</i> Sinkronisasi Presensi</h6>
                        <?= $badge(!empty($f['ok'])) ?>
                    </div>
                </div>
                <div class="card-body pt-3">
                    <?php if (empty($f['ok'])): ?>
                        <div class="alert alert-danger text-sm mb-0">
                            <?= sec_e($f['error'] ?? 'Tidak dapat membaca status presensi.') ?>
                        </div>
                    <?php else: ?>
                        <?php
                        $node     = $f['node'] ?? [];
                        $presensi = $f['presensi'] ?? [];
                        $hidup    = !empty($node['hidup']);
                        $umur     = $node['umur_detik'] ?? null;
                        ?>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-sm text-secondary">Service Node (server lokal)</span>
                            <?= $badge($hidup, 'HIDUP', 'MATI') ?>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-sm text-secondary">Tarikan terakhir</span>
                            <span class="text-sm font-weight-bold">
                                <?= $umur === null ? '-' : sec_e($umur) . ' detik lalu' ?>
                            </span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-sm text-secondary">Presensi hari ini</span>
                            <span class="text-sm font-weight-bold"><?= (int) ($presensi['hari_ini'] ?? 0) ?> baris</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-sm text-secondary">Presensi terakhir masuk</span>
                            <span class="text-sm font-weight-bold"><?= sec_e($presensi['terakhir'] ?? '-') ?></span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-sm text-secondary">Belum terkirim ke hosting</span>
                            <?php $pending = (int) ($presensi['belum_terkirim'] ?? 0); ?>
                            <span class="badge <?= $pending > 0 ? 'bg-warning' : 'bg-success' ?>">
                                <?= $pending ?> baris
                            </span>
                        </div>

                        <hr class="horizontal dark my-2">
                        <p class="text-xs text-uppercase text-secondary mb-2">Mesin Fingerprint</p>
                        <?php foreach ((array) ($f['mesin'] ?? []) as $m): ?>
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="text-sm">
                                    <?= sec_e($m['nama'] ?? 'Mesin') ?>
                                    <span class="text-xs text-secondary"><?= sec_e(($m['ip'] ?? '') . ':' . ($m['port'] ?? '')) ?></span>
                                </span>
                                <?= $badge(!empty($m['online'])) ?>
                            </div>
                        <?php endforeach; ?>
                        <p class="text-xs text-secondary mb-0 mt-2">Host: <?= sec_e($f['host'] ?? '-') ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ============================ WHATSAPP ============================ -->
        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-header pb-0">
                    <div class="d-flex justify-content-between align-items-center">
                        <h6 class="mb-0"><i class="material-icons text-sm me-1">chat</i> WhatsApp Gateway</h6>
                        <?php
                        $statusSesi = (string) ($sesi['live_status'] ?? ($sesi['status'] ?? ''));
                        $statusLowerInit = strtolower($statusSesi);
                        $isConnected = $statusLowerInit === 'connected';
                        $isQr = $statusLowerInit === 'qr' && !empty($w['qr']);
                        $qrUpdatedAt = $w['qr_updated_at'] ?? null;
                        $badgeClass = $isConnected
                            ? 'bg-success'
                            : ($statusLowerInit === 'connecting'
                                ? 'bg-warning'
                                : ($statusLowerInit === 'qr' ? 'bg-info' : 'bg-danger'));
                        $badgeLabel = $isConnected ? 'TERHUBUNG' : strtoupper($statusSesi !== '' ? $statusSesi : 'TIDAK DIKETAHUI');
                        ?>
                        <span id="wa-status-badge" class="badge <?= $badgeClass ?>">● <?= sec_e($badgeLabel) ?></span>
                    </div>
                </div>
                <div class="card-body pt-3">
                    <?php if (empty($w['ok'])): ?>
                        <div class="alert alert-danger text-sm mb-0">
                            <?= sec_e($w['error'] ?? 'Tidak dapat menghubungi WA Gateway.') ?>
                        </div>
                    <?php else: ?>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-sm text-secondary">Sesi</span>
                            <span class="text-sm font-weight-bold"><?= sec_e($sesi['label'] ?? ($sesi['name'] ?? '-')) ?></span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-sm text-secondary">Nomor</span>
                            <span id="wa-phone" class="text-sm font-weight-bold"><?= sec_e($sesi['phone'] ?? '-') ?></span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-sm text-secondary">Terakhir terlihat</span>
                            <span id="wa-last-seen" class="text-sm"><?= sec_e($sesi['last_seen_at'] ?? '-') ?></span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-sm text-secondary">Kuota hari ini</span>
                            <span class="text-sm">
                                <?= (int) ($sesi['sent_today'] ?? 0) ?> / <?= (int) ($sesi['daily_quota'] ?? 0) ?>
                            </span>
                        </div>
                        <?php $lastErrorInit = trim((string) ($sesi['last_error'] ?? '')); ?>
                        <div id="wa-last-error" class="alert alert-warning text-xs mb-2 py-2<?= $lastErrorInit !== '' ? '' : ' d-none' ?>" role="alert">
                            <?= sec_e($lastErrorInit) ?>
                        </div>

                        <div class="d-flex flex-wrap gap-2 mt-3 mb-2">
                            <button type="button" id="btn-wa-stop" class="btn btn-sm btn-outline-danger mb-0">Putuskan koneksi</button>
                            <button type="button" id="btn-wa-reconnect" class="btn btn-sm btn-outline-primary mb-0">Hubungkan ulang</button>
                            <button type="button" id="btn-wa-reset-qr" class="btn btn-sm btn-outline-warning mb-0">Reset QR</button>
                        </div>
                        <div id="wa-action-feedback" class="alert text-xs py-2 mt-2 mb-0 d-none" role="status" aria-live="polite"></div>

                        <div id="wa-qr-container" class="<?= $isQr ? '' : 'd-none' ?>">
                            <hr class="horizontal dark my-2">
                            <p class="text-xs text-uppercase text-secondary mb-2">Pindai QR untuk menyambungkan</p>
                            <div class="text-center">
                                <img id="wa-qr-img" src="<?= $isQr ? sec_e($w['qr']) : '' ?>" alt="QR WhatsApp"
                                     width="260" height="260"
                                     style="width:100%;max-width:260px;aspect-ratio:1/1;object-fit:contain;background:#fff;padding:8px;border-radius:10px;">
                            </div>
                            <p id="wa-qr-updated" class="text-xs text-secondary text-center mt-1 mb-0">
                                <?= $qrUpdatedAt ? 'Diperbarui: ' . sec_e($qrUpdatedAt) : '' ?>
                            </p>
                            <p class="text-xs text-secondary text-center mt-2 mb-0">
                                Buka WhatsApp di HP → Perangkat tertaut → Tautkan perangkat.
                            </p>
                        </div>
                        <div id="wa-qr-status-msg" class="alert alert-info text-xs text-center mt-2 mb-0 d-none"></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- ====================== PESAN TERAKHIR ====================== -->
    <?php if (!empty($w['pesan'])): ?>
    <div class="card mb-4">
        <div class="card-header pb-0"><h6 class="mb-0">15 Pesan Terakhir</h6></div>
        <div class="card-body px-0 pt-3 pb-2">
            <div class="table-responsive">
                <table class="table align-items-center mb-0">
                    <thead>
                        <tr>
                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-3">Waktu</th>
                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Tujuan</th>
                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Isi</th>
                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ((array) $w['pesan'] as $m): ?>
                            <?php $st = $statusVerifikasi[$m['status'] ?? ''] ?? ['bg-secondary', $m['status'] ?? '-']; ?>
                            <tr>
                                <td class="ps-3"><span class="text-xs"><?= sec_e($m['created_at'] ?? '-') ?></span></td>
                                <td><span class="text-xs font-weight-bold"><?= sec_e($m['to_number'] ?? '-') ?></span></td>
                                <td>
                                    <span class="text-xs text-secondary">
                                        <?= sec_e(mb_substr((string) ($m['body'] ?? ''), 0, 60)) ?>
                                    </span>
                                </td>
                                <td><span class="badge <?= sec_e($st[0]) ?>"><?= sec_e($st[1]) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- ====================== LOG GATEWAY ====================== -->
    <?php if (!empty($w['log'])): ?>
    <div class="card mb-4">
        <div class="card-header pb-0"><h6 class="mb-0">15 Log Gateway</h6></div>
        <div class="card-body px-0 pt-3 pb-2">
            <div class="table-responsive">
                <table class="table align-items-center mb-0">
                    <thead>
                        <tr>
                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-3">Waktu</th>
                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Level</th>
                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Kejadian</th>
                            <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Pesan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ((array) $w['log'] as $l): ?>
                            <?php $lv = strtolower((string) ($l['level'] ?? 'info')); ?>
                            <tr>
                                <td class="ps-3"><span class="text-xs"><?= sec_e($l['created_at'] ?? '-') ?></span></td>
                                <td>
                                    <span class="badge <?= $lv === 'error' ? 'bg-danger' : ($lv === 'warning' ? 'bg-warning' : 'bg-secondary') ?>">
                                        <?= sec_e($lv) ?>
                                    </span>
                                </td>
                                <td><span class="text-xs font-weight-bold"><?= sec_e($l['event'] ?? '-') ?></span></td>
                                <td><span class="text-xs text-secondary"><?= sec_e(mb_substr((string) ($l['message'] ?? ''), 0, 90)) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
  (function () {
    const QR_POLL_MS = 4000;
    const ACTION_POLL_MS = 2000;
    const ACTION_POLL_MAX = 45;
    const PAGE_RELOAD_MS = 30000;
    const CSRF_TOKEN = <?= sec_js(sec_csrf_token()) ?>;
    const CLEAR_STATUSES = new Set(['connected', 'disconnected', 'connecting', 'timedout', 'logged_out']);
    const ACTION_STOP_STATUSES = new Set(['connected', 'qr', 'logged_out']);
    const STATUS_MESSAGES = {
      connected: 'WhatsApp terhubung.',
      connecting: 'Menghubungkan ke WhatsApp...',
      disconnected: 'WhatsApp terputus.',
      timedout: 'Sesi QR kedaluwarsa (timedOut). Menunggu QR baru...',
      logged_out: 'Sesi WhatsApp keluar (logged_out).'
    };

    const badgeEl = document.getElementById('wa-status-badge');
    const phoneEl = document.getElementById('wa-phone');
    const lastSeenEl = document.getElementById('wa-last-seen');
    const lastErrorEl = document.getElementById('wa-last-error');
    const qrContainer = document.getElementById('wa-qr-container');
    const qrImg = document.getElementById('wa-qr-img');
    const qrUpdatedEl = document.getElementById('wa-qr-updated');
    const statusMsgEl = document.getElementById('wa-qr-status-msg');
    const actionFeedbackEl = document.getElementById('wa-action-feedback');
    const btnStop = document.getElementById('btn-wa-stop');
    const btnReconnect = document.getElementById('btn-wa-reconnect');
    const btnResetQr = document.getElementById('btn-wa-reset-qr');

    let lastStatus = <?= sec_js((string) ($statusSesi ?? '')) ?>;
    let lastQrValue = <?= sec_js($isQr ? (string) $w['qr'] : null) ?>;
    let lastQrUpdatedAt = <?= sec_js($isQr && !empty($qrUpdatedAt) ? (string) $qrUpdatedAt : null) ?>;
    let inFlight = false;
    let actionInFlight = false;
    let actionPollTimer = null;
    let actionPollInFlight = false;
    let actionPollCount = 0;
    let reloadTimer = null;
    let connectedReloadTimer = null;

    function buildQrSrc(qr) {
      if (qr.startsWith('data:')) {
        return qr;
      }
      return `${qr}${qr.includes('?') ? '&' : '?'}_=${Date.now()}`;
    }

    function setControlsDisabled(disabled) {
      [btnStop, btnReconnect, btnResetQr].forEach(function (btn) {
        if (btn) {
          btn.disabled = disabled;
        }
      });
    }

    function setFeedback(type, text) {
      if (!actionFeedbackEl) {
        return;
      }
      if (!text) {
        actionFeedbackEl.textContent = '';
        actionFeedbackEl.className = 'alert text-xs py-2 mt-2 mb-0 d-none';
        return;
      }
      actionFeedbackEl.className = `alert alert-${type} text-xs py-2 mt-2 mb-0`;
      actionFeedbackEl.textContent = text;
    }

    function updateLastError(errText) {
      if (!lastErrorEl) {
        return;
      }
      const clean = (typeof errText === 'string') ? errText.trim() : '';
      if (clean !== '') {
        lastErrorEl.textContent = clean;
        lastErrorEl.classList.remove('d-none');
      } else {
        lastErrorEl.textContent = '';
        lastErrorEl.classList.add('d-none');
      }
    }

    function stopActionPolling() {
      if (actionPollTimer !== null) {
        clearInterval(actionPollTimer);
        actionPollTimer = null;
      }
      actionPollInFlight = false;
      actionPollCount = 0;
    }

    function schedulePageReload() {
      if (reloadTimer !== null || connectedReloadTimer !== null || actionInFlight || actionPollTimer !== null) {
        return;
      }
      const st = String(lastStatus || '').toLowerCase();
      if (st === 'qr' || st === 'connecting') {
        return;
      }
      reloadTimer = setTimeout(function () {
        reloadTimer = null;
        const cur = String(lastStatus || '').toLowerCase();
        if (cur !== 'qr' && cur !== 'connecting' && !actionInFlight && actionPollTimer === null) {
          window.location.reload();
        }
      }, PAGE_RELOAD_MS);
    }

    function cancelPageReload() {
      if (reloadTimer !== null) {
        clearTimeout(reloadTimer);
        reloadTimer = null;
      }
    }

    function updateBadge(status) {
      if (!badgeEl || !status) {
        return;
      }
      const lower = status.toLowerCase();
      let cls = 'bg-danger';
      let label = status.toUpperCase();
      if (lower === 'connected') {
        cls = 'bg-success';
        label = 'TERHUBUNG';
      } else if (lower === 'connecting') {
        cls = 'bg-warning';
        label = 'CONNECTING';
      } else if (lower === 'qr') {
        cls = 'bg-info';
        label = 'QR';
      }
      badgeEl.className = 'badge ' + cls;
      badgeEl.textContent = '● ' + label;
    }

    function renderQr(qrVal, qrUpdatedAt) {
      if (!qrContainer || !qrImg || !qrVal) {
        return;
      }
      cancelPageReload();
      if (statusMsgEl) {
        statusMsgEl.textContent = '';
        statusMsgEl.classList.add('d-none');
      }
      qrContainer.classList.remove('d-none');

      const changed = (qrUpdatedAt !== lastQrUpdatedAt) || (qrVal !== lastQrValue) || !qrImg.getAttribute('src');
      if (changed) {
        if (qrVal.startsWith('data:') && qrVal === lastQrValue && qrUpdatedAt !== lastQrUpdatedAt) {
          qrImg.removeAttribute('src');
          void qrImg.offsetWidth;
        }
        qrImg.src = buildQrSrc(qrVal);
        lastQrValue = qrVal;
        lastQrUpdatedAt = qrUpdatedAt;
      }

      if (qrUpdatedEl) {
        qrUpdatedEl.textContent = qrUpdatedAt ? `Diperbarui: ${qrUpdatedAt}` : '';
      }
    }

    function clearQr(statusLower) {
      if (qrImg) {
        qrImg.removeAttribute('src');
      }
      if (qrContainer) {
        qrContainer.classList.add('d-none');
      }
      if (qrUpdatedEl) {
        qrUpdatedEl.textContent = '';
      }
      lastQrValue = null;
      lastQrUpdatedAt = null;

      if (statusMsgEl) {
        const msg = STATUS_MESSAGES[statusLower];
        if (msg) {
          statusMsgEl.textContent = msg;
          statusMsgEl.classList.remove('d-none');
        } else {
          statusMsgEl.textContent = '';
          statusMsgEl.classList.add('d-none');
        }
      }
    }

    async function postAction(method, payload) {
      const url = `index.php?controller=status&method=${method}&_=${Date.now()}`;
      const res = await fetch(url, {
        method: 'POST',
        cache: 'no-store',
        headers: {
          'Content-Type': 'application/json',
          'Cache-Control': 'no-cache',
          'X-CSRF-Token': CSRF_TOKEN,
          'X-Requested-With': 'fetch'
        },
        body: JSON.stringify(payload || {})
      });
      let data = null;
      try {
        data = await res.json();
      } catch (err) {
        data = null;
      }
      return { okHttp: res.ok, status: res.status, data: data };
    }

    function startActionPolling(actionType, prevQrState) {
      stopActionPolling();
      cancelPageReload();

      async function tick() {
        if (actionPollInFlight) {
          return;
        }
        actionPollCount += 1;
        if (actionPollCount > ACTION_POLL_MAX) {
          stopActionPolling();
          setFeedback('warning', 'Batas waktu pemantauan status tercapai. Silakan muat ulang halaman untuk memeriksa kondisi terbaru.');
          return;
        }

        actionPollInFlight = true;
        try {
          const url = `index.php?controller=status&method=waSession&_=${Date.now()}`;
          const res = await fetch(url, {
            cache: 'no-store',
            headers: {
              'Cache-Control': 'no-cache',
              'X-Requested-With': 'fetch'
            }
          });
          if (!res.ok) {
            return;
          }
          const payload = await res.json();
          if (!payload || typeof payload !== 'object') {
            return;
          }

          if (payload.last_error !== undefined) {
            updateLastError(payload.last_error);
          }
          if (phoneEl && payload.phone !== undefined) {
            phoneEl.textContent = payload.phone ? String(payload.phone) : '-';
          }
          if (lastSeenEl && payload.last_seen_at !== undefined) {
            lastSeenEl.textContent = payload.last_seen_at ? String(payload.last_seen_at) : '-';
          }

          if (!payload.ok) {
            if (payload.error) {
              setFeedback('danger', payload.error);
            }
            return;
          }

          const prevStatusLower = String(lastStatus || '').toLowerCase();
          const status = typeof payload.status === 'string' ? payload.status.trim() : '';
          const statusLower = status.toLowerCase();
          const qrVal = (typeof payload.qr === 'string' && payload.qr.trim() !== '') ? payload.qr.trim() : null;
          const qrUpdatedAt = payload.qr_updated_at || payload.updated_at || null;

          if (status !== '') {
            updateBadge(status);
            lastStatus = status;
          }

          if (statusLower === 'qr') {
            const isSameStaleQr = actionType === 'reset_qr'
              && prevQrState
              && qrVal !== null
              && prevQrState.qr !== null
              && qrVal === prevQrState.qr
              && qrUpdatedAt === prevQrState.updatedAt;

            if (isSameStaleQr) {
              clearQr('connecting');
              updateBadge('connecting');
              setFeedback('info', 'Menunggu QR baru dari gateway...');
              return;
            }

            if (qrVal) {
              renderQr(qrVal, qrUpdatedAt);
              setFeedback('info', actionType === 'reset_qr'
                ? 'QR baru siap dipindai.'
                : 'QR siap dipindai.');
              stopActionPolling();
            } else {
              setFeedback('info', 'Menunggu gambar QR terbaru...');
            }
            return;
          }

          clearQr(statusLower);

          if (statusLower === 'connected') {
            setFeedback('success', 'WhatsApp berhasil terhubung.');
            stopActionPolling();
            if ((prevStatusLower === 'qr' || prevStatusLower === 'connecting') && connectedReloadTimer === null) {
              cancelPageReload();
              connectedReloadTimer = setTimeout(function () {
                window.location.reload();
              }, 2000);
            }
            return;
          }

          if (statusLower === 'logged_out') {
            setFeedback('warning', 'Sesi WhatsApp keluar (logged_out). Gunakan "Reset QR" untuk menautkan ulang.');
            stopActionPolling();
            return;
          }

          if (actionType === 'stop' && statusLower === 'disconnected') {
            setFeedback('success', 'Koneksi WhatsApp berhasil diputuskan tanpa menghapus sesi.');
            stopActionPolling();
            return;
          }

          if (ACTION_STOP_STATUSES.has(statusLower)) {
            stopActionPolling();
          }
        } catch (err) {
          if (window.console && typeof window.console.warn === 'function') {
            console.warn('Gagal polling status sesi WhatsApp:', err);
          }
        } finally {
          actionPollInFlight = false;
        }
      }

      tick();
      actionPollTimer = setInterval(tick, ACTION_POLL_MS);
    }

    async function confirmAction(opts) {
      if (typeof window.Swal !== 'undefined' && typeof window.Swal.fire === 'function') {
        const res = await window.Swal.fire({
          title: opts.title,
          text: opts.text,
          icon: opts.icon || 'warning',
          showCancelButton: true,
          confirmButtonColor: opts.confirmButtonColor || '#d33',
          cancelButtonColor: '#6c757d',
          confirmButtonText: opts.confirmButtonText || 'Ya, lanjutkan',
          cancelButtonText: 'Batal',
          reverseButtons: true
        });
        return Boolean(res && res.isConfirmed);
      }
      return window.confirm(`${opts.title}\n\n${opts.text}`);
    }

    async function handleStop() {
      if (actionInFlight) {
        return;
      }
      const okConfirm = await confirmAction({
        title: 'Putuskan koneksi WhatsApp?',
        text: 'Koneksi socket WhatsApp akan diputuskan tanpa menghapus sesi maupun kredensial.',
        icon: 'warning',
        confirmButtonText: 'Ya, putuskan',
        confirmButtonColor: '#d33'
      });
      if (!okConfirm) {
        return;
      }

      actionInFlight = true;
      cancelPageReload();
      stopActionPolling();
      setControlsDisabled(true);
      setFeedback('info', 'Memutuskan koneksi WhatsApp...');

      try {
        const result = await postAction('waStop', {});
        const d = result.data || {};
        if (d.last_error !== undefined) {
          updateLastError(d.last_error);
        }
        if (!d.ok) {
          const msg = d.error || d.message || `Gagal memutuskan koneksi (HTTP ${result.status}).`;
          setFeedback(d.unsupported ? 'warning' : 'danger', msg);
          return;
        }

        const nextStatus = d.status || 'disconnected';
        updateBadge(nextStatus);
        lastStatus = nextStatus;
        clearQr(String(nextStatus).toLowerCase());
        setFeedback('info', d.message || 'Memeriksa status koneksi...');
        startActionPolling('stop', null);
      } catch (err) {
        setFeedback('danger', 'Tidak dapat mengirim perintah ke server SIBER.');
      } finally {
        actionInFlight = false;
        setControlsDisabled(false);
      }
    }

    async function handleReconnect() {
      if (actionInFlight) {
        return;
      }

      actionInFlight = true;
      cancelPageReload();
      stopActionPolling();
      setControlsDisabled(true);
      updateBadge('connecting');
      lastStatus = 'connecting';
      clearQr('connecting');
      setFeedback('info', 'Menghubungkan ulang WhatsApp tanpa menghapus kredensial...');

      try {
        const result = await postAction('waRestart', { fresh: false });
        const d = result.data || {};
        if (d.last_error !== undefined) {
          updateLastError(d.last_error);
        }
        if (!d.ok) {
          const msg = d.error || d.message || `Gagal menghubungkan ulang (HTTP ${result.status}).`;
          setFeedback('danger', msg);
          return;
        }

        const nextStatus = d.status || 'connecting';
        updateBadge(nextStatus);
        lastStatus = nextStatus;
        setFeedback('info', d.message || 'Menghubungkan... menunggu status qr atau connected.');
        startActionPolling('reconnect', null);
      } catch (err) {
        setFeedback('danger', 'Tidak dapat mengirim perintah ke server SIBER.');
      } finally {
        actionInFlight = false;
        setControlsDisabled(false);
      }
    }

    async function handleResetQr() {
      if (actionInFlight) {
        return;
      }
      const okConfirm = await confirmAction({
        title: 'Reset QR WhatsApp?',
        text: 'QR baru akan dibuat dan perangkat WhatsApp perlu ditautkan ulang.',
        icon: 'warning',
        confirmButtonText: 'Ya, reset QR',
        confirmButtonColor: '#fb8c00'
      });
      if (!okConfirm) {
        return;
      }

      const prevQrState = { qr: lastQrValue, updatedAt: lastQrUpdatedAt };
      actionInFlight = true;
      cancelPageReload();
      stopActionPolling();
      setControlsDisabled(true);
      clearQr('connecting');
      updateBadge('connecting');
      lastStatus = 'connecting';
      setFeedback('info', 'Meminta QR baru dari WA Gateway...');

      try {
        const result = await postAction('waRestart', { fresh: true });
        const d = result.data || {};
        if (d.last_error !== undefined) {
          updateLastError(d.last_error);
        }
        if (!d.ok) {
          const msg = d.error || d.message || `Gagal reset QR (HTTP ${result.status}).`;
          setFeedback('danger', msg);
          return;
        }

        setFeedback('info', d.message || 'Menunggu QR terbaru...');
        startActionPolling('reset_qr', prevQrState);
      } catch (err) {
        setFeedback('danger', 'Tidak dapat mengirim perintah ke server SIBER.');
      } finally {
        actionInFlight = false;
        setControlsDisabled(false);
      }
    }

    async function pollQr() {
      if (inFlight || actionInFlight || actionPollTimer !== null || document.hidden || !qrContainer || !qrImg) {
        return;
      }
      inFlight = true;
      try {
        const url = `index.php?controller=status&method=qr&action=qr&_=${Date.now()}`;
        const res = await fetch(url, {
          cache: 'no-store',
          headers: {
            'Cache-Control': 'no-cache',
            'X-Requested-With': 'fetch'
          }
        });
        if (!res.ok) {
          return;
        }
        const payload = await res.json();
        if (!payload || typeof payload !== 'object') {
          return;
        }

        const prevStatusLower = String(lastStatus || '').toLowerCase();
        const status = typeof payload.status === 'string' ? payload.status.trim() : '';
        const statusLower = status.toLowerCase();
        const qrVal = (typeof payload.qr === 'string' && payload.qr.trim() !== '') ? payload.qr.trim() : null;
        const qrUpdatedAt = payload.qr_updated_at || payload.updated_at || null;

        if (payload.ok && status !== '') {
          updateBadge(status);
          lastStatus = status;
        }

        if (statusLower === 'qr' && qrVal) {
          renderQr(qrVal, qrUpdatedAt);
        } else if (payload.ok || CLEAR_STATUSES.has(statusLower) || statusLower !== 'qr') {
          if (payload.ok && (CLEAR_STATUSES.has(statusLower) || statusLower !== 'qr' || !qrVal)) {
            clearQr(statusLower);
            if (prevStatusLower === 'qr' && statusLower === 'connected' && connectedReloadTimer === null) {
              cancelPageReload();
              connectedReloadTimer = setTimeout(function () {
                window.location.reload();
              }, 2000);
            } else {
              schedulePageReload();
            }
          }
        }
      } catch (err) {
        if (window.console && typeof window.console.warn === 'function') {
          console.warn('Gagal polling QR WhatsApp:', err);
        }
      } finally {
        inFlight = false;
      }
    }

    if (btnStop) {
      btnStop.addEventListener('click', handleStop);
    }
    if (btnReconnect) {
      btnReconnect.addEventListener('click', handleReconnect);
    }
    if (btnResetQr) {
      btnResetQr.addEventListener('click', handleResetQr);
    }

    if (String(lastStatus).toLowerCase() !== 'qr') {
      schedulePageReload();
    }

    setInterval(pollQr, QR_POLL_MS);
    document.addEventListener('visibilitychange', function () {
      if (!document.hidden && actionPollTimer === null) {
        pollQr();
      }
    });
  })();
</script>

<?php require_once __DIR__ . '/../../layouts/footer.php'; ?>
