<?php
if (!defined('REOIL_APP')) { header('Location: ./'); exit; } // jangan dibuka langsung

$id = (int) ($_GET['id'] ?? 0);
$m = $id > 0 ? q1($db, "SELECT * FROM data_minyak WHERE id = ? AND user_id = ?", [$id, $userId]) : null;
if (!$m) {
    set_flash('Pengajuan tidak ditemukan.', 'danger');
    redirect('./?page=riwayat');
}

// Tahapan normal; "Ditolak" ditampilkan terpisah
$tahap = ['Menunggu', 'Diproses', 'Dijadwalkan', 'Selesai'];
$indeks = array_search($m['status'], $tahap, true);
$ditolak = ($m['status'] === 'Ditolak');
?>
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row">
        <div class="col-sm-6"><h1 class="mb-0 fs-3">Detail Pengajuan #<?= $id ?></h1></div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-end">
            <li class="breadcrumb-item"><a href="./">Home</a></li>
            <li class="breadcrumb-item"><a href="./?page=riwayat">Riwayat</a></li>
            <li class="breadcrumb-item active" aria-current="page">Detail</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">
      <?php tampil_flash(); ?>

      <!-- Perkembangan status -->
      <div class="card mb-4">
        <div class="card-header"><h3 class="card-title">Perkembangan Status</h3><div class="card-tools"><?= badge_status($m['status']) ?></div></div>
        <div class="card-body">
          <?php if ($ditolak): ?>
            <div class="alert alert-danger mb-0">
              <i class="bi bi-x-octagon-fill me-2"></i>Pengajuan ini <strong>ditolak</strong>.
              <?php if (!empty($m['catatan_admin'])): ?>Alasan: <?= e($m['catatan_admin']) ?><?php endif; ?>
            </div>
          <?php else: ?>
            <ol class="status-steps">
              <?php foreach ($tahap as $i => $nama): ?>
                <li class="<?= $i < $indeks ? 'done' : ($i === $indeks ? 'current' : '') ?>">
                  <span class="dot"><?= $i < $indeks || ($i === $indeks && $nama === 'Selesai') ? '<i class="bi bi-check-lg"></i>' : $i + 1 ?></span>
                  <span class="label"><?= e($nama) ?></span>
                </li>
              <?php endforeach; ?>
            </ol>
            <?php if (!empty($m['catatan_admin'])): ?>
              <div class="alert alert-info mt-3 mb-0"><i class="bi bi-chat-left-text me-2"></i><strong>Keterangan admin:</strong> <?= e($m['catatan_admin']) ?></div>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      </div>

      <div class="card mb-4">
        <div class="card-header"><h3 class="card-title">Informasi Pengajuan</h3></div>
        <div class="card-body p-0">
          <table class="table mb-0">
            <tr><th style="width:220px">Tanggal Penjemputan</th><td><?= e(tgl_indo($m['tanggal_pengambilan'])) ?></td></tr>
            <tr><th>Jumlah Minyak</th><td><?= e(liter($m['jumlah_liter'])) ?> liter</td></tr>
            <tr><th>Nomor Telepon</th><td><?= e($m['nomor_telepon']) ?></td></tr>
            <tr><th>Alamat Penjemputan</th><td><?= nl2br(e($m['alamat_pengambilan'])) ?></td></tr>
            <tr><th>Catatan</th><td><?= $m['catatan'] !== '' && $m['catatan'] !== null ? nl2br(e($m['catatan'])) : '<span class="text-secondary">-</span>' ?></td></tr>
            <tr><th>Diajukan pada</th><td><?= e($m['created_at']) ?></td></tr>
            <tr><th>Terakhir diperbarui</th><td><?= e($m['updated_at']) ?></td></tr>
          </table>
        </div>
        <div class="card-footer">
          <a href="./?page=riwayat" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Kembali</a>
          <?php if ($m['status'] === 'Menunggu'): ?>
            <a href="./?page=edit-ajuan&amp;id=<?= $id ?>" class="btn btn-outline-primary"><i class="bi bi-pencil"></i> Edit Pengajuan</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</main>
