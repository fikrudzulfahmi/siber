<?php
/**
 * Uji StatusController QR anti-cache & polling tanpa menyentuh config/wa_local.php,
 * database, kredensial, ataupun folder auth WhatsApp.
 *
 * Jalankan: php tests/status_qr_test.php
 */

if (!defined('SIBER_ROOT')) {
    define('SIBER_ROOT', dirname(__DIR__));
}

require_once __DIR__ . '/../app/controllers/StatusController.php';
require_once __DIR__ . '/../app/helpers/ActivityLogHelper.php';

$gagal = 0;

function cek(string $label, $harapan, $dapat): void
{
    global $gagal;
    $ok = $harapan === $dapat;
    if (!$ok) {
        $gagal++;
    }
    printf(
        "%s %-62s harap=%s dapat=%s\n",
        $ok ? 'OK   ' : 'GAGAL',
        $label,
        var_export($harapan, true),
        var_export($dapat, true)
    );
}

function rrmdir(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    $items = scandir($dir);
    if ($items === false) {
        return;
    }
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $path = $dir . '/' . $item;
        if (is_dir($path)) {
            rrmdir($path);
        } else {
            @unlink($path);
        }
    }
    @rmdir($dir);
}

/**
 * Subclass uji yang menunjuk konfigurasi WA lokal ke server mock.
 */
class TestStatusController extends StatusController
{
    private array $mockCfg;

    public function __construct(array $mockCfg)
    {
        parent::__construct(null);
        $this->mockCfg = $mockCfg;
    }

    protected function cfg(string $berkas): array
    {
        if ($berkas === 'wa_local.php') {
            return $this->mockCfg;
        }
        return [];
    }

    public function callQrJson(): array
    {
        ob_start();
        $this->qr();
        $raw = (string) ob_get_clean();
        $json = json_decode($raw, true);
        if (!is_array($json)) {
            throw new RuntimeException('Output qr() bukan JSON valid: ' . $raw);
        }
        return $json;
    }

    public function callAmbilWa(): array
    {
        $ref = new ReflectionMethod(StatusController::class, 'ambilWa');
        return $ref->invoke($this);
    }
}

class GuardPdo
{
    public bool $touched = false;

    public function __call(string $name, array $args)
    {
        $this->touched = true;
        throw new RuntimeException("PDO tidak boleh disentuh untuk status/qr (dipanggil: $name)");
    }
}

// Cari port kosong lokal
$sock = @stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
if ($sock === false) {
    fwrite(STDERR, "Gagal membuka socket uji: $errstr\n");
    exit(1);
}
$addr = stream_socket_get_name($sock, false);
fclose($sock);
[, $port] = explode(':', $addr);
$baseUrl = "http://127.0.0.1:$port";

$tmpDir = __DIR__ . '/.tmp_status_qr_test_' . getmypid();
mkdir($tmpDir, 0700, true);
$stateFile = $tmpDir . '/state.json';
$logFile   = $tmpDir . '/requests.jsonl';
$router    = $tmpDir . '/router.php';

$routerCode = <<<'PHP'
<?php
$stateFile = getenv('MOCK_STATE_FILE');
$logFile   = getenv('MOCK_LOG_FILE');
$state     = json_decode((string) file_get_contents($stateFile), true);
$uri       = $_SERVER['REQUEST_URI'] ?? '';
$path      = parse_url($uri, PHP_URL_PATH);

$headers = [];
foreach ($_SERVER as $k => $v) {
    if (strpos($k, 'HTTP_') === 0) {
        $name = strtolower(str_replace('_', '-', substr($k, 5)));
        $headers[$name] = $v;
    }
}

file_put_contents($logFile, json_encode([
    'uri'     => $uri,
    'path'    => $path,
    'query'   => $_GET,
    'headers' => $headers,
]) . "\n", FILE_APPEND);

header('Content-Type: application/json; charset=utf-8');

