<?php
/**
 * Uji StatusController kontrol koneksi WA Gateway (waStop, waRestart, waSession)
 * tanpa menyentuh config/wa_local.php, database, kredensial, ataupun folder auth.
 *
 * Jalankan: php tests/status_wa_control_test.php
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
        "%s %-64s harap=%s dapat=%s\n",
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

class TestControlStatusController extends StatusController
{
    private array $mockCfg;
    private string $mockMethod = 'POST';
    private array $mockBody = [];

    public function __construct(array $mockCfg)
    {
        parent::__construct(null);
        $this->mockCfg = $mockCfg;
    }

    public function setRequest(string $method, array $body = []): void
    {
        $this->mockMethod = strtoupper($method);
        $this->mockBody = $body;
    }

    protected function cfg(string $berkas): array
    {
        if ($berkas === 'wa_local.php') {
            return $this->mockCfg;
        }
        return [];
    }

    protected function metodeHttp(): string
    {
        return $this->mockMethod;
    }

    protected function bacaBodyJson(): array
    {
        return $this->mockBody;
    }

    public function callJsonMethod(string $method): array
    {
        ob_start();
        $this->$method();
        $raw = (string) ob_get_clean();
        $json = json_decode($raw, true);
        if (!is_array($json)) {
            throw new RuntimeException("Output $method() bukan JSON valid: $raw");
        }
        return $json;
    }
}

class GuardPdoControl
{
    public bool $touched = false;

    public function __call(string $name, array $args)
    {
        $this->touched = true;
        throw new RuntimeException("PDO tidak boleh disentuh untuk status/waSession (dipanggil: $name)");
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

$tmpDir = __DIR__ . '/.tmp_status_wa_control_test_' . getmypid();
mkdir($tmpDir, 0700, true);
$stateFile = $tmpDir . '/state.json';
$logFile   = $tmpDir . '/requests.jsonl';
$router    = $tmpDir . '/router.php';

$routerCode = <<<'PHP'
<?php
$stateFile = getenv('MOCK_STATE_FILE');
$logFile   = getenv('MOCK_LOG_FILE');
$state     = json_decode((string) file_get_contents($stateFile), true);
if (!is_array($state)) {
    $state = [];
}

$method  = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$uri     = $_SERVER['REQUEST_URI'] ?? '';
$path    = parse_url($uri, PHP_URL_PATH);
$rawBody = (string) file_get_contents('php://input');
$body    = json_decode($rawBody, true);

$headers = [];
foreach ($_SERVER as $k => $v) {
    if (strpos($k, 'HTTP_') === 0) {
        $name = strtolower(str_replace('_', '-', substr($k, 5)));
        $headers[$name] = $v;
    }
}
if (isset($_SERVER['CONTENT_TYPE'])) {
    $headers['content-type'] = $_SERVER['CONTENT_TYPE'];
}

file_put_contents($logFile, json_encode([
    'method'  => $method,
    'uri'     => $uri,
    'path'    => $path,
    'query'   => $_GET,
    'headers' => $headers,
    'body'    => $rawBody,
    'json'    => $body,
]) . "\n", FILE_APPEND);

header('Content-Type: application/json; charset=utf-8');

if (($headers['x-token'] ?? '') !== 'token-uji-rahasia') {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($path === '/api/sessions' && $method === 'GET') {
    echo json_encode([
        'ok'   => true,
        'data' => [
            [
                'name'         => 'utama',
                'live_status'  => $state['session_status'] ?? 'connected',
                'status'       => $state['session_status'] ?? 'connected',
                'phone'        => $state['phone'] ?? '628123456789',
                'last_seen_at' => $state['last_seen_at'] ?? '2026-12-29 14:40:00',
                'sent_today'   => 12,
                'daily_quota'  => 500,
                'last_error'   => $state['last_error'] ?? null,
            ],
        ],
    ]);
    exit;
}

if ($path === '/api/sessions/utama/qr' && $method === 'GET') {
    echo json_encode([
        'ok'   => true,
        'data' => [
            'status'        => $state['qr_status'] ?? 'qr',
            'qr'            => $state['qr'] ?? null,
            'qr_updated_at' => $state['qr_updated_at'] ?? null,
            'updated_at'    => $state['qr_updated_at'] ?? null,
        ],
    ]);
    exit;
}

if ($path === '/api/sessions/utama/stop' && $method === 'POST') {
    if (!empty($state['stop_http_code'])) {
        http_response_code((int) $state['stop_http_code']);
        echo json_encode(['ok' => false, 'error' => 'Not Found']);
        exit;
    }
    $state['session_status'] = 'disconnected';
    $state['qr_status']      = 'disconnected';
    $state['qr']             = null;
    file_put_contents($stateFile, json_encode($state));
    echo json_encode([
        'ok'     => true,
        'status' => 'disconnected',
    ]);
    exit;
}

if ($path === '/api/sessions/utama/restart' && $method === 'POST') {
    $fresh = is_array($body) && ($body['fresh'] ?? false) === true;
    $state['session_status'] = 'connecting';
    $state['qr_status']      = 'qr';
    if ($fresh) {
        $state['qr']            = 'data:image/png;base64,QR_BARU_RESET';
        $state['qr_updated_at'] = '2026-12-29T14:50:00+07:00';
    }
    file_put_contents($stateFile, json_encode($state));
    echo json_encode([
        'ok'     => true,
        'fresh'  => $fresh,
        'status' => 'connecting',
    ]);
    exit;
}

if ($path === '/api/sessions/utama/logout') {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'LOGOUT DILARANG DIPANGGIL']);
    exit;
}

http_response_code(404);
echo json_encode(['ok' => false, 'error' => 'Unknown endpoint']);
PHP;

file_put_contents($router, $routerCode);
file_put_contents($stateFile, json_encode([]));
file_put_contents($logFile, '');

$env = array_merge($_ENV, [
    'MOCK_STATE_FILE' => $stateFile,
    'MOCK_LOG_FILE'   => $logFile,
]);
$cmd = sprintf('%s -S 127.0.0.1:%d %s', escapeshellarg(PHP_BINARY), (int) $port, escapeshellarg($router));
$proc = proc_open($cmd, [
    0 => ['pipe', 'r'],
    1 => ['file', $tmpDir . '/stdout.log', 'a'],
    2 => ['file', $tmpDir . '/stderr.log', 'a'],
], $pipes, null, $env);

$ready = false;
for ($i = 0; $i < 40; $i++) {
    $conn = @fsockopen('127.0.0.1', (int) $port, $e1, $e2, 0.1);
    if ($conn) {
        fclose($conn);
        $ready = true;
        break;
    }
    usleep(50000);
}
if (!$ready) {
    if (is_resource($proc)) {
        proc_terminate($proc);
        proc_close($proc);
    }
    rrmdir($tmpDir);
    fwrite(STDERR, "Mock server gagal menyala.\n");
    exit(1);
}

$setState = static function (array $state) use ($stateFile): void {
    file_put_contents($stateFile, json_encode($state));
};

$readRequests = static function () use ($logFile): array {
    $lines = array_filter(explode("\n", (string) file_get_contents($logFile)));
    return array_values(array_map(static function (string $line): array {
        return (array) json_decode($line, true);
    }, $lines));
};

$tempCacheBefore = glob(sys_get_temp_dir() . '/siber_status_*.json') ?: [];

try {
    $ctrl = new TestControlStatusController([
        'base_url' => $baseUrl,
        'token'    => 'token-uji-rahasia',
        'session'  => 'utama',
        'timeout'  => 5,
    ]);

    // 1. waStop sukses -> status menjadi disconnected tanpa memanggil /logout
    $setState([
        'session_status' => 'connected',
        'qr_status'      => 'connected',
        'last_error'     => null,
    ]);
    $ctrl->setRequest('POST', []);
    $stopRes = $ctrl->callJsonMethod('waStop');
    cek('waStop ok', true, $stopRes['ok'] ?? null);
    cek('waStop status disconnected', 'disconnected', $stopRes['status'] ?? null);
    cek('waStop action stop', 'stop', $stopRes['action'] ?? null);

    $afterStop = $ctrl->callJsonMethod('waSession');
    cek('waSession setelah stop ok', true, $afterStop['ok'] ?? null);
    cek('waSession setelah stop disconnected', 'disconnected', $afterStop['status'] ?? null);
    cek('waSession setelah stop qr null', null, $afterStop['qr'] ?? null);

    // 2. waStop saat engine belum punya /stop (HTTP 404)
    $setState([
        'session_status' => 'connected',
        'stop_http_code' => 404,
    ]);
    $ctrl->setRequest('POST', []);
    $stop404 = $ctrl->callJsonMethod('waStop');
    cek('waStop 404 ok false', false, $stop404['ok'] ?? null);
    cek('waStop 404 unsupported true', true, $stop404['unsupported'] ?? null);
    cek('waStop 404 http_code 404', 404, $stop404['http_code'] ?? null);

    // 3. waRestart fresh=false -> connecting lalu qr
    $setState([
        'session_status' => 'disconnected',
        'qr_status'      => 'qr',
        'qr'             => 'data:image/png;base64,QR_LAMA',
        'qr_updated_at'  => '2026-12-29T14:40:00+07:00',
        'last_error'     => 'Koneksi sempat putus',
    ]);
    $ctrl->setRequest('POST', ['fresh' => false]);
    $reconnRes = $ctrl->callJsonMethod('waRestart');
    cek('waRestart(fresh=false) ok', true, $reconnRes['ok'] ?? null);
    cek('waRestart(fresh=false) fresh false', false, $reconnRes['fresh'] ?? null);
    cek('waRestart(fresh=false) status connecting', 'connecting', $reconnRes['status'] ?? null);

    $connecting = $ctrl->callJsonMethod('waSession');
    cek('waSession saat connecting status', 'connecting', $connecting['status'] ?? null);
    cek('waSession meneruskan last_error', 'Koneksi sempat putus', $connecting['last_error'] ?? null);
    cek('waSession saat connecting qr null', null, $connecting['qr'] ?? null);

    // Simulasi engine pindah ke status qr
    $setState([
        'session_status' => 'qr',
        'qr_status'      => 'qr',
        'qr'             => 'data:image/png;base64,QR_LAMA',
        'qr_updated_at'  => '2026-12-29T14:45:00+07:00',
    ]);
    $qrAfterReconn = $ctrl->callJsonMethod('waSession');
    cek('waSession setelah reconnect -> qr', 'qr', $qrAfterReconn['status'] ?? null);
    cek('waSession qr tersedia', 'data:image/png;base64,QR_LAMA', $qrAfterReconn['qr'] ?? null);

    // 4. waRestart fresh=true -> QR baru dengan qr_updated_at baru
    $ctrl->setRequest('POST', ['fresh' => true]);
    $resetRes = $ctrl->callJsonMethod('waRestart');
    cek('waRestart(fresh=true) ok', true, $resetRes['ok'] ?? null);
    cek('waRestart(fresh=true) fresh true', true, $resetRes['fresh'] ?? null);
    cek('waRestart(fresh=true) action reset_qr', 'reset_qr', $resetRes['action'] ?? null);

    $setState([
        'session_status' => 'qr',
        'qr_status'      => 'qr',
        'qr'             => 'data:image/png;base64,QR_BARU_RESET',
        'qr_updated_at'  => '2026-12-29T14:50:00+07:00',
    ]);
    $qrAfterReset = $ctrl->callJsonMethod('waSession');
    cek('Reset QR menghasilkan QR baru', 'data:image/png;base64,QR_BARU_RESET', $qrAfterReset['qr'] ?? null);
    cek('Reset QR qr_updated_at baru', '2026-12-29T14:50:00+07:00', $qrAfterReset['qr_updated_at'] ?? null);

    // 5. Simulasi scan QR -> connected dan logged_out mengosongkan qr
    $setState([
        'session_status' => 'connected',
        'qr_status'      => 'connected',
        'qr'             => 'data:image/png;base64,STALE_QR',
        'qr_updated_at'  => '2026-12-29T14:50:00+07:00',
    ]);
    $connected = $ctrl->callJsonMethod('waSession');
    cek('Scan QR -> connected', 'connected', $connected['status'] ?? null);
    cek('Scan QR -> qr null', null, $connected['qr'] ?? null);

    $setState([
        'session_status' => 'logged_out',
        'qr_status'      => 'logged_out',
        'qr'             => 'data:image/png;base64,STALE_QR',
    ]);
    $loggedOut = $ctrl->callJsonMethod('waSession');
    cek('logged_out status', 'logged_out', $loggedOut['status'] ?? null);
    cek('logged_out -> qr null', null, $loggedOut['qr'] ?? null);

    // 6. Tolak metode GET pada waStop dan waRestart
    $ctrl->setRequest('GET', []);
    $stopGet = $ctrl->callJsonMethod('waStop');
    cek('waStop tolak GET', false, $stopGet['ok'] ?? null);
    $restartGet = $ctrl->callJsonMethod('waRestart');
    cek('waRestart tolak GET', false, $restartGet['ok'] ?? null);

    // 7. Pastikan request ke mock mematuhi kontrak (header, cache buster, body, tanpa /logout)
    $reqs = $readRequests();
    $paths = array_column($reqs, 'path');
    cek('Tidak pernah memanggil /logout', false, in_array('/api/sessions/utama/logout', $paths, true));

    $stopReqs = array_values(array_filter($reqs, static fn ($r) => $r['path'] === '/api/sessions/utama/stop'));
    cek('Header X-Token pada stop', 'token-uji-rahasia', $stopReqs[0]['headers']['x-token'] ?? null);
    cek('Header Content-Type JSON pada stop', 'application/json', $stopReqs[0]['headers']['content-type'] ?? null);
    cek('Header Cache-Control no-cache, no-store pada stop', 'no-cache, no-store', $stopReqs[0]['headers']['cache-control'] ?? null);
    cek('Cache buster _ ada pada stop', true, ctype_digit((string) ($stopReqs[0]['query']['_'] ?? '')));
    cek('Body stop {}', '{}', $stopReqs[0]['body'] ?? null);

    $restartReqs = array_values(array_filter($reqs, static fn ($r) => $r['path'] === '/api/sessions/utama/restart'));
    cek('Restart pertama fresh=false', false, $restartReqs[0]['json']['fresh'] ?? null);
    cek('Restart kedua fresh=true', true, $restartReqs[1]['json']['fresh'] ?? null);
    cek('Cache buster _ ada pada restart', true, ctype_digit((string) ($restartReqs[0]['query']['_'] ?? '')));

    // 8. activityLogCatat melewati status/waSession
    $guardPdo = new GuardPdoControl();
    activityLogCatat($guardPdo, 'status', 'waSession');
    cek('activityLogCatat skip status/waSession', false, $guardPdo->touched);

    // 9. Tidak ada file cache baru di temp dir
    $tempCacheAfter = glob(sys_get_temp_dir() . '/siber_status_*.json') ?: [];
    cek('Tidak ada file cache baru di temp dir', count($tempCacheBefore), count($tempCacheAfter));
} finally {
    if (is_resource($proc)) {
        proc_terminate($proc);
        proc_close($proc);
    }
    rrmdir($tmpDir);
}

echo $gagal === 0 ? "\nSEMUA CEK KONTROL WA LULUS\n" : "\n$gagal CEK GAGAL\n";
exit($gagal === 0 ? 0 : 1);
