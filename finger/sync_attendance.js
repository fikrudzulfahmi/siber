/**
 * Service sinkronisasi presensi — versi hemat beban.
 *
 * Perubahan utama dibanding versi lama:
 *  1. Satu request per siklus (pull.php melakukan tarik + insert + kirim ke hosting),
 *     bukan dua request terpisah seperti sebelumnya.
 *  2. Interval mengikuti jam sibuk, bukan 30 detik 24 jam:
 *       - jam sibuk (06:00-09:00, 13:00-15:00) : 30 detik
 *       - jam kerja lain (09:00-13:00, 15:00-18:00) : 60 detik
 *       - di luar itu : 300 detik
 *  3. Data baru langsung didorong ke hosting di request yang sama (tanpa jeda 2 detik,
 *     tanpa heartbeat terpisah).
 *  4. Tidak ada tumpang tindih: siklus berikutnya menunggu siklus sebelumnya selesai.
 */
const fs = require('fs');
const path = require('path');

const BASE = process.env.FINGER_BASE || 'http://localhost/finger';
const LOG_FILE = path.join(__dirname, 'sync.log');
const TIMEOUT_MS = 45000;

// [jamMulai, jamSelesai, intervalDetik]
const JADWAL = [
    [6, 9, 30], // jam sibuk pagi (datang)
    [12, 15, 30], // jam pulang — data menunjukkan scan mulai ~12:30, bukan 13:00
    [9, 12, 60], // jam kerja biasa
    [15, 18, 60], // jam kerja biasa sore
];
const INTERVAL_LUAR_JAM = 300; // 5 menit di luar jam kerja

function intervalSekarang(d = new Date()) {
    const jam = d.getHours() + d.getMinutes() / 60;
    for (const [mulai, selesai, detik] of JADWAL) {
        if (jam >= mulai && jam < selesai) return detik;
    }
    return INTERVAL_LUAR_JAM;
}

function log(baris) {
    const teks = `[${new Date().toLocaleString('id-ID')}] ${baris}`;
    console.log(teks);
    try {
        fs.appendFileSync(LOG_FILE, teks + '\n');
    } catch {
        /* logging tidak boleh menghentikan layanan */
    }
}

async function ambil(url) {
    const ctrl = new AbortController();
    const timer = setTimeout(() => ctrl.abort(), TIMEOUT_MS);
    try {
        const res = await fetch(url, { signal: ctrl.signal });
        const teks = await res.text();
        return { status: res.status, teks };
    } finally {
        clearTimeout(timer);
    }
}

function ringkasHosting(h) {
    if (!h || !h.status) return '-';
    if (h.status === 'gagal') {
        const coba = h.percobaan ? ` setelah ${h.percobaan} percobaan` : '';
        const sebab = String(h.error || 'tanpa detail').slice(0, 90);
        return `GAGAL${coba} (${sebab})`;
    }
    if (h.status === 'ditolak') return `ditolak HTTP ${h.http || '?'}`;
    if (h.terkirim) return `ok (${h.terkirim} terkirim)`;
    return h.status;
}

function ringkasDurasi(d, msSiklus) {
    if (!d) return '';
    // Tampilkan rincian kalau siklus terasa lambat, walau durasi di sisi PHP
    // kecil (mis. waktu habis di jaringan/Apache, bukan di dalam pull.php).
    const total = Math.max(Number(d.total_ms || 0), Number(msSiklus || 0));
    if (total < 5000) return '';
    const tarik = (d.tarik || []).map((x) => `${String(x.sn || '').slice(-6)}=${Math.round((x.ms || 0) / 1000)}s`).join('/');
    return ` | ${(total / 1000).toFixed(1)}s (tarik ${tarik || '-'}, push ${Math.round((d.push_ms || 0) / 1000)}s)`;
}

function ringkas(j, msSiklus) {
    if (!j || typeof j !== 'object') return 'balasan tidak dikenali';
    if (j.busy) return 'dilewati (siklus sebelumnya masih jalan)';
    if (j.ok === false && j.error) return `GAGAL: ${j.error}`;

    const mesin = Array.isArray(j.machines)
        ? j.machines
              .map((m) => {
                  const sn = String(m.sn || '').slice(-6);
                  if (m.error) return `${sn}=ERROR`;
                  if (!m.result) return `${sn}=kosong`;
                  return `${sn}=${m.fetched}`;
              })
              .join(' ')
        : '-';

    // Error pengiriman ke hosting ikut dicatat, supaya kejadian seperti
    // "hosting: gagal" punya sebab yang bisa dibaca, bukan cuma label.
    return `${j.inserted || 0} baru | ${mesin} | hosting: ${ringkasHosting(j.hosting)}${ringkasDurasi(j.durasi, msSiklus)}`;
}

let sedangJalan = false;

async function siklus() {
    if (sedangJalan) {
        log('siklus sebelumnya belum selesai — lewati');
        return;
    }
    sedangJalan = true;
    const mulai = Date.now();

    // Denyut selama siklus berjalan: satu siklus bisa lama (pernah 267 detik),
    // dan tanpa baris log baru watchdog mengira service-nya macet. Dengan denyut
    // ini, "sedang bekerja" dan "benar-benar mati" bisa dibedakan.
    const detak = setInterval(() => {
        const detik = Math.round((Date.now() - mulai) / 1000);
        log(`masih berjalan (${detik}s)…`);
    }, 60000);

    try {
        const r = await ambil(`${BASE}/pull.php`);
        let j = null;
        try {
            j = JSON.parse(r.teks);
        } catch {
            log(`ERROR: balasan bukan JSON (HTTP ${r.status}): ${r.teks.slice(0, 150)}`);
            return;
        }
        const ms = Date.now() - mulai;
        log(`Tarik (${ms}ms): ${ringkas(j, ms)}`);
    } catch (err) {
        const pesan = err.name === 'AbortError' ? `timeout ${TIMEOUT_MS / 1000}s` : err.message;
        log(`ERROR tarik: ${pesan}`);
    } finally {
        clearInterval(detak);
        sedangJalan = false;
    }
}

async function loop() {
    await siklus();
    const detik = intervalSekarang();
    setTimeout(loop, detik * 1000);
}

log('=== SERVICE SINKRONISASI FINGERPRINT AKTIF ===');
const teksJadwal = JADWAL.map(
    ([mulai, selesai, detik]) =>
        `${String(mulai).padStart(2, '0')}:00-${String(selesai).padStart(2, '0')}:00 = ${detik}s`
).join(' | ');
log(`jadwal: ${teksJadwal} | lainnya = ${INTERVAL_LUAR_JAM}s | log: ${LOG_FILE}`);
loop();
