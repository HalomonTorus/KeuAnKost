<?php
class Database
{
    private $db = null;
    private $servername = "sql308.ezyro.com";
    private $username = "ezyro_43727527";
    private $password = "7ecedb976f3f5b1";
    private $dbname = "ezyro_43727527_KeuAnKost";
    private $port = "3306";

    public function __construct()
    {
        try {
            $dsn = "mysql:host=$this->servername;dbname=$this->dbname;charset=utf8mb4";
            if ($this->port !== "") {
                $dsn .= ";port=$this->port";
            }
            $this->db = new PDO($dsn, $this->username, $this->password);
            $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            die("Koneksi database gagal: " . $e->getMessage());
        }
    }

    private function buildCondition($where, $separator = " AND ")
    {
        $parts = [];
        $params = [];
        foreach ($where as $key => $value) {
            $parts[] = "$key = ?";
            $params[] = $value;
        }
        return [implode($separator, $parts), $params];
    }

    public function show($tabel)
    {
        $query = $this->db->prepare("SELECT * FROM $tabel");
        $query->execute();
        return $query->fetchAll();
    }

    public function getWhere($tabel, $where)
    {
        [$condition, $params] = $this->buildCondition($where);
        $query = $this->db->prepare("SELECT * FROM $tabel WHERE $condition");
        $query->execute($params);
        return $query->fetchAll();
    }

    public function get($tabel, $where)
    {
        [$condition, $params] = $this->buildCondition($where);
        $query = $this->db->prepare("SELECT * FROM $tabel WHERE $condition LIMIT 1");
        $query->execute($params);
        return $query->fetch();
    }

    public function countWhere($tabel, $where)
    {
        [$condition, $params] = $this->buildCondition($where);
        $query = $this->db->prepare("SELECT * FROM $tabel WHERE $condition");
        $query->execute($params);
        return $query->rowCount();
    }

    public function del($tabel, $where)
    {
        [$condition, $params] = $this->buildCondition($where);
        $query = $this->db->prepare("DELETE FROM $tabel WHERE $condition");
        $query->execute($params);
        return $query->rowCount();
    }

    public function insert($tabel, $data = [])
    {
        try {
            $kolom = implode(',', array_keys($data));
            $tanda = implode(',', array_fill(0, count($data), '?'));
            $query = "INSERT INTO $tabel ($kolom) VALUES ($tanda)";
            $statement = $this->db->prepare($query);
            $statement->execute(array_values($data));
            return 1;
        } catch (PDOException $e) {
            return 0;
        }
    }

    public function save($tabel, $setvals = [], $condition = [])
    {
        try {
            [$setExp, $setParams] = $this->buildCondition($setvals, ", ");
            [$setCondition, $condParams] = $this->buildCondition($condition);
            $stmt = $this->db->prepare("UPDATE $tabel SET $setExp WHERE $setCondition");
            $stmt->execute(array_merge($setParams, $condParams));
            return 1;
        } catch (Exception $e) {
            return 0;
        }
    }

    public function sql($sql)
    {
        $query = $this->db->prepare($sql);
        $query->execute();
        return $query->fetchAll();
    }

    public function fetchOne($sql, $params = [])
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function queryAll($sql, $params = [])
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// =========================================================================
// FUNGSI HELPER LOGIKA & VALIDASI
// =========================================================================
define('JUMLAH_MAKS', 999999999999);

function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function ps(array $arr, string $key, $default = '') {
    return isset($arr[$key]) ? (string)$arr[$key] : $default;
}

function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function parse_jumlah($val) {
    $val = trim((string)$val);
    if (!preg_match('/^\d{1,12}$/', $val)) return null;
    $num = (int)$val;
    return ($num > 0 && $num <= JUMLAH_MAKS) ? $num : null;
}

function valid_date($date) {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return ($d && $d->format('Y-m-d') === $date) ? $date : null;
}

function auth_start(string $roleWajib) {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params(['lifetime'=>0,'path'=>'/','httponly'=>true,'samesite'=>'Lax']);
        session_start();
    }
    date_default_timezone_set("Asia/Jakarta");

    if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > 1800) {
        session_unset();
        session_destroy();
        header("Location: ../index.php");
        exit;
    }
    $_SESSION['last_activity'] = time();

    if (!isset($_SESSION[$roleWajib]) || !isset($_SESSION['username'])) {
        header("Location: ../index.php");
        exit;
    }

    $db = new Database();
    $me = $db->get('users', ['user' => $_SESSION['username']]);
    if (!$me) {
        session_destroy();
        header("Location: ../index.php");
        exit;
    }
    return [$db, $me];
}

function csrf_field() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
    }
    return '<input type="hidden" name="csrf_token" value="' . e($_SESSION['csrf_token']) . '">';
}

function csrf_check() {
    $token = $_POST['csrf_token'] ?? '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        die('Validasi keamanan (CSRF) gagal. Silakan muat ulang halaman.');
    }
}