if (($headers['x-token'] ?? '') !== 'token-uji-rahasia') {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($path === '/api/sessions') {
    echo json_encode([
        'ok'   => true,
        'data' => [
            [
                'name'        => 'utama',
                'live_status' => $state['session_status'] ?? 'qr',
                'status'      => $state['session_status'] ?? 'qr',
            ],
        ],
    ]);
    exit;
}

if ($path === '/api/sessions/utama/qr') {
    if (!empty($state['qr_http_code'])) {
        http_response_code((int) $state['qr_http_code']);
        echo json_encode(['ok' => false, 'error' => 'Not found']);
        exit;
    }
    echo json_encode([
        'ok'   => true,
        'data' => [
            'status'     => $state['qr_status'] ?? 'qr',
            'qr'         => $state['qr'] ?? null,
            'updated_at' => $state['updated_at'] ?? null,
        ],
    ]);
    exit;
}

if ($path === '/api/messages' || $path === '/api/logs') {
    echo json_encode(['ok' => true, 'data' => []]);
    exit;
}

http_response_code(404);
echo json_encode(['ok' => false, 'error' => 'Unknown route']);
PHP;

file_put_contents($router, $routerCode);
file_put_contents($logFile, '');

$env = array_merge($_ENV, [
    'MOCK_STATE_FILE' => $stateFile,
    'MOCK_LOG_FILE'   => $logFile,
]);
$descriptors = [
    0 => ['pipe', 'r'],
    1 => ['file', $tmpDir . '/server.out', 'w'],
    2 => ['file', $tmpDir . '/server.err', 'w'],
];
$proc = proc_open(
    [PHP_BINARY, '-S', "127.0.0.1:$port", $router],
    $descriptors,
    $pipes,
    $tmpDir,
    $env
);

if (!is_resource($proc)) {
    rrmdir($tmpDir);
    fwrite(STDERR, "Gagal menjalankan mock server PHP.\n");
    exit(1);
}

$setState = static function (array $s) use ($stateFile): void {
    file_put_contents($stateFile, json_encode($s));
};
$readRequests = static function () use ($logFile): array {
    $lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!is_array($lines)) {
        return [];
    }
    return array_map(static fn($l) => json_decode($l, true), $lines);
};

