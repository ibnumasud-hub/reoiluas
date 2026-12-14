<?php
if (!defined('REOIL_APP')) { header('Location: ./'); exit; }

// Hapus pengguna (DELETE)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) post('id', '0');
    if (!csrf_valid()) {
        set_flash('Permintaan tidak valid. Silakan ulangi.', 'danger');
    } elseif (post('aksi') !== 'hapus' || $id <= 0) {
        set_flash('Aksi tidak dikenali.', 'danger');
    } else {
        // pengajuan milik pengguna ikut terhapus (ON DELETE CASCADE di database)
        if ($db->del('users', ['id' => $id]) > 0) {
            set_flash('Pengguna berhasil dihapus beserta seluruh pengajuannya.');
        } else {
            set_flash('Pengguna tidak ditemukan atau gagal dihapus.', 'danger');
        }
    }
    redirect('./?page=pengguna');
}

$cari = isset($_GET['cari']) && is_string($_GET['cari']) ? trim($_GET['cari']) : '';
$param = [];
$sqlWhere = '';
if ($cari !== '') {
    $sqlWhere = 'WHERE u.nama LIKE ? OR u.email LIKE ? OR u.username LIKE ?';
    $like = '%' . $cari . '%';
    $param = [$like, $like, $like];
}

$pengguna = q($db,
    "SELECT u.id, u.nama, u.email, u.username, u.created_at,
            (SELECT COUNT(*) FROM data_minyak m WHERE m.user_id = u.id) AS jumlah_pengajuan
       FROM users u
       $sqlWhere
      ORDER BY u.id ASC", $param);
?>
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row">
        <div class="col-sm-6"><h1 class="mb-0 fs-3">Data Pengguna</h1></div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-end">
            <li class="breadcrumb-item"><a href="./">Home</a></li>
            <li class="breadcrumb-item active" aria-current="page">Data Pengguna</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">
      <?php tampil_flash(); ?>

      <div class="card">
        <div class="card-header">
          <form method="get" action="./" class="row g-2">
            <input type="hidden" name="page" value="pengguna">
            <div class="col-md-5">
              <input type="text" name="cari" value="<?= e($cari) ?>" class="form-control form-control-sm" placeholder="Cari nama, email, atau username...">
            </div>
            <div class="col-md-auto">
              <button class="btn btn-sm btn-outline-secondary" type="submit"><i class="bi bi-search"></i> Cari</button>
              <?php if ($cari !== ''): ?><a href="./?page=pengguna" class="btn btn-sm">Reset</a><?php endif; ?>
            </div>
          </form>
        </div>
        <div class="card-body p-0 table-responsive">
          <table class="table table-hover align-middle mb-0 text-center">
            <thead>
              <tr>
                <th style="width:50px">No.</th>
                <th>Nama</th>
                <th>Email</th>
                <th>Username</th>
                <th>Pengajuan</th>
                <th>Terdaftar</th>
                <th style="width:110px">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!$pengguna): ?>
                <tr><td colspan="7" class="text-center text-secondary py-4">Belum ada pengguna.</td></tr>
              <?php endif; ?>
              <?php foreach ($pengguna as $u): ?>
                <tr>
                  <td><?= (int) $u['id'] ?></td>
                  <td><?= e($u['nama']) ?></td>
                  <td><?= e($u['email']) ?></td>
                  <td><?= e($u['username']) ?></td>
                  <td><a href="./?page=pengajuan&amp;cari=<?= urlencode($u['nama']) ?>" class="badge text-bg-secondary text-decoration-none"><?= (int) $u['jumlah_pengajuan'] ?></a></td>
                  <td><?= e(tgl_indo($u['created_at'])) ?></td>
                  <td class="text-nowrap">
                    <a href="./?page=edit-pengguna&amp;id=<?= (int) $u['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                    <button type="button" class="btn btn-sm btn-outline-danger" title="Hapus"
                            data-bs-toggle="modal" data-bs-target="#modalHapus"
                            data-id="<?= (int) $u['id'] ?>" data-nama="<?= e($u['nama']) ?>"
                            data-jumlah="<?= (int) $u['jumlah_pengajuan'] ?>">
                      <i class="bi bi-trash"></i>
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="card-footer"><span class="text-secondary small">Total <?= count($pengguna) ?> pengguna</span></div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="modalHapus" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <form method="post" action="./?page=pengguna" class="modal-content">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="hapus">
        <input type="hidden" name="id" id="hapusId" value="">
        <div class="modal-header">
          <h5 class="modal-title">Hapus Pengguna</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          Yakin ingin menghapus pengguna <strong id="hapusNama"></strong>?
          <span id="hapusInfo" class="d-block text-danger mt-2"></span>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-danger">Ya, Hapus</button>
        </div>
      </form>
    </div>
  </div>
  <script>
    document.getElementById('modalHapus').addEventListener('show.bs.modal', function (ev) {
      var d = ev.relatedTarget.dataset;
      document.getElementById('hapusId').value = d.id;
      document.getElementById('hapusNama').textContent = d.nama;
      document.getElementById('hapusInfo').textContent = d.jumlah > 0
        ? d.jumlah + ' pengajuan milik pengguna ini juga akan ikut terhapus.' : '';
    });
  </script>
</main>
