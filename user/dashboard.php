
<?php
if (!defined('REOIL_APP')) { header('Location: ./'); exit; }

$ringkas = q1($db,
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(jumlah_liter), 0) AS liter,
            COALESCE(SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END), 0) AS selesai,
            COALESCE(SUM(CASE WHEN status = 'Selesai' THEN jumlah_liter ELSE 0 END), 0) AS liter_selesai
       FROM data_minyak WHERE user_id = ?", [$userId]);

$totalPengajuan = (int) ($ringkas['total'] ?? 0);
$totalLiter = (float) ($ringkas['liter'] ?? 0);
$totalSelesai = (int) ($ringkas['selesai'] ?? 0);
$literSelesai = (float) ($ringkas['liter_selesai'] ?? 0);

// Mengambil maksimal 5 pengajuan
$terbaru = q($db, "SELECT * FROM data_minyak WHERE user_id = ? ORDER BY id DESC LIMIT 5", [$userId]);

// Nomor urut tampilan
$nomor = 1;
?>

<main class="app-main">
  <!-- Header Dashboard -->
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row">
        <div class="col-sm-6">
          <h1 class="mb-0 fs-3">Halo, <?= e($namaUser) ?></h1>
          <p class="text-secondary mb-0">Ajukan penjemputan sekarang dan pantau statusnya di sini.</p>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-end">
            <li class="breadcrumb-item"><a href="./">Home</a></li>
            <li class="breadcrumb-item active" aria-current="page">Dashboard</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">
      <?php tampil_flash(); ?>

      <!-- Ringkasan Dashboard -->
      <div class="row dashboard-summary align-items-stretch">
        <div class="col-lg-3 col-6">
          <div class="small-box text-bg-success">
            <div class="inner">
              <h3><?= $totalPengajuan ?></h3>
              <p>Total Pengajuan</p>
            </div>
            <i class="small-box-icon bi bi-clipboard-check"></i>
            <a href="./?page=riwayat" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover">Lihat riwayat</a>
          </div>
        </div>

        <div class="col-lg-3 col-6">
          <div class="small-box text-bg-warning">
            <div class="inner">
              <h3><?= $jumlahAktif ?></h3>
              <p>Sedang Berjalan</p>
            </div>
            <i class="small-box-icon bi bi-hourglass-split"></i>
            <span class="small-box-footer">Menunggu/diproses/dijadwalkan</span>
          </div>
        </div>

        <div class="col-lg-3 col-6">
          <div class="small-box text-bg-primary">
            <div class="inner">
              <h3><?= $totalSelesai ?></h3>
              <p>Penjemputan Selesai</p>
            </div>
            <i class="small-box-icon bi bi-check2-circle"></i>
            <span class="small-box-footer">Terjemput: <?= e(liter($literSelesai)) ?> Liter</span>
          </div>
        </div>

        <div class="col-lg-3 col-6">
          <div class="small-box text-bg-info">
            <div class="inner">
              <h3><?= e(liter($totalLiter)) ?> <sup class="fs-5">Liter</sup></h3>
              <p>Total Minyak Diajukan</p>
            </div>
            <i class="small-box-icon bi bi-droplet-half"></i>
            <a href="./?page=ajukan" class="small-box-footer link-dark link-underline-opacity-0 link-underline-opacity-50-hover">Ajukan lagi</a>
          </div>
        </div>
      </div>
      <!-- Akhir Ringkasan Dashboard -->

      <!-- Pengajuan Terakhir -->
      <div class="card mb-4">
        <div class="card-header">
          <h3 class="card-title">Pengajuan Terakhir</h3>
          <div class="card-tools">
            <a href="./?page=ajukan" class="btn btn-sm btn-success"><i class="bi bi-plus-lg"></i> Ajukan Penjemputan</a>
          </div>
        </div>

        <div class="card-body p-0 table-responsive">
          <table class="table table-hover align-middle mb-0 text-center status-table">
            <thead>
              <tr>
                <th>No.</th>
                <th>Jumlah</th>
                <th>Tgl. Jemput</th>
                <th>Status</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!$terbaru): ?>
                <tr>
                  <td colspan="5" class="text-center text-secondary py-4">Belum ada pengajuan. Klik <strong>Ajukan Penjemputan</strong> untuk memulai.</td>
                </tr>
              <?php endif; ?>

              <?php foreach ($terbaru as $m): ?>
                <tr>
                  <td><?= $nomor++ ?></td>
                  <td><?= e(liter($m['jumlah_liter'])) ?> L</td>
                  <td><?= e(tgl_indo($m['tanggal_pengambilan'])) ?></td>
                  <td class="status-cell"><?= badge_status($m['status']) ?></td>
                  <td>
                    <a href="./?page=detail&amp;id=<?= (int) $m['id'] ?>" class="btn btn-sm btn-outline-secondary">Detail</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
      <!-- Akhir Pengajuan Terakhir -->
    </div>
  </div>
</main>