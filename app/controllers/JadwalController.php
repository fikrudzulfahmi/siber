<?php
require_once __DIR__ . '/../helpers/LevelHelper.php';
require_once 'BaseController.php';
require_once __DIR__ . '/../models/JadwalModel.php'; // Pastikan nama file model sesuai

class JadwalController extends BaseController // Pastikan extends BaseController jika pakai $this->db atau setFlash
{
    private $model;

    public function __construct($pdo)
    {
        parent::__construct($pdo);

        $this->model = new JadwalModel($pdo);
    }

   public function index()
{
    date_default_timezone_set('Asia/Jakarta');

    $mode = (($_GET['mode'] ?? 'kelas') === 'guru') ? 'guru' : 'kelas';
    $tanggalInput = trim((string) ($_GET['tanggal'] ?? ''));
    $tanggal = date('Y-m-d');
    if ($tanggalInput !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalInput)) {
        $dt = DateTime::createFromFormat('Y-m-d', $tanggalInput);
        if ($dt && $dt->format('Y-m-d') === $tanggalInput) {
            $tanggal = $tanggalInput;
        }
    }
    $tanggalIndo = formatTanggalIndo($tanggal, false, true);

    // 1. Ganti getAllKelas() jadi getKelas() sesuai nama fungsi Anda
    $kelasList = $this->model->getKelas(); 

    if (empty($kelasList)) {
        die("Data kelas kosong.");
    }

    $id_kelas = $_GET['id_kelas'] ?? $kelasList[0]['id_kelas'];

    // 2. AMBIL TAHUN AKTIF
    $tahun_aktif = $this->model->getActiveTahunPelajaran();
    $id_tahun    = $tahun_aktif['id_tahun_pelajaran'];

    // 3. Ambil data sesuai mode tampilan
    if ($mode === 'guru') {
        $guruMasukData = $this->model->getGuruMasukHarian($tanggal, $id_tahun);
        $jadwal = [];
    } else {
        $jadwal = $this->model->getJadwalByKelas($id_kelas, $id_tahun);
        $guruMasukData = null;
    }

    require_once __DIR__ . '/../models/CloneTahunModel.php';
    $cloneModel = new CloneTahunModel($this->db);
    $tahun_list = $cloneModel->getSemuaTahun();