function flash(string $type, string $msg) {
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function show_flash() {
    if (!empty($_SESSION['flash'])) {
        foreach ($_SESSION['flash'] as $fl) {
            echo '<div class="alert alert-' . e($fl['type']) . ' alert-dismissible fade show" role="alert">'
               . e($fl['msg'])
               . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
        }
        unset($_SESSION['flash']);
    }
}

function target_list($db, int $uid) {
    return $db->queryAll("SELECT * FROM target_tabungan WHERE user_id = ? ORDER BY id DESC", [$uid]);
}

function target_info(array $t) {
    $target = max(1, (int)$t['target']);
    $terkumpul = (int)$t['terkumpul'];
    $persen = min(100, round(($terkumpul / $target) * 100));
    $tercapai = $terkumpul >= $target;
    return [
        'persen'   => $persen,
        'tercapai' => $tercapai,
        'sisa'     => max(0, $target - $terkumpul)
    ];
}

function daftar_kategori() {
    return ['Makan & Minum', 'Kost / Sewa', 'Transportasi', 'Belanja', 'Uang Saku', 'Gaji / Kiriman', 'Kesehatan', 'Hiburan', 'Lainnya'];
}

function filter_transaksi(array $get) {
    return [
        'bulan'    => preg_match('/^\d{4}-\d{2}$/', $get['bulan'] ?? '') ? $get['bulan'] : date('Y-m'),
        'jenis'    => in_array($get['jenis'] ?? '', ['pemasukan', 'pengeluaran'], true) ? $get['jenis'] : '',
        'kategori' => trim($get['kategori'] ?? ''),
        'q'        => trim($get['q'] ?? ''),
        'page'     => max(1, (int)($get['page'] ?? 1))
    ];
}

function query_filter(array $f, array $extra = []) {
    $params = array_filter(array_merge($f, $extra), fn($v) => $v !== '' && $v !== null);
    return http_build_query($params);
}

function label_periode(string $bulan) {
    $dt = DateTime::createFromFormat('Y-m', $bulan);
    return $dt ? $dt->format('F Y') : $bulan;
}

function ringkasan_transaksi($db, int $uid, string $bulan) {
    $rows = $db->queryAll(
        "SELECT jenis, COALESCE(SUM(jumlah), 0) as total FROM transaksi WHERE user_id = ? AND tanggal LIKE ? GROUP BY jenis",
        [$uid, $bulan . '%']
    );
    $masuk = 0; $keluar = 0;
    foreach ($rows as $r) {
        if ($r['jenis'] === 'pemasukan') $masuk = (int)$r['total'];
        if ($r['jenis'] === 'pengeluaran') $keluar = (int)$r['total'];
    }
    return ['masuk' => $masuk, 'keluar' => $keluar, 'saldo' => $masuk - $keluar];
}

function cari_transaksi($db, int $uid, array $f) {
    $where = ["user_id = ?", "tanggal LIKE ?"];
    $params = [$uid, $f['bulan'] . '%'];

    if ($f['jenis'] !== '') {
        $where[] = "jenis = ?";
        $params[] = $f['jenis'];
    }
    if ($f['kategori'] !== '') {
        $where[] = "kategori LIKE ?";
        $params[] = '%' . $f['kategori'] . '%';
    }
    if ($f['q'] !== '') {
        $where[] = "(catatan LIKE ? OR kategori LIKE ?)";
        $params[] = '%' . $f['q'] . '%';
        $params[] = '%' . $f['q'] . '%';
    }

    $cond = implode(' AND ', $where);
    $countRow = $db->fetchOne("SELECT COUNT(*) as c FROM transaksi WHERE $cond", $params);
    $total = (int)($countRow['c'] ?? 0);

    $perPage = 10;
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min($f['page'], $pages);
    $offset = ($page - 1) * $perPage;

    $rows = $db->queryAll(
        "SELECT * FROM transaksi WHERE $cond ORDER BY tanggal DESC, id DESC LIMIT $perPage OFFSET $offset",
        $params
    );
    return [$rows, $total, $page, $pages];
}

function ringkas_transaksi(array $r) {
    return ucfirst($r['jenis']) . ' [' . $r['kategori'] . '] ' . rupiah($r['jumlah']) . ' (' . $r['tanggal'] . ')';
}

function catat_riwayat($db, int $uid, int $tid, string $aksi, string $ket) {
    try {
        $db->insert('riwayat_transaksi', [
            'user_id'      => $uid,
            'transaksi_id' => $tid,
            'aksi'         => $aksi,
            'keterangan'   => $ket
        ]);
    } catch (Exception $e) {}
}

function ambil_riwayat($db, int $uid, int $limit = 30) {
    try {
        return $db->queryAll("SELECT * FROM riwayat_transaksi WHERE user_id = ? ORDER BY id DESC LIMIT $limit", [$uid]);
    } catch (Exception $e) {
        return [];
    }
}

function pilih_anak($db, array $me) {
    $daftarAnak = $db->queryAll("SELECT * FROM users WHERE LOWER(role) = 'anak' ORDER BY user ASC");
    $selectedId = (int)($_GET['anak'] ?? ($daftarAnak[0]['id'] ?? 0));
    $anak = null;
    foreach ($daftarAnak as $a) {
        if ((int)$a['id'] === $selectedId) {
            $anak = $a;
            break;
        }
    }
    return [$daftarAnak, $anak];
}
?>