<?php
if (!defined('REOIL_APP')) { header('Location: ./'); exit; } // jangan dibuka langsung

$modeEdit = ($page === 'edit-pengajuan');
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$pesan = '';

$lama = null;
if ($modeEdit) {
    $lama = $id > 0 ? q1($db, "SELECT * FROM data_minyak WHERE id = ?", [$id]) : null;
    if (!$lama) {
        set_flash('Data pengajuan tidak ditemukan.', 'danger');
        redirect('./?page=pengajuan');
    }
}

$daftarUser = q($db, "SELECT id, nama, username FROM users ORDER BY nama ASC");

// Nilai awal form
$f = [
    'user_id' => $lama['user_id'] ?? '',
    'nomor_telepon' => $lama['nomor_telepon'] ?? '',
    'jumlah_liter' => $lama ? (string) (float) $lama['jumlah_liter'] : '',
    'tanggal_pengambilan' => $lama['tanggal_pengambilan'] ?? date('Y-m-d'),
    'alamat_pengambilan' => $lama['alamat_pengambilan'] ?? '',
    'catatan' => $lama['catatan'] ?? '',
    'status' => $lama['status'] ?? 'Menunggu',
    'catatan_admin' => $lama['catatan_admin'] ?? '',
];

/* ---------- Simpan (CREATE / UPDATE) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($f as $k => $v) {
        $f[$k] = post($k, '');
    }
    $f['jumlah_liter'] = str_replace(',', '.', $f['jumlah_liter']);

    if (!csrf_valid()) {
        $pesan = 'Permintaan tidak valid. Silakan ulangi.';
    } elseif ((int) $f['user_id'] <= 0 || $f['nomor_telepon'] === '' || $f['jumlah_liter'] === ''
              || $f['alamat_pengambilan'] === '' || $f['tanggal_pengambilan'] === '') {
        $pesan = 'Pengguna, telepon, jumlah, tanggal, dan alamat wajib diisi.';
    } elseif (!preg_match('/^[0-9+()\-\s]{8,20}$/', $f['nomor_telepon'])) {
        $pesan = 'Nomor telepon tidak valid (8-20 karakter angka).';
    } elseif (!is_numeric($f['jumlah_liter']) || (float) $f['jumlah_liter'] <= 0 || (float) $f['jumlah_liter'] > 100000) {
        $pesan = 'Jumlah minyak harus lebih dari 0 liter.';
    } elseif (!tanggal_valid($f['tanggal_pengambilan'])) {
        $pesan = 'Tanggal penjemputan tidak valid.';
    } elseif (!in_array($f['status'], STATUS_LIST, true)) {
        $pesan = 'Status tidak valid.';
    } elseif (!q1($db, "SELECT id FROM users WHERE id = ?", [(int) $f['user_id']])) {
        $pesan = 'Pengguna tidak ditemukan.';
    } else {
        $data = [
            'user_id' => (int) $f['user_id'],
            'nomor_telepon' => $f['nomor_telepon'],
            'jumlah_liter' => round((float) $f['jumlah_liter'], 2),
            'alamat_pengambilan' => $f['alamat_pengambilan'],
            'tanggal_pengambilan' => $f['tanggal_pengambilan'],
            'status' => $f['status'],
            'catatan' => $f['catatan'],
            'catatan_admin' => $f['catatan_admin'],
        ];

        if ($modeEdit) {
            jalankan($db,
                "UPDATE data_minyak
                    SET user_id = ?, nomor_telepon = ?, jumlah_liter = ?, alamat_pengambilan = ?,
                        tanggal_pengambilan = ?, status = ?, catatan = ?, catatan_admin = ?
                  WHERE id = ?",
                array_merge(array_values($data), [$id]));
            set_flash('Pengajuan #' . $id . ' berhasil diperbarui.');
            redirect('./?page=pengajuan');
        } elseif ($db->insert('data_minyak', $data) == 1) {
            set_flash('Pengajuan baru berhasil ditambahkan.');
            redirect('./?page=pengajuan');
        } else {
            $pesan = 'Gagal menyimpan data pengajuan.';
        }
    }
}

$judul = $modeEdit ? 'Edit Pengajuan #' . $id : 'Tambah Pengajuan';
?>
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row">
        <div class="col-sm-6"><h1 class="mb-0 fs-3"><?= e($judul) ?></h1></div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-end">
            <li class="breadcrumb-item"><a href="./">Home</a></li>
            <li class="breadcrumb-item"><a href="./?page=pengajuan">Data Pengajuan</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= $modeEdit ? 'Edit' : 'Tambah' ?></li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">
      <?php tampil_alert($pesan, 'danger'); ?>

      <div class="card card-success card-outline">
        <form method="post" action="./?page=<?= e($page) ?><?= $modeEdit ? '&amp;id=' . $id : '' ?>">
          <?= csrf_field() ?>
          <div class="card-body">
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label" for="user_id">Pengguna</label>
                <select name="user_id" id="user_id" class="form-select" required>
                  <option value="">-- Pilih pengguna --</option>
                  <?php foreach ($daftarUser as $u): ?>
                    <option value="<?= (int) $u['id'] ?>" <?= (string) $f['user_id'] === (string) $u['id'] ? 'selected' : '' ?>>
                      <?= e($u['nama']) ?> (<?= e($u['username']) ?>)
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label" for="nomor_telepon">Nomor Telepon</label>
                <input type="text" name="nomor_telepon" id="nomor_telepon" class="form-control" value="<?= e($f['nomor_telepon']) ?>" maxlength="20" placeholder="08xxxxxxxxxx" required>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label" for="jumlah_liter">Jumlah Minyak (liter)</label>
                <input type="number" name="jumlah_liter" id="jumlah_liter" class="form-control" value="<?= e($f['jumlah_liter']) ?>" min="0.01" step="0.01" required>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label" for="tanggal_pengambilan">Tanggal Penjemputan</label>
                <input type="date" name="tanggal_pengambilan" id="tanggal_pengambilan" class="form-control" value="<?= e($f['tanggal_pengambilan']) ?>" required>
              </div>
              <div class="col-12 mb-3">
                <label class="form-label" for="alamat_pengambilan">Alamat Penjemputan</label>
                <textarea name="alamat_pengambilan" id="alamat_pengambilan" class="form-control" rows="3" required><?= e($f['alamat_pengambilan']) ?></textarea>
              </div>
              <div class="col-12 mb-3">
                <label class="form-label" for="catatan">Catatan Pengguna <span class="text-secondary">(opsional)</span></label>
                <textarea name="catatan" id="catatan" class="form-control" rows="2"><?= e($f['catatan']) ?></textarea>
              </div>
              <div class="col-md-4 mb-3">
                <label class="form-label" for="status">Status</label>
                <select name="status" id="status" class="form-select">
                  <?php foreach (STATUS_LIST as $s): ?>
                    <option value="<?= e($s) ?>" <?= $f['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-8 mb-3">
                <label class="form-label" for="catatan_admin">Keterangan Admin <span class="text-secondary">(opsional, terlihat oleh pengguna)</span></label>
                <input type="text" name="catatan_admin" id="catatan_admin" class="form-control" value="<?= e($f['catatan_admin']) ?>" maxlength="255" placeholder="Contoh: Dijemput hari Jumat pukul 10.00">
              </div>
            </div>
          </div>
          <div class="card-footer">
            <button type="submit" class="btn btn-success"><i class="bi bi-save"></i> Simpan</button>
            <a href="./?page=pengajuan" class="btn btn-outline-secondary">Batal</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</main>
