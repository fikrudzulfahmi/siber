<?php
/**
 * StatusController — halaman "Status Layanan".
 *
 * Menampilkan kondisi dua layanan yang berjalan di server lokal sekolah,
 * diambil lewat Cloudflare Tunnel oleh SERVER (bukan browser), memakai token
 * yang tersimpan di config/ (di luar webroot). Token tidak pernah dikirim ke
 * browser, dan hanya endpoint baca yang dipanggil.
 *
 *   - Presensi : finger/ping.php            (node, tarikan terakhir, mesin)
 *   - WhatsApp : <engine>/api/sessions, /api/messages, /api/logs, qr
 */

class StatusController
{
    /** @var PDO */
    private $db;

    private const CACHE_DETIK = 30;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function index()
    {
        $this->kirimHeaderAntiCache();

        $data = [
            'finger'  => $this->ambilFinger(),
            'wa'      => $this->ambilWa(),
            'diambil' => date('d/m/Y H:i:s'),
        ];

        require __DIR__ . '/../views/admin/status/index.php';
    }

    /**
     * Endpoint JSON ringan untuk polling QR WhatsApp tanpa cache.
     * Dipanggil browser tiap 3–5 detik via ?controller=status&method=qr&action=qr&_=<ts>
     */
    public function qr(): void
    {
        $this->kirimHeaderAntiCache();
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }

        $cfg      = $this->cfg('wa_local.php');
        $base     = rtrim(trim((string) ($cfg['base_url'] ?? '')), '/');
        $tok      = trim((string) ($cfg['token'] ?? ''));
        $namaSesi = trim((string) ($cfg['session'] ?? 'utama'));
        $timeout  = (int) ($cfg['timeout'] ?? 6);

