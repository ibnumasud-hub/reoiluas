<?php
if (!defined('REOIL_APP')) { header('Location: ./'); exit; } // jangan dibuka langsung

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$sqlDetail = "SELECT m.*, u.nama AS nama_pengguna, u.email, u.username
                FROM data_minyak m
                LEFT JOIN users u ON m.user_id = u.id
               WHERE m.id = ?";
$m = $id > 0 ? q1($db, $sqlDetail, [$id]) : null;
if (!$m) {
    set_flash('Data pengajuan tidak ditemukan.', 'danger');
    redirect('./?page=pengajuan');
}

/* ---------- Perbarui status + keterangan ---------- */
$pesan = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $statusBaru = post('status_baru');
    $ket = post('catatan_admin');
    if (!csrf_valid()) {
        $pesan = 'Permintaan tidak valid. Silakan ulangi.';
    } elseif (!in_array($statusBaru, STATUS_LIST, true)) {
        $pesan = 'Status tidak valid.';
    } elseif (mb_strlen($ket) > 255) {
        $pesan = 'Keterangan maksimal 255 karakter.';
    } else {
        jalankan($db, "UPDATE data_minyak SET status = ?, catatan_admin = ? WHERE id = ?", [$statusBaru, $ket, $id]);
        set_flash('Status pengajuan #' . $id . ' diperbarui menjadi ' . $statusBaru . '.');
        redirect('./?page=detail-pengajuan&id=' . $id);
    }
}
?>
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row">
        <div class="col-sm-6"><h1 class="mb-0 fs-3">Detail Pengajuan #<?= $id ?></h1></div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-end">
            <li class="breadcrumb-item"><a href="./">Home</a></li>
            <li class="breadcrumb-item"><a href="./?page=pengajuan">Data Pengajuan</a></li>
            <li class="breadcrumb-item active" aria-current="page">Detail</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">
      <?php tampil_flash(); tampil_alert($pesan, 'danger'); ?>

      <div class="row">
        <div class="col-lg-7">
          <div class="card mb-4">
            <div class="card-header">
              <h3 class="card-title">Informasi Pengajuan</h3>
              <div class="card-tools"><?= badge_status($m['status']) ?></div>
            </div>
            <div class="card-body p-0">
              <table class="table mb-0">
                <tr><th style="width:200px">Pengaju</th><td><?= e($m['nama_pengguna'] ?? '(pengguna dihapus)') ?><?= $m['username'] ? ' <span class="text-secondary">@' . e($m['username']) . '</span>' : '' ?></td></tr>
                <tr><th>Email</th><td><?= e($m['email'] ?? '-') ?></td></tr>
                <tr><th>Nomor Telepon</th><td><?= e($m['nomor_telepon']) ?></td></tr>
                <tr><th>Jumlah Minyak</th><td><?= e(liter($m['jumlah_liter'])) ?> liter</td></tr>
                <tr><th>Tanggal Penjemputan</th><td><?= e(tgl_indo($m['tanggal_pengambilan'])) ?></td></tr>
                <tr><th>Alamat Penjemputan</th><td><?= nl2br(e($m['alamat_pengambilan'])) ?></td></tr>
                <tr><th>Catatan Pengguna</th><td><?= $m['catatan'] !== '' && $m['catatan'] !== null ? nl2br(e($m['catatan'])) : '<span class="text-secondary">-</span>' ?></td></tr>
                <tr><th>Diajukan pada</th><td><?= e($m['created_at']) ?></td></tr>
                <tr><th>Terakhir diperbarui</th><td><?= e($m['updated_at']) ?></td></tr>
              </table>
            </div>
            <div class="card-footer">
              <a href="./?page=pengajuan" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Kembali</a>
              <a href="./?page=edit-pengajuan&amp;id=<?= $id ?>" class="btn btn-outline-primary"><i class="bi bi-pencil"></i> Edit Data</a>
            </div>
          </div>
        </div>

        <div class="col-lg-5">
          <div class="card card-success card-outline mb-4">
            <div class="card-header"><h3 class="card-title">Perbarui Status</h3></div>
            <form method="post" action="./?page=detail-pengajuan&amp;id=<?= $id ?>">
              <?= csrf_field() ?>
              <div class="card-body">
                <div class="mb-3">
                  <label class="form-label" for="status_baru">Status penjemputan</label>
                  <select name="status_baru" id="status_baru" class="form-select">
                    <?php foreach (STATUS_LIST as $s): ?>
                      <option value="<?= e($s) ?>" <?= $m['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="mb-0">
                  <label class="form-label" for="catatan_admin">Keterangan untuk pengguna <span class="text-secondary">(opsional)</span></label>
                  <textarea name="catatan_admin" id="catatan_admin" rows="3" maxlength="255" class="form-control" placeholder="Contoh: Dijadwalkan Jumat pukul 10.00 / Alasan penolakan"><?= e($m['catatan_admin']) ?></textarea>
                </div>
              </div>
              <div class="card-footer">
                <button type="submit" class="btn btn-success"><i class="bi bi-check2-circle"></i> Simpan Status</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>