try {
    // Tunggu server mock siap
    $ready = false;
    for ($i = 0; $i < 40; $i++) {
        $fp = @fsockopen('127.0.0.1', (int) $port, $e1, $e2, 0.1);
        if ($fp !== false) {
            fclose($fp);
            $ready = true;
            break;
        }
        usleep(50000);
    }
    if (!$ready) {
        throw new RuntimeException('Mock server tidak siap tepat waktu.');
    }

    $ctrl = new TestStatusController([
        'base_url' => $baseUrl,
        'token'    => 'token-uji-rahasia',
        'session'  => 'utama',
        'timeout'  => 5,
    ]);

    // 1. QR pertama
    $setState([
        'session_status' => 'qr',
        'qr_status'      => 'qr',
        'qr'             => 'data:image/png;base64,QR_V1',
        'updated_at'     => '2026-12-29T10:00:01+07:00',
    ]);
    $r1 = $ctrl->callQrJson();
    cek('QR v1 ok', true, $r1['ok'] ?? null);
    cek('QR v1 status', 'qr', $r1['status'] ?? null);
    cek('QR v1 payload', 'data:image/png;base64,QR_V1', $r1['qr'] ?? null);
    cek('QR v1 qr_updated_at', '2026-12-29T10:00:01+07:00', $r1['qr_updated_at'] ?? null);

    // 2. QR berubah segera (< 1 detik) — tidak boleh ter-cache
    $setState([
        'session_status' => 'qr',
        'qr_status'      => 'qr',
        'qr'             => 'data:image/png;base64,QR_V2',
        'updated_at'     => '2026-12-29T10:00:02+07:00',
    ]);
    $r2 = $ctrl->callQrJson();
    cek('QR v2 tidak ter-cache', 'data:image/png;base64,QR_V2', $r2['qr'] ?? null);
    cek('QR v2 qr_updated_at baru', '2026-12-29T10:00:02+07:00', $r2['qr_updated_at'] ?? null);

    // 3. Periksa request ke mock: cache buster _=<ms>, X-Token, Cache-Control anti-cache
    $reqs = $readRequests();
    cek('Jumlah request ke mock setelah 2 call qr()', 2, count($reqs));
    $q1 = $reqs[0]['query']['_'] ?? '';
    $q2 = $reqs[1]['query']['_'] ?? '';
    cek('Cache buster _ ada & numerik (req 1)', true, ctype_digit((string) $q1) && strlen((string) $q1) >= 12);
    cek('Cache buster _ ada & numerik (req 2)', true, ctype_digit((string) $q2) && strlen((string) $q2) >= 12);
    cek('Header X-Token terkirim', 'token-uji-rahasia', $reqs[0]['headers']['x-token'] ?? null);
    cek('Header Cache-Control no-cache, no-store', 'no-cache, no-store', $reqs[0]['headers']['cache-control'] ?? null);
    cek('Header Pragma no-cache', 'no-cache', $reqs[0]['headers']['pragma'] ?? null);

    // 4. Status selain qr harus selalu mengosongkan qr
    foreach (['connected', 'disconnected', 'timedOut', 'logged_out'] as $st) {
        $setState([
            'session_status' => $st,
            'qr_status'      => $st,
            'qr'             => 'data:image/png;base64,QR_LAMA_HARUS_KOSONG',
            'updated_at'     => '2026-12-29T10:00:10+07:00',
        ]);
        $rs = $ctrl->callQrJson();
        cek("Status $st -> qr null", null, array_key_exists('qr', $rs) ? $rs['qr'] : 'MISSING_KEY');
        cek("Status $st -> status sesuai", $st, $rs['status'] ?? null);
    }

    // 5. Fallback /api/sessions saat /qr mengembalikan HTTP 404
    $setState([
        'session_status' => 'connected',
        'qr_http_code'   => 404,
    ]);
    $r404 = $ctrl->callQrJson();
    cek('QR HTTP 404 fallback /api/sessions ok', true, $r404['ok'] ?? null);
    cek('QR HTTP 404 fallback status connected', 'connected', $r404['status'] ?? null);
    cek('QR HTTP 404 fallback qr null', null, array_key_exists('qr', $r404) ? $r404['qr'] : 'MISSING_KEY');

    // 6. ambilWa() juga tidak memakai cache untuk /api/sessions dan /qr
    $setState([
        'session_status' => 'qr',
        'qr_status'      => 'qr',
        'qr'             => 'data:image/png;base64,QR_AMBILWA_V1',
        'updated_at'     => '2026-12-29T10:00:20+07:00',
    ]);
    $w1 = $ctrl->callAmbilWa();
    cek('ambilWa v1 qr', 'data:image/png;base64,QR_AMBILWA_V1', $w1['qr'] ?? null);
    cek('ambilWa v1 qr_updated_at', '2026-12-29T10:00:20+07:00', $w1['qr_updated_at'] ?? null);

    $setState([
        'session_status' => 'qr',
        'qr_status'      => 'qr',
        'qr'             => 'data:image/png;base64,QR_AMBILWA_V2',
        'updated_at'     => '2026-12-29T10:00:21+07:00',
    ]);
    $w2 = $ctrl->callAmbilWa();
    cek('ambilWa v2 qr segar', 'data:image/png;base64,QR_AMBILWA_V2', $w2['qr'] ?? null);
    cek('ambilWa v2 qr_updated_at segar', '2026-12-29T10:00:21+07:00', $w2['qr_updated_at'] ?? null);

    // 7. ambilWa() saat /api/sessions masih 'qr' namun /qr sudah 'connected'
    $setState([
        'session_status' => 'qr',
        'qr_status'      => 'connected',
        'qr'             => 'data:image/png;base64,STALE_QR',
        'updated_at'     => '2026-12-29T10:00:22+07:00',
    ]);
    $w3 = $ctrl->callAmbilWa();
    cek('ambilWa sinkron connected -> qr null', null, array_key_exists('qr', $w3) ? $w3['qr'] : 'MISSING_KEY');
    cek('ambilWa sinkron live_status connected', 'connected', $w3['sesi']['live_status'] ?? null);

    // 8. activityLogCatat() melewati status/qr
    $guardPdo = new GuardPdo();
    activityLogCatat($guardPdo, 'status', 'qr');
    cek('activityLogCatat skip status/qr', false, $guardPdo->touched);
} finally {
    if (is_resource($proc)) {
        proc_terminate($proc);
        proc_close($proc);
    }
    rrmdir($tmpDir);
}

echo $gagal === 0 ? "\nSEMUA CEK QR LULUS\n" : "\n$gagal CEK GAGAL\n";
exit($gagal === 0 ? 0 : 1);