    require __DIR__ . '/../views/admin/jadwal/index.php';
}

    public function cloneJadwal()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?controller=jadwal&method=index');
            exit;
        }

        if (isLevel($_SESSION['user']['level'], 7)) {
            setFlash('danger', 'Anda tidak memiliki akses untuk melakukan cloning jadwal.');
            header('Location: index.php?controller=jadwal&method=index');
            exit;
        }

        $id_tahun_asal = (int) ($_POST['id_tahun_asal'] ?? 0);
        $id_tahun_tujuan = (int) ($_POST['id_tahun_tujuan'] ?? 0);
        $cakupan = $_POST['cakupan'] ?? 'kelas';
        $id_kelas = isset($_POST['id_kelas']) ? (int) $_POST['id_kelas'] : 0;

        $redirect = 'index.php?controller=jadwal&method=index' . ($id_kelas > 0 ? '&id_kelas=' . $id_kelas : '');

        if ($id_tahun_asal <= 0 || $id_tahun_tujuan <= 0 || $id_tahun_asal === $id_tahun_tujuan) {
            setFlash('danger', 'Pilih tahun pelajaran asal dan tujuan yang berbeda.');
            header('Location: ' . $redirect);
            exit;
        }

        $filterKelas = ($cakupan === 'semua') ? null : ($id_kelas > 0 ? $id_kelas : null);

        require_once __DIR__ . '/../models/CloneTahunModel.php';
        $cloneModel = new CloneTahunModel($this->db);
        $hasil = $cloneModel->cloneJadwal($id_tahun_asal, $id_tahun_tujuan, $filterKelas);

        $pesan = "Cloning jadwal selesai: {$hasil['berhasil']} ditambahkan, {$hasil['dilewati']} dilewati (bentrok/sudah ada)";
        if ($hasil['tanpa_mapel_guru'] > 0) {
            $pesan .= ", {$hasil['tanpa_mapel_guru']} dilewati karena Kelas & Guru mapel belum ada di tahun tujuan.";
        } else {
            $pesan .= '.';
        }

        setFlash($hasil['berhasil'] > 0 ? 'success' : 'warning', $pesan);
        header('Location: ' . $redirect);
        exit;
    }

    public function create()
    {
        // PERBAIKAN: Gunakan $this->model (sesuai constructor)
        $model = $this->model; 

        $tahun_aktif = $model->getActiveTahunPelajaran();
    
        if (!$tahun_aktif) {
            setFlash('danger', 'Tidak ada Tahun Pelajaran yang berstatus Aktif.');
            header('Location: index.php?controller=dashboard');
            exit;
        }

        $kelasList = $model->getkelas();

        $id_kelas_terpilih = $_GET['id_kelas'] ?? null;
        $hari_terpilih     = $_GET['hari'] ?? null;

        require __DIR__ . '/../views/admin/jadwal/create.php';
    }

    // --- AJAX METHODS ---

    public function getMapelGuruByKelas()
    {
        header('Content-Type: application/json; charset=utf-8');
        $id_kelas = $_GET['id_kelas'] ?? null;

        if (!$id_kelas) {
            echo json_encode([]);
            exit;
        }

        // PERBAIKAN: Ambil tahun aktif dulu
        $tahun_aktif = $this->model->getActiveTahunPelajaran();
        $id_tahun    = $tahun_aktif['id_tahun_pelajaran'];

        // Kirim tahun ke model
        $data = $this->model->getMapelGuruByKelas($id_kelas, $id_tahun);
        
        echo json_encode($data);
        exit;
    }

    public function getJamTerpakaiByKelasDanHari()
    {
        header('Content-Type: application/json; charset=utf-8');
        $id_kelas = $_GET['id_kelas'] ?? null;
        $hari     = $_GET['hari'] ?? null;

        if (!$id_kelas || !$hari) {
            echo json_encode([]);
            exit;
        }

        // PERBAIKAN: Ambil tahun aktif dulu
        $tahun_aktif = $this->model->getActiveTahunPelajaran();
        $id_tahun    = $tahun_aktif['id_tahun_pelajaran'];

        // Kirim tahun ke model
        $data = $this->model->getJamTerpakai($id_kelas, $hari, $id_tahun);
        
        echo json_encode(array_values($data));
        exit;
    }

    // --- STORE METHOD ---

    public function store()
    {
        // PERBAIKAN: Definisikan $model dari properti class
        $model = $this->model; 

        $tahun_aktif_data = $model->getActiveTahunPelajaran();
        $id_tahun_aktif   = $tahun_aktif_data['id_tahun_pelajaran'];

        $id_mapel_guru = $_POST['id_mapel_guru'];
        $id_kelas      = $_POST['id_kelas'];
        $hari          = $_POST['hari'];
        $jam_mulai     = $_POST['jam_mulai'];
        $jam_selesai   = $_POST['jam_selesai'];

        // Validasi Logic
        if ($jam_mulai > $jam_selesai) {
            setFlash('danger', 'Jam mulai tidak boleh lebih besar dari jam selesai.');
            header('Location: index.php?controller=jadwal&method=create&id_kelas=' . $id_kelas . '&hari=' . $hari);
            exit;
        }

        // Validasi Bentrok
        $jadwalBentrok = $model->getJadwalBentrok($id_kelas, $hari, $jam_mulai, $jam_selesai, $id_tahun_aktif);

        if (!empty($jadwalBentrok)) {
            setFlash('danger', $this->formatPesanBentrok($jadwalBentrok));
            header('Location: index.php?controller=jadwal&method=create&id_kelas=' . $id_kelas . '&hari=' . $hari);
            exit;
        }

        $data = [
            'id_mapel_guru'      => $id_mapel_guru,
            'id_tahun_pelajaran' => $id_tahun_aktif,
            'hari'               => $hari,
            'jam_mulai'          => $jam_mulai,
            'jam_selesai'        => $jam_selesai
        ];

        try {
            $model->insertJadwal($data);
            setFlash('success', 'Jadwal berhasil disimpan.');
            // Redirect balik ke index dengan filter kelas yang sama agar user nyaman
            header('Location: index.php?controller=jadwal&method=index&id_kelas=' . $id_kelas);
        } catch (Exception $e) {
            setFlash('danger', 'Gagal menyimpan: ' . $e->getMessage());
            header('Location: index.php?controller=jadwal&method=create');
        }
    }

    public function delete()
    {
        // PERBAIKAN: Gunakan $this->model
        $model = $this->model;

        $id = $_GET['id'] ?? null;
        $id_kelas = $_GET['id_kelas'] ?? ''; // Default empty string agar tidak error di URL
        
        if ($id) {
             // Pastikan nama method di model adalah 'delete' atau 'deleteJadwal' (sesuaikan dengan Model)
            $model->deleteJadwal($id); 
            setFlash('success', 'Jadwal berhasil dihapus.');
        } else {
            setFlash('danger', 'ID Jadwal tidak ditemukan.');
        }

        header("Location: index.php?controller=jadwal&method=index&id_kelas=" . $id_kelas);
        exit;
    }

    private function formatPesanBentrok(array $jadwalBentrok): string
    {
        $detail = [];
        foreach ($jadwalBentrok as $row) {
            $namaKelas = htmlspecialchars((string) ($row['nama_kelas'] ?? '-'), ENT_QUOTES, 'UTF-8');
            $hari      = htmlspecialchars((string) ($row['hari'] ?? '-'), ENT_QUOTES, 'UTF-8');
            $mulai     = (int) ($row['jam_mulai'] ?? 0);
            $selesai   = (int) ($row['jam_selesai'] ?? 0);
            $labelJam  = ($mulai === $selesai)
                ? "Jam ke-{$mulai}"
                : "Jam ke-{$mulai}–{$selesai}";

            $baris = "Kelas {$namaKelas}, {$hari}, {$labelJam}";

            $namaMapel = trim((string) ($row['nama_mapel'] ?? ''));
            $namaGuru  = trim((string) ($row['nama_guru'] ?? ''));
            $infoTambahan = [];
            if ($namaMapel !== '') {
                $infoTambahan[] = htmlspecialchars($namaMapel, ENT_QUOTES, 'UTF-8');
            }
            if ($namaGuru !== '') {
                $infoTambahan[] = htmlspecialchars($namaGuru, ENT_QUOTES, 'UTF-8');
            }
            if (!empty($infoTambahan)) {
                $baris .= ' (' . implode(' - ', $infoTambahan) . ')';
            }

            $detail[] = $baris;
        }

        $header = 'Jadwal bentrok! Jam tersebut sudah terisi.';
        if (count($detail) === 1) {
            return $header . '<br>Bentrok dengan: ' . $detail[0];
        }

        return $header . '<br>Bentrok dengan:<br>- ' . implode('<br>- ', $detail);
    }
}