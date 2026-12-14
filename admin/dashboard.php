
<?php
if (!defined('REOIL_APP')) { header('Location: ./'); exit; }

$totalUser = (int) (q1($db, "SELECT COUNT(*) AS total FROM users")['total'] ?? 0);

$ringkas = q1($db,
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(jumlah_liter), 0) AS liter,
            COALESCE(SUM(CASE WHEN status = 'Selesai' THEN jumlah_liter ELSE 0 END), 0) AS liter_selesai
       FROM data_minyak");

$totalPengajuan = (int) ($ringkas['total'] ?? 0);
$totalLiter = (float) ($ringkas['liter'] ?? 0);
$literSelesai = (float) ($ringkas['liter_selesai'] ?? 0);

// Jumlah pengajuan per status
$perStatus = array_fill_keys(STATUS_LIST, 0);

foreach (q($db, "SELECT status, COUNT(*) AS total FROM data_minyak GROUP BY status") as $r) {
    $perStatus[$r['status']] = (int) $r['total'];
}

// Mengambil maksimal 5 pengajuan terbaru dengan status Dijadwalkan
$terbaru = q($db,
    "SELECT m.*, u.nama AS nama_pengguna
       FROM data_minyak m
       LEFT JOIN users u ON m.user_id = u.id
      WHERE m.status = 'Dijadwalkan'
      ORDER BY m.id DESC
      LIMIT 5");
?>

<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row">
        <div class="col-sm-6">
          <h1 class="mb-0 fs-3">Dashboard</h1>
          <p class="text-secondary mb-0">Selamat datang, <?= e($namaAdmin) ?>.</p>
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

      <!-- Ringkasan Data -->
      <div class="row">
        <div class="col-lg-3 col-6">
          <div class="small-box text-bg-success">
            <div class="inner">
              <h3><?= $totalPengajuan ?></h3>
              <p>Total Pengajuan</p>
            </div>
            <i class="small-box-icon bi bi-clipboard-check"></i>
            <a href="./?page=pengajuan" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover">
              Lihat data
            </a>
          </div>
        </div>

        <div class="col-lg-3 col-6">
          <div class="small-box text-bg-warning reoil-warning-box">
            <div class="inner">
              <h3><?= $perStatus['Menunggu'] ?></h3>
              <p>Menunggu Diproses</p>
            </div>
            <i class="small-box-icon bi bi-hourglass-split"></i>
            <a href="./?page=pengajuan&amp;status=Menunggu" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover">
              Tindak lanjuti
            </a>
          </div>
        </div>

        <div class="col-lg-3 col-6">
          <div class="small-box text-bg-primary">
            <div class="inner">
              <h3><?= e(liter($totalLiter)) ?> <sup class="fs-5">Liter</sup></h3>
              <p>Total Minyak</p>
            </div>
            <i class="small-box-icon bi bi-droplet-half"></i>
            <span class="small-box-footer">Selesai dijemput</span>
          </div>
        </div>

        <div class="col-lg-3 col-6">
          <div class="small-box text-bg-danger">
            <div class="inner">
              <h3><?= $totalUser ?></h3>
              <p>Pengguna Terdaftar</p>
            </div>
            <i class="small-box-icon bi bi-people-fill"></i>
            <a href="./?page=pengguna" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover">
              Lihat pengguna
            </a>
          </div>
        </div>
      </div>

      <!-- Ringkasan Status dan Pengajuan Terbaru -->
      <div class="row">
        <div class="col-lg-4">
          <div class="card mb-4">
            <div class="card-header">
              <h3 class="card-title">Ringkasan Status</h3>
            </div>

            <ul class="list-group list-group-flush status-summary">
              <?php foreach ($perStatus as $nama => $jml): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center" data-status="<?= e($nama) ?>">
                  <a href="./?page=pengajuan&amp;status=<?= e($nama) ?>" class="text-decoration-none text-reset">
                    <?= badge_status($nama) ?>
                  </a>
                  <strong><?= $jml ?></strong>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
        </div>

        <!-- Pengajuan Terbaru -->
        <div class="col-lg-8">
          <div class="card mb-4">
            <div class="card-header">
              <h3 class="card-title">Pengajuan Terbaru</h3>
              <div class="card-tools">
                <a href="./?page=pengajuan" class="btn btn-sm btn-outline-success">Semua pengajuan</a>
              </div>
            </div>

            <div class="card-body p-0 table-responsive">
              <table class="table table-hover align-middle mb-0 text-center">
                <thead>
                  <tr>
                    <th>Pengguna</th>
                    <th>Jumlah</th>
                    <th>Tanggal Jemput</th>
                    <th>Status</th>
                    <th>Aksi</th>
                  </tr>
                </thead>

                <tbody>
                  <?php if (!$terbaru): ?>
                    <tr>
                      <td colspan="5" class="text-center text-secondary py-4">
                        Belum ada pengajuan yang dijadwalkan.
                      </td>
                    </tr>
                  <?php endif; ?>

                  <?php foreach ($terbaru as $m): ?>
                    <tr>
                      <td><?= e($m['nama_pengguna'] ?? '(pengguna dihapus)') ?></td>
                      <td><?= e(liter($m['jumlah_liter'])) ?> L</td>
                      <td><?= e(tgl_indo($m['tanggal_pengambilan'])) ?></td>
                      <td><?= badge_status($m['status']) ?></td>
                      <td>
                        <a href="./?page=detail-pengajuan&amp;id=<?= (int) $m['id'] ?>" class="btn btn-sm btn-outline-secondary">
                          Detail
                        </a>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>