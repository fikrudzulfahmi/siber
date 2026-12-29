<?php
/**
 * StatusController — halaman "Status Layanan".
 *
 * Menampilkan kondisi dua layanan yang berjalan di server lokal sekolah,
 * diambil lewat Cloudflare Tunnel oleh SERVER (bukan browser), memakai token
 * yang tersimpan di config/ (di luar webroot). Token tidak pernah dikirim ke
 * browser.
 *
 *   - Presensi : finger/ping.php            (node, tarikan terakhir, mesin)
 *   - WhatsApp : <engine>/api/sessions, /api/messages, /api/logs, qr,
 *                serta kontrol sesi (waSession, waStop, waRestart)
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

        $cfg      = $this->bacaKonfigWa();
        $base     = $cfg['base'];
        $tok      = $cfg['token'];
        $namaSesi = $cfg['session'];
        $timeout  = $cfg['timeout'];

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

    /**
     * Endpoint JSON untuk polling status sesi WhatsApp tanpa cache.
     * Dipanggil browser tiap 2 detik setelah aksi kontrol koneksi.
     */
    public function waSession(): void
    {
        $this->kirimHeaderAntiCache();
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }

        $cfg      = $this->bacaKonfigWa();
        $base     = $cfg['base'];
        $tok      = $cfg['token'];
        $namaSesi = $cfg['session'];
        $timeout  = $cfg['timeout'];

        if ($base === '' || $tok === '') {
            echo json_encode([
                'ok'            => false,
                'session'       => $namaSesi,
                'status'        => 'unconfigured',
                'qr'            => null,
                'qr_updated_at' => null,
                'updated_at'    => null,
                'last_error'    => null,
                'phone'         => null,
                'last_seen_at'  => null,
                'sent_today'    => 0,
                'daily_quota'   => 0,
                'fetched_at'    => date('Y-m-d H:i:s'),
                'error'         => 'config/wa_local.php belum diisi (base_url / token).',
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            return;
        }

        $res = $this->ambilStatusSesi($base, $tok, $namaSesi, $timeout);
        echo json_encode($res, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Putuskan socket WhatsApp tanpa menghapus folder auth / kredensial.
     * Tidak pernah memanggil /logout.
     */
    public function waStop(): void
    {
        $this->kirimHeaderAntiCache();
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }

        if ($this->metodeHttp() !== 'POST') {
            if (!headers_sent()) {
                http_response_code(405);
            }
            echo json_encode([
                'ok'     => false,
                'action' => 'stop',
                'error'  => 'Metode tidak diizinkan. Gunakan POST.',
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            return;
        }

        $cfg      = $this->bacaKonfigWa();
        $base     = $cfg['base'];
        $tok      = $cfg['token'];
        $namaSesi = $cfg['session'];
        $timeout  = $cfg['timeout'];

        if ($base === '' || $tok === '') {
            echo json_encode([
                'ok'      => false,
                'action'  => 'stop',
                'session' => $namaSesi,
                'error'   => 'config/wa_local.php belum diisi (base_url / token).',
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            return;
        }

        $url = $this->tambahCacheBuster($base . '/api/sessions/' . rawurlencode($namaSesi) . '/stop');
        $res = $this->kirimJsonPost($url, $tok, [], max($timeout, 10));

        if (!$res['ok']) {
            $code = (int) ($res['http_code'] ?? 0);
            if ($code === 404 || $code === 405) {
                if (!headers_sent()) {
                    http_response_code(501);
                }
                echo json_encode([
                    'ok'          => false,
                    'unsupported' => true,
                    'http_code'   => $code,
                    'action'      => 'stop',
                    'session'     => $namaSesi,
                    'error'       => 'Endpoint POST /api/sessions/' . $namaSesi . '/stop belum tersedia di WA Gateway engine. Kredensial tetap aman (/logout tidak dipanggil). Tambahkan endpoint /stop di engine atau gunakan "Hubungkan ulang".',
                ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                return;
            }

            echo json_encode([
                'ok'         => false,
                'http_code'  => $code,
                'action'     => 'stop',
                'session'    => $namaSesi,
                'last_error' => $res['last_error'] ?? null,
                'error'      => $res['error'] ?? 'Gagal memutuskan koneksi WhatsApp.',
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            return;
        }

        $data          = $this->ekstrakDataRespons($res['data'] ?? []);
        $respStatus    = trim((string) ($data['live_status'] ?? ($data['status'] ?? '')));
        $respLastError = $this->ekstrakLastError($res['data'] ?? [], $data);

        echo json_encode([
            'ok'         => true,
            'action'     => 'stop',
            'session'    => $namaSesi,
            'status'     => $respStatus !== '' ? $respStatus : 'disconnected',
            'last_error' => $respLastError,
            'message'    => 'Koneksi WhatsApp diputuskan tanpa menghapus sesi.',
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Hubungkan ulang WhatsApp.
     * - fresh=false : reconnect tanpa menghapus kredensial.
     * - fresh=true  : reset QR (minta QR baru).
     * Tidak pernah memanggil /logout.
     */
    public function waRestart(): void
    {
        $this->kirimHeaderAntiCache();
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }

        if ($this->metodeHttp() !== 'POST') {
            if (!headers_sent()) {
                http_response_code(405);
            }
            echo json_encode([
                'ok'     => false,
                'action' => 'restart',
                'error'  => 'Metode tidak diizinkan. Gunakan POST.',
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            return;
        }

        $cfg      = $this->bacaKonfigWa();
        $base     = $cfg['base'];
        $tok      = $cfg['token'];
        $namaSesi = $cfg['session'];
        $timeout  = $cfg['timeout'];

        if ($base === '' || $tok === '') {
            echo json_encode([
                'ok'      => false,
                'action'  => 'restart',
                'session' => $namaSesi,
                'error'   => 'config/wa_local.php belum diisi (base_url / token).',
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            return;
        }

        $body     = $this->bacaBodyJson();
        $rawFresh = $body['fresh'] ?? false;
        $fresh    = ($rawFresh === true || $rawFresh === 'true' || $rawFresh === 1 || $rawFresh === '1');
        $action   = $fresh ? 'reset_qr' : 'reconnect';

        $url = $this->tambahCacheBuster($base . '/api/sessions/' . rawurlencode($namaSesi) . '/restart');
        $res = $this->kirimJsonPost($url, $tok, ['fresh' => $fresh], max($timeout, 10));

        if (!$res['ok']) {
            echo json_encode([
                'ok'         => false,
                'http_code'  => (int) ($res['http_code'] ?? 0),
                'action'     => $action,
                'fresh'      => $fresh,
                'session'    => $namaSesi,
                'last_error' => $res['last_error'] ?? null,
                'error'      => $res['error'] ?? 'Gagal menghubungi ulang WA Gateway.',
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            return;
        }

        $data          = $this->ekstrakDataRespons($res['data'] ?? []);
        $respStatus    = trim((string) ($data['live_status'] ?? ($data['status'] ?? '')));
        $respLastError = $this->ekstrakLastError($res['data'] ?? [], $data);

        echo json_encode([
            'ok'         => true,
            'action'     => $action,
            'fresh'      => $fresh,
            'session'    => $namaSesi,
            'status'     => $respStatus !== '' ? $respStatus : 'connecting',
            'last_error' => $respLastError,
            'message'    => $fresh
                ? 'Reset QR dimulai. Menunggu QR baru...'
                : 'Menghubungkan ulang WhatsApp tanpa menghapus kredensial...',
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /* ------------------------------------------------------------------ */

    protected function metodeHttp(): string
    {
        return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    }

    protected function bacaBodyJson(): array
    {
        $raw = @file_get_contents('php://input');
        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        return is_array($_POST ?? null) ? $_POST : [];
    }

    private function bacaKonfigWa(): array
    {
        $cfg = $this->cfg('wa_local.php');
        return [
            'base'    => rtrim(trim((string) ($cfg['base_url'] ?? '')), '/'),
            'token'   => trim((string) ($cfg['token'] ?? '')),
            'session' => trim((string) ($cfg['session'] ?? 'utama')),
            'timeout' => (int) ($cfg['timeout'] ?? 6),
        ];
    }

    private function ekstrakDataRespons(array $raw): array
    {
        if (is_array($raw['data'] ?? null)) {
            return $raw['data'];
        }
        return $raw;
    }

    private function ekstrakLastError(array $raw, array $data): ?string
    {
        $val = $data['last_error'] ?? ($raw['last_error'] ?? null);
        if ($val === null || $val === '') {
            return null;
        }
        return trim((string) $val);
    }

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
     * POST JSON ke WA Gateway tanpa cache apa pun.
     * Tetap men-decode JSON respons walau HTTP >= 400 agar error/last_error terbaca.
     *
     * @return array{ok:bool,data?:array,error?:string,last_error?:?string,http_code?:int}
     */
    private function kirimJsonPost(string $url, string $token, array $payload = [], int $timeout = 10): array
    {
        $body = empty($payload)
            ? '{}'
            : (string) json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $headers = [
            'X-Token: ' . $token,
            'Content-Type: application/json',
            'Accept: application/json',
            'Cache-Control: no-cache, no-store',
            'Pragma: no-cache',
        ];

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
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

        $j = json_decode((string) $raw, true);
        $lastErr = null;
        $msgErr  = null;
        if (is_array($j)) {
            $d = $this->ekstrakDataRespons($j);
            $lastErr = $this->ekstrakLastError($j, $d);
            $rawMsg = $j['error'] ?? ($j['message'] ?? ($d['error'] ?? ($d['message'] ?? null)));
            if ($rawMsg !== null && $rawMsg !== '') {
                $msgErr = trim((string) $rawMsg);
            }
        }

        if ($code === 401) {
            return [
                'ok'         => false,
                'http_code'  => $code,
                'last_error' => $lastErr,
                'error'      => 'Token ditolak (401). Periksa config/*.php di hosting dan token di server lokal.',
            ];
        }
        if ($code >= 400) {
            return [
                'ok'         => false,
                'http_code'  => $code,
                'last_error' => $lastErr,
                'error'      => $msgErr !== null ? $msgErr : ('Layanan membalas HTTP ' . $code),
            ];
        }
        if (!is_array($j)) {
            return [
                'ok'        => false,
                'http_code' => $code,
                'error'     => 'Balasan bukan JSON (HTTP ' . $code . ')',
            ];
        }
        if (array_key_exists('ok', $j) && $j['ok'] === false) {
            return [
                'ok'         => false,
                'http_code'  => $code,
                'data'       => $j,
                'last_error' => $lastErr,
                'error'      => $msgErr !== null ? $msgErr : 'Perintah ditolak oleh WA Gateway.',
            ];
        }

        return ['ok' => true, 'data' => $j, 'http_code' => $code, 'last_error' => $lastErr];
    }

    /**
     * Ambil status sesi lengkap dari GET /api/sessions tanpa cache.
     * Bila status aktual adalah "qr", panggil juga /qr agar QR dan qr_updated_at segar.
     */
    private function ambilStatusSesi(string $base, string $tok, string $namaSesi, int $timeout): array
    {
        $sesiRes = $this->ambilJson($this->tambahCacheBuster($base . '/api/sessions'), $tok, $timeout, false);
        if (!$sesiRes['ok']) {
            return [
                'ok'            => false,
                'session'       => $namaSesi,
                'status'        => '',
                'qr'            => null,
                'qr_updated_at' => null,
                'updated_at'    => null,
                'last_error'    => null,
                'phone'         => null,
                'last_seen_at'  => null,
                'sent_today'    => 0,
                'daily_quota'   => 0,
                'fetched_at'    => date('Y-m-d H:i:s'),
                'error'         => $sesiRes['error'] ?? 'Gagal mengambil status sesi.',
            ];
        }

        $daftar = $sesiRes['data']['data'] ?? [];
        $sesi = null;
        foreach ((array) $daftar as $s) {
            if (is_array($s) && ($s['name'] ?? '') === $namaSesi) {
                $sesi = $s;
                break;
            }
        }
        if ($sesi === null && !empty($daftar[0]) && is_array($daftar[0])) {
            $sesi = $daftar[0];
        }

        $status      = is_array($sesi) ? trim((string) ($sesi['live_status'] ?? ($sesi['status'] ?? ''))) : '';
        $lastError   = is_array($sesi) ? $this->ekstrakLastError($sesi, $sesi) : null;
        $phone       = is_array($sesi) && isset($sesi['phone']) && $sesi['phone'] !== '' ? (string) $sesi['phone'] : null;
        $lastSeenAt  = is_array($sesi) && isset($sesi['last_seen_at']) && $sesi['last_seen_at'] !== '' ? (string) $sesi['last_seen_at'] : null;
        $sentToday   = is_array($sesi) ? (int) ($sesi['sent_today'] ?? 0) : 0;
        $dailyQuota  = is_array($sesi) ? (int) ($sesi['daily_quota'] ?? 0) : 0;
        $qrVal       = null;
        $qrUpdatedAt = null;
        $error       = null;

        if (strtolower($status) === 'qr') {
            $qrRes = $this->ambilQrTerkini($base, $tok, $namaSesi, $timeout);
            if ($qrRes['ok']) {
                if (strtolower($qrRes['status']) === 'qr') {
                    $qrVal       = $qrRes['qr'];
                    $qrUpdatedAt = $qrRes['qr_updated_at'];
                } else {
                    if ($qrRes['status'] !== '') {
                        $status = $qrRes['status'];
                    }
                    $qrVal       = null;
                    $qrUpdatedAt = null;
                }
            } else {
                $error = $qrRes['error'] ?? null;
            }
        }

        if (strtolower($status) !== 'qr') {
            $qrVal       = null;
            $qrUpdatedAt = null;
        }

        return [
            'ok'            => true,
            'session'       => $namaSesi,
            'status'        => $status,
            'qr'            => $qrVal,
            'qr_updated_at' => $qrUpdatedAt,
            'updated_at'    => $qrUpdatedAt,
            'last_error'    => $lastError,
            'phone'         => $phone,
            'last_seen_at'  => $lastSeenAt,
            'sent_today'    => $sentToday,
            'daily_quota'   => $dailyQuota,
            'fetched_at'    => date('Y-m-d H:i:s'),
            'error'         => $error,
        ];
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
