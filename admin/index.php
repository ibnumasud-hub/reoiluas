<?php
ob_start();
define('REOIL_APP', true);

require_once __DIR__ . '/../includes/fungsi.php';
require_once __DIR__ . '/../config/config.php';

// Hanya admin yang boleh masuk
if (!isset($_SESSION['admin_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    redirect('../login.php');
}

$db = new Database();
$namaAdmin = $_SESSION['admin_nama'] ?? 'Admin';

// Halaman aktif (untuk menandai menu sidebar)
$page = $_GET['page'] ?? 'dashboard';
$menuAktif = 'dashboard';
if (in_array($page, ['pengajuan', 'tambah-pengajuan', 'edit-pengajuan', 'detail-pengajuan'], true)) {
    $menuAktif = 'pengajuan';
} elseif (in_array($page, ['pengguna', 'edit-pengguna'], true)) {
    $menuAktif = 'pengguna';
}

// Notifikasi navbar pengajuan yang masih menunggu
$jumlahMenunggu = (int) (q1($db, "SELECT COUNT(*) AS total FROM data_minyak WHERE status = 'Menunggu'")['total'] ?? 0);
$notifikasi = q($db,
    "SELECT m.id, m.jumlah_liter, m.tanggal_pengambilan, u.nama AS nama_pengguna
       FROM data_minyak m
       LEFT JOIN users u ON m.user_id = u.id
      WHERE m.status = 'Menunggu'
      ORDER BY m.id DESC
      LIMIT 5");
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <title>Reoil | Admin</title>

    <script>
      (() => {
        'use strict';
        const root = document.documentElement;
        if (root.getAttribute('data-lte-color-mode') === 'off') {
          return;
        }
        const STORAGE_KEY = 'lte-theme';
        let stored = null;
        try {
          stored = localStorage.getItem(STORAGE_KEY);
        } catch {
          // localStorage tidak tersedia
        }
        const authored = root.getAttribute('data-bs-theme');
        let resolved = 'light';
        if (stored === 'dark' || stored === 'light') {
          resolved = stored;
        } else if (authored === 'dark' || authored === 'light') {
          resolved = authored;
        } else if (globalThis.matchMedia('(prefers-color-scheme: dark)').matches) {
          resolved = 'dark';
        }
        root.setAttribute('data-bs-theme', resolved);
        root.style.colorScheme = resolved;
        if (resolved !== authored) {
          root.setAttribute('data-lte-theme-resolved', '');
        }
      })();
    </script>

    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes" />
    <meta name="color-scheme" content="light dark" />
    <meta name="theme-color" content="#198754" media="(prefers-color-scheme: light)" />
    <meta name="theme-color" content="#1a1a1a" media="(prefers-color-scheme: dark)" />
    <meta name="supported-color-schemes" content="light dark" />
    <link rel="icon" type="image/png" href="../assets/img/favicon.png" />

    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.3.0/index.css"
      integrity="sha256-5UwXtC6TaPHCAbVQ59waEAqOssHyhn/twyuLRRWszzo="
      crossorigin="anonymous"
      media="print"
      onload="this.media = 'all'"
    />
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.16.0/styles/overlayscrollbars.min.css"
      crossorigin="anonymous"
    />
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"
      crossorigin="anonymous"
    />
    <link rel="stylesheet" href="../assets/css/adminlte.min.css" />
    <link rel="stylesheet" href="../assets/css/reoil.css" />
  </head>
  <body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
    <div class="app-wrapper">

      <!--Header-->
      <nav class="app-header navbar navbar-expand bg-body">
        <div class="container-fluid">
          <ul class="navbar-nav">
            <li class="nav-item">
              <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button" aria-label="Toggle sidebar">
                <i class="bi bi-list"></i>
              </a>
            </li>
          </ul>

          <ul class="navbar-nav ms-auto">
            <!--Notifikasi pengajuan baru-->
            <li class="nav-item dropdown">
              <a class="nav-link" data-bs-toggle="dropdown" href="#" aria-label="Notifikasi: <?= $jumlahMenunggu ?> pengajuan menunggu">
                <i class="bi bi-bell-fill"></i>
                <?php if ($jumlahMenunggu > 0): ?>
                  <span class="navbar-badge badge text-bg-danger"><?= $jumlahMenunggu > 99 ? '99+' : $jumlahMenunggu ?></span>
                <?php endif; ?>
              </a>
              <div class="dropdown-menu dropdown-menu-lg dropdown-menu-end">
                <span class="dropdown-item dropdown-header"><?= $jumlahMenunggu ?> pengajuan menunggu</span>
                <div class="dropdown-divider"></div>
                <?php if (!$notifikasi): ?>
                  <span class="dropdown-item text-secondary">Tidak ada pengajuan baru.</span>
                <?php endif; ?>
                <?php foreach ($notifikasi as $n): ?>
                  <a href="./?page=detail-pengajuan&amp;id=<?= (int) $n['id'] ?>" class="dropdown-item">
                    <i class="bi bi-droplet-half me-2 text-success"></i>
                    <?= e($n['nama_pengguna'] ?? 'Pengguna') ?> &middot; <?= e(liter($n['jumlah_liter'])) ?> L
                    <span class="float-end text-secondary fs-7"><?= e(tgl_indo($n['tanggal_pengambilan'])) ?></span>
                  </a>
                  <div class="dropdown-divider"></div>
                <?php endforeach; ?>
                <a href="./?page=pengajuan&amp;status=Menunggu" class="dropdown-item dropdown-footer">Lihat semua pengajuan menunggu</a>
              </div>
            </li>
            <!--Notifikasi-->

            <li class="nav-item">
              <a class="nav-link" href="#" data-lte-toggle="fullscreen" aria-label="Toggle fullscreen">
                <i data-lte-icon="maximize" class="bi bi-arrows-fullscreen"></i>
                <i data-lte-icon="minimize" class="bi bi-fullscreen-exit d-none"></i>
              </a>
            </li>

            <!--Color Mode Toggle-->
            <li class="nav-item dropdown">
              <a class="nav-link" href="#" id="bd-theme" aria-label="Toggle color scheme" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-sun-fill" data-lte-theme-icon="light"></i>
                <i class="bi bi-moon-fill d-none" data-lte-theme-icon="dark"></i>
                <i class="bi bi-circle-half d-none" data-lte-theme-icon="auto"></i>
              </a>
              <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="bd-theme" style="--bs-dropdown-min-width: 8rem">
                <li>
                  <button type="button" class="dropdown-item d-flex align-items-center" data-bs-theme-value="light" aria-pressed="false">
                    <i class="bi bi-sun-fill me-2"></i> Light <i class="bi bi-check-lg ms-auto d-none"></i>
                  </button>
                </li>
                <li>
                  <button type="button" class="dropdown-item d-flex align-items-center" data-bs-theme-value="dark" aria-pressed="false">
                    <i class="bi bi-moon-fill me-2"></i> Dark <i class="bi bi-check-lg ms-auto d-none"></i>
                  </button>
                </li>
                <li>
                  <button type="button" class="dropdown-item d-flex align-items-center active" data-bs-theme-value="auto" aria-pressed="true">
                    <i class="bi bi-circle-half me-2"></i> Auto <i class="bi bi-check-lg ms-auto d-none"></i>
                  </button>
                </li>
              </ul>
            </li>

            <!--User Menu-->
            <li class="nav-item dropdown user-menu">
              <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
                <i class="bi bi-person-circle fs-5 align-middle me-1"></i>
                <span class="d-none d-xl-inline"><?= e($namaAdmin) ?></span>
              </a>
              <ul class="dropdown-menu dropdown-menu-lg dropdown-menu-end">
                <li class="user-header text-bg-success">
                  <i class="bi bi-person-circle display-3"></i>
                  <p>
                    <?= e($namaAdmin) ?>
                    <small>Administrator</small>
                  </p>
                </li>
                <li class="user-footer">
                  <a href="../logout.php" class="btn btn-outline-danger w-100">Keluar</a>
                </li>
              </ul>
            </li>
            <!--end User Menu-->
          </ul>
        </div>
      </nav>
      <!--end Header-->

      <!--Sidebar-->
      <aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
        <div class="sidebar-brand">
          <a href="./" class="brand-link">
            <img src="../assets/img/logo.png" alt="ReOil" class="brand-image shadow" />
            <span class="brand-text fw-light">ReOil</span>
          </a>
        </div>
        <div class="sidebar-wrapper">
          <nav class="mt-2" aria-label="Main navigation">
            <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" data-accordion="false" id="navigation">
              <li class="nav-item">
                <a href="./" class="nav-link <?= $menuAktif === 'dashboard' ? 'active' : '' ?>">
                  <i class="nav-icon bi bi-speedometer2"></i>
                  <p>Dashboard</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="./?page=pengajuan" class="nav-link <?= $menuAktif === 'pengajuan' ? 'active' : '' ?>">
                  <i class="nav-icon bi bi-truck"></i>
                  <p>
                    Data Pengajuan
                    <?php if ($jumlahMenunggu > 0): ?>
                      <span class="nav-badge badge text-bg-danger me-3"><?= $jumlahMenunggu ?></span>
                    <?php endif; ?>
                  </p>
                </a>
              </li>
              <li class="nav-item">
                <a href="./?page=pengguna" class="nav-link <?= $menuAktif === 'pengguna' ? 'active' : '' ?>">
                  <i class="nav-icon bi bi-people"></i>
                  <p>Data Pengguna</p>
                </a>
              </li>
              <li class="nav-item">
                <a href="../logout.php" class="nav-link">
                  <i class="nav-icon bi bi-box-arrow-right"></i>
                  <p>Keluar</p>
                </a>
              </li>
            </ul>
          </nav>
        </div>
        <div class="p-3 mt-3 border-top border-secondary border-opacity-25 justify-content-center text-center">
          <label style="color: white">Versi 1.0</label>
        </div>
      </aside>
      <!--end Sidebar-->

      <!--App Main-->
      <?php require_once 'route.php'; ?>
      <!--end App Main-->

      <!--Footer-->
      <footer class="app-footer justify-content-center text-center">
        <strong>Copyright &copy; <?= date('Y') ?> <a href="../" class="text-decoration-none text-reset">ReOil</a>.</strong>
        All rights reserved.
      </footer>
      <!--end Footer-->
    </div>

    <!--Script-->
    <script
      src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.16.0/browser/overlayscrollbars.browser.es6.min.js"
      crossorigin="anonymous"
    ></script>
    <script src="../assets/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/adminlte.min.js"></script>
    <script>
      document.addEventListener('DOMContentLoaded', function () {
        const sidebarWrapper = document.querySelector('.sidebar-wrapper');
        const isMobile = window.innerWidth <= 992;
        if (sidebarWrapper && globalThis.OverlayScrollbarsGlobal?.OverlayScrollbars !== undefined && !isMobile) {
          OverlayScrollbarsGlobal.OverlayScrollbars(sidebarWrapper, {
            scrollbars: { theme: 'os-theme-light', autoHide: 'leave', clickScroll: true },
          });
        }
      });
    </script>
    <!--end Script-->
  </body>
</html>