        if ($base === '' || $tok === '') {
            echo json_encode([
                'ok'            => false,
                'session'       => $namaSesi,
                'status'        => 'unconfigured',
                'qr'            => null,
                'qr_updated_at' => null,
                'updated_at'    => null,
                'fetched_at'    => date('Y-m-d H:i:s'),
                'error'         => 'config/wa_local.php belum diisi (base_url / token).',
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            return;
        }

        $res = $this->ambilQrTerkini($base, $tok, $namaSesi, $timeout);
        $res['session'] = $namaSesi;

        echo json_encode($res, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /* ------------------------------------------------------------------ */

    private function kirimHeaderAntiCache(): void
    {
        if (headers_sent()) {
            return;
        }
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('CDN-Cache-Control: no-store');
        header('Cloudflare-CDN-Cache-Control: no-store');
        header('Pragma: no-cache');
        header('Expires: 0');
    }

    private function tambahCacheBuster(string $url): string
    {
        $sep = strpos($url, '?') === false ? '?' : '&';
        return $url . $sep . '_=' . (int) round(microtime(true) * 1000);
    }

    protected function cfg(string $berkas): array
    {
        $path = SIBER_ROOT . '/config/' . $berkas;
        if (is_file($path)) {
            $isi = require $path;
            if (is_array($isi)) {
                return $isi;
            }
        }
        return [];
    }

    /**
     * GET JSON dengan token, timeout pendek, dan cache singkat opsional.
     * @return array{ok:bool,data?:array,error?:string,cached?:bool,http_code?:int}
     */
    private function ambilJson(string $url, string $token, int $timeout = 5, bool $useCache = true): array
    {
        $cache = sys_get_temp_dir() . '/siber_status_' . md5($url) . '.json';
        if ($useCache && is_file($cache) && (time() - filemtime($cache)) < self::CACHE_DETIK) {
            $isi = @file_get_contents($cache);
            $j = $isi !== false ? json_decode($isi, true) : null;
            if (is_array($j)) {
                return ['ok' => true, 'data' => $j, 'cached' => true];
            }
        }

        $headers = [
            'X-Token: ' . $token,
            'Accept: application/json',
        ];
        if (!$useCache) {
            $headers[] = 'Cache-Control: no-cache, no-store';
            $headers[] = 'Pragma: no-cache';
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER     => $headers,
        ]);
        $raw  = curl_exec($ch);
        $err  = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            return ['ok' => false, 'error' => 'Tidak bisa menghubungi layanan (cURL: ' . $err . ')'];
        }
        if ($code === 401) {
            return ['ok' => false, 'http_code' => $code, 'error' => 'Token ditolak (401). Periksa config/*.php di hosting dan token di server lokal.'];
        }
        if ($code >= 400) {
            return ['ok' => false, 'http_code' => $code, 'error' => 'Layanan membalas HTTP ' . $code];
        }

        $j = json_decode((string) $raw, true);
        if (!is_array($j)) {
            return ['ok' => false, 'http_code' => $code, 'error' => 'Balasan bukan JSON (HTTP ' . $code . ')'];
        }

        if ($useCache) {
            @file_put_contents($cache, (string) $raw);
        }
        return ['ok' => true, 'data' => $j, 'cached' => false, 'http_code' => $code];
    }

    /**
     * Ambil status dan QR terkini langsung dari gateway tanpa cache.
     * QR hanya dikembalikan apabila status aktual adalah "qr".
     *
     * @return array{ok:bool,status:string,qr:?string,qr_updated_at:?string,updated_at:?string,fetched_at:string,error:?string}
     */
    private function ambilQrTerkini(string $base, string $tok, string $namaSesi, int $timeout): array
    {
        $qrUrl = $this->tambahCacheBuster($base . '/api/sessions/' . rawurlencode($namaSesi) . '/qr');
        $qrRes = $this->ambilJson($qrUrl, $tok, $timeout, false);

        $ok        = false;
        $status    = '';
        $qrVal     = null;
        $updatedAt = null;
        $error     = null;

        if ($qrRes['ok']) {
            $ok = true;
            $rawData = $qrRes['data'] ?? [];
            $d = is_array($rawData['data'] ?? null) ? $rawData['data'] : (is_array($rawData) ? $rawData : []);

            $status    = trim((string) ($d['status'] ?? ''));
            $rawUpd    = $d['updated_at'] ?? ($d['qr_updated_at'] ?? null);
            $updatedAt = ($rawUpd !== null && $rawUpd !== '') ? (string) $rawUpd : null;
            $rawQr     = $d['qr'] ?? null;
            $qrVal     = (is_string($rawQr) && trim($rawQr) !== '') ? trim($rawQr) : null;
        } else {
            $error = $qrRes['error'] ?? 'Gagal mengambil QR dari gateway.';
        }

        $httpCode = (int) ($qrRes['http_code'] ?? 0);
        if ($status === '' || (!$qrRes['ok'] && $httpCode === 404)) {
            $sesiRes = $this->ambilJson($this->tambahCacheBuster($base . '/api/sessions'), $tok, $timeout, false);
            if ($sesiRes['ok']) {
                $daftar = $sesiRes['data']['data'] ?? [];
                $sesi = null;
                foreach ((array) $daftar as $s) {
                    if (($s['name'] ?? '') === $namaSesi) {
                        $sesi = $s;
                        break;
                    }
                }
                if ($sesi === null && !empty($daftar[0]) && is_array($daftar[0])) {
                    $sesi = $daftar[0];
                }
                if (is_array($sesi)) {
                    $status = trim((string) ($sesi['live_status'] ?? ($sesi['status'] ?? '')));
                    if (!$qrRes['ok'] && $httpCode === 404 && $status !== '') {
                        $ok    = true;
                        $error = null;
                    }
                }
            }
        }

        // QR hanya boleh ditampilkan saat status benar-benar "qr".
        if (strtolower($status) !== 'qr') {
            $qrVal = null;
        }

        return [
            'ok'            => $ok,
            'status'        => $status,
            'qr'            => $qrVal,
            'qr_updated_at' => $updatedAt,
            'updated_at'    => $updatedAt,
            'fetched_at'    => date('Y-m-d H:i:s'),
            'error'         => $error,
        ];
    }

    /* ------------------------------------------------------------------ */

    private function ambilFinger(): array
    {
        $cfg = $this->cfg('finger_local.php');
        $url = trim((string) ($cfg['ping_url'] ?? ''));
        $tok = trim((string) ($cfg['ping_token'] ?? ''));

        if ($url === '' || $tok === '') {
            return [
                'ok'    => false,
                'error' => 'config/finger_local.php belum diisi (ping_url / ping_token).',
            ];
        }

        $r = $this->ambilJson($url, $tok, (int) ($cfg['timeout'] ?? 8));
        if (!$r['ok']) {
            return $r;
        }

        $j = $r['data'];
        return [
            'ok'        => (bool) ($j['ok'] ?? false),
            'cached'    => $r['cached'] ?? false,
            'host'      => $j['host'] ?? '-',
            'waktu'     => $j['waktu'] ?? null,
            'node'      => $j['node'] ?? [],
            'presensi'  => $j['presensi'] ?? [],
            'mesin'     => $j['mesin'] ?? [],
            'error'     => $j['ok'] ?? false ? null : 'Layanan melaporkan status tidak sehat.',
        ];
    }

    private function ambilWa(): array
    {
        $cfg     = $this->cfg('wa_local.php');
        $base    = rtrim(trim((string) ($cfg['base_url'] ?? '')), '/');
        $tok     = trim((string) ($cfg['token'] ?? ''));
        $namaSesi = trim((string) ($cfg['session'] ?? 'utama'));
        $timeout = (int) ($cfg['timeout'] ?? 6);

        if ($base === '' || $tok === '') {
            return [
                'ok'    => false,
                'error' => 'config/wa_local.php belum diisi (base_url / token).',
            ];
        }

        $hasil = [
            'ok'            => true,
            'sesi'          => null,
            'session_name'  => $namaSesi,
            'qr'            => null,
            'qr_updated_at' => null,
            'pesan'         => [],
            'log'           => [],
            'error'         => null,
        ];

        $sesi = $this->ambilJson($this->tambahCacheBuster($base . '/api/sessions'), $tok, $timeout, false);
        if (!$sesi['ok']) {
            $hasil['ok'] = false;
            $hasil['error'] = $sesi['error'];
            return $hasil;
        }

        $daftar = $sesi['data']['data'] ?? [];
        foreach ((array) $daftar as $s) {
            if (($s['name'] ?? '') === $namaSesi) {
                $hasil['sesi'] = $s;
                break;
            }
        }
        if ($hasil['sesi'] === null && !empty($daftar[0])) {
            $hasil['sesi'] = $daftar[0];
        }

        // QR hanya diambil kalau sesi memang sedang menunggu pindai.
        $statusSesi = strtolower(trim((string) ($hasil['sesi']['live_status'] ?? ($hasil['sesi']['status'] ?? ''))));
        if ($statusSesi === 'qr') {
            $qrRes = $this->ambilQrTerkini($base, $tok, $namaSesi, $timeout);
            if ($qrRes['ok']) {
                if (strtolower($qrRes['status']) === 'qr') {
                    $hasil['qr']            = $qrRes['qr'];
                    $hasil['qr_updated_at'] = $qrRes['qr_updated_at'];
                } else {
                    $hasil['qr']            = null;
                    $hasil['qr_updated_at'] = null;
                    if ($qrRes['status'] !== '' && is_array($hasil['sesi'])) {
                        $hasil['sesi']['live_status'] = $qrRes['status'];
                    }
                }
            }
        }

        $p = $this->ambilJson($base . '/api/messages?limit=15', $tok, $timeout);
        if ($p['ok']) {
            $hasil['pesan'] = $p['data']['data'] ?? [];
        }

        $l = $this->ambilJson($base . '/api/logs?limit=15', $tok, $timeout);
        if ($l['ok']) {
            $hasil['log'] = $l['data']['data'] ?? [];
        }

        return $hasil;
    }
}
