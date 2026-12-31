<?php
require_once __DIR__ . '/../models/Setting.php';
require_once __DIR__ . '/../models/WaPenerimaPejabat.php';

class SettingController
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function index()
    {
        // Cek Login Admin


        $model = new Setting($this->db);
        $all_settings = $model->getAllWASettings();

        $pejabatModel = new WaPenerimaPejabat($this->db);
        $pejabat_tabel_ada = $pejabatModel->tabelTersedia();
        $pejabat_list = $pejabat_tabel_ada ? $pejabatModel->getAll() : [];

        // Catatan: kartu "Monitoring Jaringan" sudah dipindahkan ke halaman
        // Status Layanan (controller=status), jadi query server_monitoring
        // tidak lagi diperlukan di sini.
        
        // --- LOGIKA RIWAYAT BACKUP ---
        $backupDir = SIBER_ROOT . '/backups/';
        $riwayat_backup = [];
        if (is_dir($backupDir)) {
            $files = array_diff(scandir($backupDir), array('.', '..'));
            foreach ($files as $file) {
                if (pathinfo($file, PATHINFO_EXTENSION) === 'sql') {
                    $filePath = $backupDir . $file;
                    $sizeBytes = filesize($filePath);
                    
                    // Format Size
                    if ($sizeBytes >= 1048576) {
                        $sizeStr = number_format($sizeBytes / 1048576, 2) . ' MB';
                    } elseif ($sizeBytes >= 1024) {
                        $sizeStr = number_format($sizeBytes / 1024, 2) . ' KB';
                    } else {
                        $sizeStr = $sizeBytes . ' Bytes';
                    }

                    $riwayat_backup[] = [
                        'nama_file' => $file,
                        'ukuran' => $sizeStr,
                        'tanggal' => date("Y-m-d H:i:s", filemtime($filePath)),
                        'timestamp' => filemtime($filePath)
                    ];
                }
            }
            // Sort by timestamp desc
            usort($riwayat_backup, function($a, $b) {
                return $b['timestamp'] - $a['timestamp'];
            });
        }
        
        require __DIR__ . '/../views/admin/setting/setting.php';
    }

    public function updateAJAX()
    {
        ob_clean();
        header('Content-Type: application/json');

        $json = file_get_contents('php://input');
        $data = json_decode($json, true);

        $key = isset($data['key']) && is_string($data['key']) ? $data['key'] : '';
        if ($key !== '' && preg_match('/^wa_[a-z0-9_]{1,40}$/', $key) && isset($data['status'])) {
            $model = new Setting($this->db);
            $status_str = ($data['status'] === true) ? 'true' : 'false';

            $result = $model->updateByKey($key, $status_str);

            echo json_encode([
                'success' => $result,
                'db_value' => $status_str,
                'key' => $key
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Data tidak lengkap']);
        }
        exit;
    }

    public function updateFolderIdConfig()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $folder_id = isset($_POST['folder_id']) && is_string($_POST['folder_id']) ? trim($_POST['folder_id']) : '';

            // Hanya ID folder Google Drive yang aman (huruf, angka, -, _).
            if (!preg_match('/^[A-Za-z0-9_\-]{1,120}$/', $folder_id)) {
                setFlash('error', 'ID Folder tidak valid. Gunakan huruf, angka, tanda hubung, atau garis bawah.');
                header('Location: ?controller=setting&method=index');
                exit;
            }

            // Simpan ke config/secrets.php (di luar webroot, gitignored) bila ada.
            $secretsFile = dirname(__DIR__) . '/config/secrets.php';
            $configFile = is_file($secretsFile) ? $secretsFile : __DIR__ . '/../config.php';
            if (file_exists($configFile) && is_writable($configFile)) {
                $configContent = file_get_contents($configFile);

                // Jika konstanta GOOGLE_DRIVE_FOLDER_ID sudah ada, replace nilainya
                if (strpos($configContent, "define('GOOGLE_DRIVE_FOLDER_ID'") !== false) {
                    $configContent = preg_replace(
                        "/define\('GOOGLE_DRIVE_FOLDER_ID',\s*'.*?'\);/",
                        "define('GOOGLE_DRIVE_FOLDER_ID', '" . $folder_id . "');",
                        $configContent
                    );
                } else {
                    // Jika belum ada, tambahkan di baris baru setelah GOOGLE_DRIVE_SECRET_KEY
                    $configContent = preg_replace(
                        "/(define\('GOOGLE_DRIVE_SECRET_KEY',\s*'.*?'\);)/",
                        "$1\ndefine('GOOGLE_DRIVE_FOLDER_ID', '" . $folder_id . "');",
                        $configContent
                    );
                }

                file_put_contents($configFile, $configContent);

                setFlash('success', 'ID Folder Google Drive berhasil disimpan!');
                header('Location: ?controller=setting&method=index');
                exit;
            }

            setFlash('error', 'Gagal! File config tidak memiliki izin tulis (writeable).');
            header('Location: ?controller=setting&method=index');
            exit;
        } else {
            header('Location: ?controller=setting&method=index');
        }
        exit;
    }

    public function simpanPejabat()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ?controller=setting&method=index#card-wa-pejabat');
            exit;
        }

        $pejabatModel = new WaPenerimaPejabat($this->db);
        if (!$pejabatModel->tabelTersedia()) {
            setFlash('error', 'Tabel wa_penerima_pejabat belum tersedia. Jalankan file SQL wa_penerima_pejabat.sql terlebih dahulu.');
            header('Location: ?controller=setting&method=index#card-wa-pejabat');
            exit;
        }

        $nama = isset($_POST['nama']) && is_string($_POST['nama']) ? $_POST['nama'] : '';
        $jabatan = isset($_POST['jabatan']) && is_string($_POST['jabatan']) ? $_POST['jabatan'] : null;
        $noWa = isset($_POST['no_wa']) && is_string($_POST['no_wa']) ? $_POST['no_wa'] : '';
        $terimaTerlambat = !empty($_POST['terima_terlambat']);
        $terimaPerizinan = !empty($_POST['terima_perizinan']);

        $hasil = $pejabatModel->create($nama, $jabatan, $noWa, $terimaTerlambat, $terimaPerizinan, true);
        if ($hasil['ok']) {
            setFlash('success', 'Nomor WA pejabat berhasil ditambahkan.');
        } else {
            setFlash('error', $hasil['error'] ?? 'Gagal menambahkan nomor WA pejabat.');
        }

        header('Location: ?controller=setting&method=index#card-wa-pejabat');
        exit;
    }

    public function ubahPejabat()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ?controller=setting&method=index#card-wa-pejabat');
            exit;
        }

        $pejabatModel = new WaPenerimaPejabat($this->db);
        if (!$pejabatModel->tabelTersedia()) {
            setFlash('error', 'Tabel wa_penerima_pejabat belum tersedia. Jalankan file SQL wa_penerima_pejabat.sql terlebih dahulu.');
            header('Location: ?controller=setting&method=index#card-wa-pejabat');
            exit;
        }

        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        $nama = isset($_POST['nama']) && is_string($_POST['nama']) ? $_POST['nama'] : '';
        $jabatan = isset($_POST['jabatan']) && is_string($_POST['jabatan']) ? $_POST['jabatan'] : null;
        $noWa = isset($_POST['no_wa']) && is_string($_POST['no_wa']) ? $_POST['no_wa'] : '';
        $terimaTerlambat = !empty($_POST['terima_terlambat']);
        $terimaPerizinan = !empty($_POST['terima_perizinan']);
        $aktif = !empty($_POST['aktif']);

        if ($id <= 0) {
            setFlash('error', 'ID pejabat tidak valid.');
            header('Location: ?controller=setting&method=index#card-wa-pejabat');
            exit;
        }

        $hasil = $pejabatModel->update($id, $nama, $jabatan, $noWa, $terimaTerlambat, $terimaPerizinan, $aktif);
        if ($hasil['ok']) {
            setFlash('success', 'Data nomor WA pejabat berhasil diperbarui.');
        } else {
            setFlash('error', $hasil['error'] ?? 'Gagal memperbarui data nomor WA pejabat.');
        }

        header('Location: ?controller=setting&method=index#card-wa-pejabat');
        exit;
    }

    public function hapusPejabat()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ?controller=setting&method=index#card-wa-pejabat');
            exit;
        }

        $pejabatModel = new WaPenerimaPejabat($this->db);
        if (!$pejabatModel->tabelTersedia()) {
            setFlash('error', 'Tabel wa_penerima_pejabat belum tersedia. Jalankan file SQL wa_penerima_pejabat.sql terlebih dahulu.');
            header('Location: ?controller=setting&method=index#card-wa-pejabat');
            exit;
        }

        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        if ($id <= 0) {
            setFlash('error', 'ID pejabat tidak valid.');
            header('Location: ?controller=setting&method=index#card-wa-pejabat');
            exit;
        }

        if ($pejabatModel->delete($id)) {
            setFlash('success', 'Nomor WA pejabat berhasil dihapus.');
        } else {
            setFlash('error', 'Gagal menghapus nomor WA pejabat.');
        }

        header('Location: ?controller=setting&method=index#card-wa-pejabat');
        exit;
    }
}
