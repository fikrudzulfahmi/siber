<?php
require_once __DIR__ . '/../helpers/LevelHelper.php';
require_once 'BaseController.php';

class AdminRaporController extends BaseController
{
    protected $db; // Mengikuti BaseController
    private $raporModel;

    public function __construct($pdo)
    {
        parent::__construct($pdo); // ⛑️ Menjalankan authGuard dari BaseController
        $this->db = $pdo;
        require_once __DIR__ . '/../models/Rapor.php';
        $this->raporModel = new Rapor($pdo);

        // Tambahan Proteksi: Hanya level 1 (Admin) yang boleh masuk
        if (!isAnyLevel($_SESSION['user']['level'], [1])) {
            setFlash('danger', 'Anda tidak memiliki akses ke halaman ini.');
            header("Location: index.php?controller=dashboard&method=index");
            exit;
        }
    }

    // Alias untuk menangani default method router Anda
    public function login()
    {
        $this->index();
    }

    public function index()
    {
        // Ambil data tahun pelajaran untuk dropdown
        $tahun_pelajaran = $this->db->query("SELECT * FROM tahun_pelajaran ORDER BY id_tahun_pelajaran DESC")->fetchAll(PDO::FETCH_ASSOC);
        $settings = $this->raporModel->getAllSettings();

        require __DIR__ . '/../views/admin/rapor/rapor_setting.php';
    }

    public function store()
    {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $data = [
                'id_tahun_pelajaran' => $_POST['id_tahun'],
                'jenis_rapor' => $_POST['jenis_rapor'],
                'tgl_pembagian' => $_POST['tgl_pembagian'],
                'is_kenaikan' => isset($_POST['is_kenaikan']) ? 1 : 0,
                'kertas_rapor' => in_array($_POST['kertas_rapor'] ?? '', ['A4', 'F4'], true) ? $_POST['kertas_rapor'] : 'A4',
                'kertas_peringkat' => in_array($_POST['kertas_peringkat'] ?? '', ['A4', 'F4'], true) ? $_POST['kertas_peringkat'] : 'A4',
            ];

            $this->raporModel->createSetting($data);
            setFlash('success', 'Setting rapor berhasil ditambahkan.');

            // Perbaikan: Redirect konsisten dengan method=index dan huruf kecil
            header("Location: index.php?controller=adminRapor&method=index");
        }
    }

    // Menampilkan halaman yang sama tetapi melempar data edit_setting
    public function edit()
    {
        if (isset($_GET['id'])) {
            $id = $_GET['id'];

            // Asumsi nama method fetch data Anda di model sama dengan yang di method index()
            $tahun_pelajaran = $this->db->query("SELECT * FROM tahun_pelajaran ORDER BY id_tahun_pelajaran DESC")->fetchAll(PDO::FETCH_ASSOC);
            $settings = $this->raporModel->getAllSettings();

            // Ambil data 1 setting spesifik yang mau diedit
            $edit_setting = $this->raporModel->getSettingById($id);

            // Load file view yang sama seperti method index
            require '../app/views/admin/rapor/rapor_setting.php'; // (Sesuaikan path view Anda)
        }
    }

    // Mengeksekusi perubahan dari database
    public function update()
    {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $id = $_POST['id_rapor'];
            $data = [
                'id_tahun_pelajaran' => $_POST['id_tahun'],
                'jenis_rapor' => $_POST['jenis_rapor'],
                'tgl_pembagian' => $_POST['tgl_pembagian'],
                'is_kenaikan' => isset($_POST['is_kenaikan']) ? 1 : 0,
                'kertas_rapor' => in_array($_POST['kertas_rapor'] ?? '', ['A4', 'F4'], true) ? $_POST['kertas_rapor'] : 'A4',
                'kertas_peringkat' => in_array($_POST['kertas_peringkat'] ?? '', ['A4', 'F4'], true) ? $_POST['kertas_peringkat'] : 'A4',
            ];

            $this->raporModel->updateSetting($id, $data);
            setFlash('success', 'Setting rapor berhasil diperbarui.');

            header("Location: index.php?controller=adminRapor&method=index");
            exit;
        }
    }

    public function activate()
    {
        if (isset($_GET['id'])) {
            $id = $_GET['id'];
            $this->raporModel->activateSetting($id);
            setFlash('success', 'Periode rapor berhasil diaktifkan.');
        }
        header("Location: index.php?controller=adminRapor&method=index");
    }

    public function lock()
    {
        if (isset($_GET['id']) && isset($_GET['status'])) {
            $id = $_GET['id'];
            $status = $_GET['status']; // 1 untuk lock, 0 untuk unlock
            $this->raporModel->toggleLock($id, $status);

            $pesan = ($status == 1) ? 'Input rapor berhasil dikunci.' : 'Input rapor berhasil dibuka.';
            setFlash('success', $pesan);
        }
        header("Location: index.php?controller=adminRapor&method=index");
    }

    public function cloneSetting()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?controller=adminRapor&method=index");
            exit;
        }

        $id_tahun_asal = (int) ($_POST['id_tahun_asal'] ?? 0);
        $id_tahun_tujuan = (int) ($_POST['id_tahun_tujuan'] ?? 0);

        if ($id_tahun_asal <= 0 || $id_tahun_tujuan <= 0 || $id_tahun_asal === $id_tahun_tujuan) {
            setFlash('danger', 'Pilih tahun pelajaran asal dan tujuan yang berbeda.');
            header("Location: index.php?controller=adminRapor&method=index");
            exit;
        }

        require_once __DIR__ . '/../models/CloneTahunModel.php';
        $cloneModel = new CloneTahunModel($this->db);
        $hasil = $cloneModel->cloneSettingRapor($id_tahun_asal, $id_tahun_tujuan);

        setFlash(
            $hasil['berhasil'] > 0 ? 'success' : 'warning',
            "Cloning Setting Rapor selesai: {$hasil['berhasil']} ditambahkan (non-aktif & terkunci), {$hasil['dilewati']} dilewati (sudah ada). Silakan sesuaikan tanggal pembagian sebelum diaktifkan."
        );
        header("Location: index.php?controller=adminRapor&method=index");
        exit;
    }
}
