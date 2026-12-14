<?php
// Pengatur halaman user: ./?page=nama-halaman
if (!defined('REOIL_APP')) { header('Location: ./'); exit; } // jangan dibuka langsung

switch ($page) {
    case 'ajukan':
    case 'edit-ajuan':
        require_once __DIR__ . '/ajukan.php';
        break;

    case 'riwayat':
        require_once __DIR__ . '/riwayat.php';
        break;

    case 'detail':
        require_once __DIR__ . '/detail.php';
        break;

    default:
        require_once __DIR__ . '/dashboard.php';
        break;
}
