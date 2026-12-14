<?php
if (!defined('REOIL_APP')) { header('Location: ./'); exit; }

$modeEdit = ($page === 'edit-ajuan');
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$pesan = '';

// Pengajuan hanya boleh diubah pemiliknya dan selama masih Menunggu
$lama = null;
if ($modeEdit) {
    $lama = $id > 0 ? q1($db, "SELECT * FROM data_minyak WHERE id = ? AND user_id = ?", [$id, $userId]) : null;
    if (!$lama) {
        set_flash('Pengajuan tidak ditemukan.', 'danger');
        redirect('./?page=riwayat');
    }
    if ($lama['status'] !== 'Menunggu') {
        set_flash('Pengajuan yang sudah diproses tidak dapat diubah.', 'danger');
        redirect('./?page=detail&id=' . $id);
    }
}

$f = [
    'nomor_telepon' => $lama['nomor_telepon'] ?? '',
    'jumlah_liter' => $lama ? (string) (float) $lama['jumlah_liter'] : '',
    'tanggal_pengambilan' => $lama['tanggal_pengambilan'] ?? date('Y-m-d', strtotime('+1 day')),
    'alamat_pengambilan' => $lama['alamat_pengambilan'] ?? '',
    'catatan' => $lama['catatan'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($f as $k => $v) {
        $f[$k] = post($k, '');
    }
    $f['jumlah_liter'] = str_replace(',', '.', $f['jumlah_liter']);

    if (!csrf_valid()) {
        $pesan = 'Permintaan tidak valid. Silakan ulangi.';
    } elseif ($f['nomor_telepon'] === '' || $f['jumlah_liter'] === '' || $f['alamat_pengambilan'] === '' || $f['tanggal_pengambilan'] === '') {
        $pesan = 'Telepon, jumlah minyak, tanggal, dan alamat wajib diisi.';
    } elseif (!preg_match('/^[0-9+()\-\s]{8,20}$/', $f['nomor_telepon'])) {
        $pesan = 'Nomor telepon tidak valid (8-20 karakter angka).';
    } elseif (!is_numeric($f['jumlah_liter']) || (float) $f['jumlah_liter'] <= 0 || (float) $f['jumlah_liter'] > 1000) {
        $pesan = 'Jumlah minyak harus lebih dari 0 dan maksimal 1000 liter.';
    } elseif (!tanggal_valid($f['tanggal_pengambilan'])) {
        $pesan = 'Tanggal penjemputan tidak valid.';
    } elseif ($f['tanggal_pengambilan'] < date('Y-m-d')) {
        $pesan = 'Tanggal penjemputan tidak boleh sebelum hari ini.';
    } else {
        $jumlah = round((float) $f['jumlah_liter'], 2);

        if ($modeEdit) {
            jalankan($db, "UPDATE data_minyak SET nomor_telepon = ?, jumlah_liter = ?, alamat_pengambilan = ?, tanggal_pengambilan = ?, catatan = ? WHERE id = ? AND user_id = ? AND status = 'Menunggu'", [$f['nomor_telepon'], $jumlah, $f['alamat_pengambilan'], $f['tanggal_pengambilan'], $f['catatan'], $id, $userId]);
            set_flash('Pengajuan #' . $id . ' berhasil diperbarui.');
            redirect('./?page=detail&id=' . $id);
        }

        $ok = $db->insert('data_minyak', [
            'user_id' => $userId,
            'nomor_telepon' => $f['nomor_telepon'],
            'jumlah_liter' => $jumlah,
            'alamat_pengambilan' => $f['alamat_pengambilan'],
            'tanggal_pengambilan' => $f['tanggal_pengambilan'],
            'status' => 'Menunggu',
            'catatan' => $f['catatan'],
        ]);

        if ($ok == 1) {
            set_flash('Pengajuan berhasil dikirim. Pantau statusnya pada menu Riwayat & Status.');
            redirect('./?page=riwayat');
        }
        $pesan = 'Gagal mengirim pengajuan. Silakan coba lagi.';
    }
}

$judul = $modeEdit ? 'Edit Pengajuan #' . $id : 'Ajukan Penjemputan';
?>

<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row">
        <div class="col-sm-6">
          <h1 class="mb-0 fs-3"><?= e($judul) ?></h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-end">
            <li class="breadcrumb-item"><a href="./">Home</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= e($judul) ?></li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">
      <?php tampil_alert($pesan, 'danger'); ?>

      <div class="row">
        <div class="col-lg-8">
          <div class="card card-success card-outline mb-4">
            <form method="post" action="./?page=<?= e($page) ?><?= $modeEdit ? '&amp;id=' . $id : '' ?>">
              <?= csrf_field() ?>

              <div class="card-body">
                <div class="row">
                  <div class="col-md-6 mb-3">
                    <label class="form-label" for="tanggal_pengambilan">Tanggal Penjemputan</label>
                    <input type="date" name="tanggal_pengambilan" id="tanggal_pengambilan" class="form-control" value="<?= e($f['tanggal_pengambilan']) ?>" min="<?= date('Y-m-d') ?>" required>
                  </div>

                  <div class="col-md-6 mb-3">
                    <label class="form-label" for="jumlah_liter">Jumlah Minyak Jelantah (liter)</label>
                    <div class="input-group">
                      <input type="number" name="jumlah_liter" id="jumlah_liter" class="form-control" value="<?= e($f['jumlah_liter']) ?>" min="0.01" max="1000" step="0.01" required>
                      <span class="input-group-text">L</span>
                    </div>
                  </div>

                  <div class="col-md-6 mb-3">
                    <label class="form-label" for="nomor_telepon">Nomor Telepon / WhatsApp</label>
                    <input type="text" name="nomor_telepon" id="nomor_telepon" class="form-control" value="<?= e($f['nomor_telepon']) ?>" maxlength="20" placeholder="08xxxxxxxxxx" required>
                  </div>

                  <div class="col-12 mb-3">
                    <label class="form-label" for="alamat_pengambilan">Alamat Penjemputan</label>
                    <textarea name="alamat_pengambilan" id="alamat_pengambilan" class="form-control" rows="3" placeholder="Tulis alamat lengkap beserta patokan" required><?= e($f['alamat_pengambilan']) ?></textarea>
                  </div>

                  <div class="col-12">
                    <label class="form-label" for="catatan">Catatan Tambahan <span class="text-secondary">(opsional)</span></label>
                    <textarea name="catatan" id="catatan" class="form-control" rows="2" placeholder="Contoh: minyak dalam 3 jerigen, titip di pos satpam"><?= e($f['catatan']) ?></textarea>
                  </div>
                </div>
              </div>

              <div class="card-footer">
                <button type="submit" class="btn btn-success">
                  <i class="bi bi-send"></i> <?= $modeEdit ? 'Simpan Perubahan' : 'Kirim Pengajuan' ?>
                </button>
                <a href="./?page=<?= $modeEdit ? 'detail&amp;id=' . $id : 'riwayat' ?>" class="btn btn-outline-secondary">Batal</a>
              </div>
            </form>
          </div>
        </div>

        <!-- Alur Pengajuan -->
        <div class="col-lg-4">
          <div class="card mb-4">
            <div class="card-header">
              <h3 class="card-title">Alur Pengajuan</h3>
            </div>

            <ul class="list-group list-group-flush application-flow">
              <li class="list-group-item">
                <?= badge_status('Menunggu') ?>
                <span class="application-flow-text">Pengajuan terkirim, menunggu admin.</span>
              </li>
              <li class="list-group-item">
                <?= badge_status('Diproses') ?>
                <span class="application-flow-text">Admin memeriksa pengajuan.</span>
              </li>
              <li class="list-group-item">
                <?= badge_status('Dijadwalkan') ?>
                <span class="application-flow-text">Jadwal penjemputan dikonfirmasi.</span>
              </li>
              <li class="list-group-item">
                <?= badge_status('Selesai') ?>
                <span class="application-flow-text">Minyak sudah dijemput.</span>
              </li>
              <li class="list-group-item">
                <?= badge_status('Ditolak') ?>
                <span class="application-flow-text">Pengajuan tidak dapat dipenuhi.</span>
              </li>
            </ul>

            <div class="card-footer text-secondary small">
              Pengajuan hanya dapat diubah atau dibatalkan selama berstatus Menunggu.
            </div>
          </div>
        </div>
        <!-- Akhir Alur Pengajuan -->

      </div>
    </div>
  </div>
</main>