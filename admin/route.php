<?php
// Pengatur halaman admin: ./?page=nama-halaman
if (!defined('REOIL_APP')) { header('Location: ./'); exit; } // jangan dibuka langsung

switch ($page) {
    case 'pengajuan':
        require_once __DIR__ . '/pengajuan.php';
        break;

    case 'tambah-pengajuan':
    case 'edit-pengajuan':
        require_once __DIR__ . '/form-pengajuan.php';
        break;

    case 'detail-pengajuan':
        require_once __DIR__ . '/detail-pengajuan.php';
        break;

    case 'pengguna':
        require_once __DIR__ . '/pengguna.php';
        break;

    case 'edit-pengguna':
        require_once __DIR__ . '/form-pengguna.php';
        break;

    default:
        require_once __DIR__ . '/dashboard.php';
        break;
}
