<?php
/**
 * ReOil - fungsi bantu yang dipakai bersama oleh seluruh halaman.
 * File config/config.php TIDAK diubah; koneksi tetap lewat class Database.
 */

// Class Database (config.php) membuat properti secara dinamis; sembunyikan notice deprecated PHP 8.2+
error_reporting(E_ALL & ~E_DEPRECATED);
date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Daftar status pengajuan sesuai proposal
const STATUS_LIST = ['Menunggu', 'Diproses', 'Dijadwalkan', 'Selesai', 'Ditolak'];

/** Escape output HTML */
function e($data)
{
    return htmlspecialchars((string) $data, ENT_QUOTES, 'UTF-8');
}

/** Warna badge Bootstrap untuk tiap status */
function warna_status($status)
{
    switch ($status) {
        case 'Menunggu':    return 'warning';
        case 'Diproses':    return 'info';
        case 'Dijadwalkan': return 'primary';
        case 'Selesai':     return 'success';
        case 'Ditolak':     return 'danger';
        default:            return 'secondary';
    }
}

/** Badge status siap tampil */
function badge_status($status)
{
    $warna = warna_status($status);
    return '<span class="badge text-bg-' . $warna . '">' . e($status) . '</span>';
}

/** 2026-12-13 -> 13 Des 2026 */
function tgl_indo($tanggal)
{
    if (!$tanggal || $tanggal === '0000-00-00') {
        return '-';
    }
    $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($tanggal);
    if ($t === false) {
        return '-';
    }
    return date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t);
}

/** Format angka liter: 12.50 -> 12,5 */
function liter($angka)
{
    $s = number_format((float) $angka, 2, ',', '.');
    return rtrim(rtrim($s, '0'), ',');
}

/** Validasi tanggal format Y-m-d */
function tanggal_valid($tanggal)
{
    if (!is_string($tanggal) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
        return false;
    }
    return checkdate((int) substr($tanggal, 5, 2), (int) substr($tanggal, 8, 2), (int) substr($tanggal, 0, 4));
}

/** Ambil input POST bertipe string */
function post($nama, $default = '')
{
    return isset($_POST[$nama]) && is_string($_POST[$nama]) ? trim($_POST[$nama]) : $default;
}

/* ---------- CSRF ---------- */

function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_valid()
{
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token) && hash_equals(csrf_token(), $token);
}

/* ---------- Redirect & flash message ---------- */

/** Redirect aman walau layout (index.php) sudah mulai mencetak HTML */
function redirect($url)
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Location: ' . $url);
    exit;
}

function set_flash($pesan, $jenis = 'success')
{
    $_SESSION['flash'] = ['pesan' => $pesan, 'jenis' => $jenis];
}

/** Cetak alert flash (jika ada) lalu hapus */
function tampil_flash()
{
    if (empty($_SESSION['flash'])) {
        return;
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    tampil_alert($f['pesan'], $f['jenis']);
}

function tampil_alert($pesan, $jenis = 'success')
{
    if ($pesan === '') {
        return;
    }
    $ikon = $jenis === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill';
    echo '<div class="alert alert-' . e($jenis) . ' alert-dismissible fade show" role="alert">'
        . '<i class="bi bi-' . $ikon . ' me-2"></i>' . e($pesan)
        . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div>';
}

/* ---------- Query (prepared statement lewat koneksi class Database) ---------- */

/** SELECT banyak baris */
function q($db, $sql, $params = [])
{
    $st = $db->db->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

/** SELECT satu baris (atau null) */
function q1($db, $sql, $params = [])
{
    $rows = q($db, $sql, $params);
    return $rows[0] ?? null;
}

/** INSERT / UPDATE / DELETE, mengembalikan jumlah baris terpengaruh */
function jalankan($db, $sql, $params = [])
{
    $st = $db->db->prepare($sql);
    $st->execute($params);
    return $st->rowCount();
}

/* ---------- Paginasi ---------- */

/**
 * Cetak navigasi halaman.
 * $query = array parameter URL yang dipertahankan (tanpa 'hal').
 */
function paginasi($total, $perHalaman, $hal, $query)
{
    $jumlahHal = (int) ceil($total / $perHalaman);
    if ($jumlahHal <= 1) {
        return;
    }
    $url = function ($h) use ($query) {
        return './?' . http_build_query($query + ['hal' => $h]);
    };
    echo '<ul class="pagination pagination-sm m-0 float-end">';
    echo '<li class="page-item' . ($hal <= 1 ? ' disabled' : '') . '"><a class="page-link" href="' . e($url(max(1, $hal - 1))) . '">&laquo;</a></li>';
    for ($i = 1; $i <= $jumlahHal; $i++) {
        echo '<li class="page-item' . ($i === $hal ? ' active' : '') . '"><a class="page-link" href="' . e($url($i)) . '">' . $i . '</a></li>';
    }
    echo '<li class="page-item' . ($hal >= $jumlahHal ? ' disabled' : '') . '"><a class="page-link" href="' . e($url(min($jumlahHal, $hal + 1))) . '">&raquo;</a></li>';
    echo '</ul>';
}
