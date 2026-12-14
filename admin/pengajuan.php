<?php
if (!defined('REOIL_APP')) { header('Location: ./'); exit; }

// Proses ubah status & hapus
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = post('aksi');
    $id = (int) post('id', '0');

    if (!csrf_valid()) {
        set_flash('Permintaan tidak valid. Silakan ulangi.', 'danger');
    } elseif ($id <= 0) {
        set_flash('ID pengajuan tidak valid.', 'danger');
    } elseif ($aksi === 'ubah_status') {
        $statusBaru = post('status_baru');

        if (!in_array($statusBaru, STATUS_LIST, true)) {
            set_flash('Status tidak valid.', 'danger');
        } elseif (!q1($db, "SELECT id FROM data_minyak WHERE id = ?", [$id])) {
            set_flash('Data pengajuan tidak ditemukan.', 'danger');
        } else {
            jalankan($db, "UPDATE data_minyak SET status = ? WHERE id = ?", [$statusBaru, $id]);
            set_flash('Status pengajuan #' . $id . ' diubah menjadi ' . $statusBaru . '.');
        }
    } elseif ($aksi === 'hapus') {
        if ($db->del('data_minyak', ['id' => $id]) > 0) {
            set_flash('Pengajuan #' . $id . ' berhasil dihapus.');
        } else {
            set_flash('Data tidak ditemukan atau gagal dihapus.', 'danger');
        }
    }

    // Kembali ke halaman yang sama (mempertahankan filter)
    redirect('./?' . http_build_query(array_filter([
        'page' => 'pengajuan',
        'status' => $_POST['filter_status'] ?? '',
        'cari' => $_POST['filter_cari'] ?? '',
        'hal' => $_POST['filter_hal'] ?? '',
    ], function ($v) {
        return is_string($v) && $v !== '';
    })));
}

// Ambil data (READ)
$filterStatus = isset($_GET['status']) && in_array($_GET['status'], STATUS_LIST, true) ? $_GET['status'] : '';
$cari = isset($_GET['cari']) && is_string($_GET['cari']) ? trim($_GET['cari']) : '';
$hal = max(1, (int) ($_GET['hal'] ?? 1));
$perHalaman = 10;

$where = [];
$param = [];

if ($filterStatus !== '') {
    $where[] = 'm.status = ?';
    $param[] = $filterStatus;
}

if ($cari !== '') {
    $where[] = '(u.nama LIKE ? OR m.alamat_pengambilan LIKE ? OR m.nomor_telepon LIKE ?)';
    $like = '%' . $cari . '%';
    array_push($param, $like, $like, $like);
}

$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$total = (int) (q1($db,
    "SELECT COUNT(*) AS total FROM data_minyak m LEFT JOIN users u ON m.user_id = u.id $sqlWhere",
    $param)['total'] ?? 0);

$offset = ($hal - 1) * $perHalaman;

// Nomor urut tampilan
$nomor = $offset + 1;

// Mengambil data berdasarkan ID terkecil ke terbesar
$data = q($db,
    "SELECT m.*, u.nama AS nama_pengguna
       FROM data_minyak m
       LEFT JOIN users u ON m.user_id = u.id
       $sqlWhere
      ORDER BY m.id ASC
      LIMIT $perHalaman OFFSET $offset", $param);

$queryUrl = array_filter([
    'page' => 'pengajuan',
    'status' => $filterStatus,
    'cari' => $cari
], function ($v) {
    return $v !== '';
});
?>

<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row">
        <div class="col-sm-6">
          <h1 class="mb-0 fs-3">Data Pengajuan Penjemputan</h1>
        </div>

        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-end">
            <li class="breadcrumb-item"><a href="./">Home</a></li>
            <li class="breadcrumb-item active" aria-current="page">Data Pengajuan</li>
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
          <form method="get" action="./" class="row g-2 align-items-center">
            <input type="hidden" name="page" value="pengajuan">

            <div class="col-md-4">
              <input type="text" name="cari" value="<?= e($cari) ?>" class="form-control form-control-sm" placeholder="Cari nama, alamat, atau telepon...">
            </div>

            <div class="col-md-3">
              <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua status</option>
                <?php foreach (STATUS_LIST as $s): ?>
                  <option value="<?= e($s) ?>" <?= $filterStatus === $s ? 'selected' : '' ?>>
                    <?= e($s) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-md-auto">
              <button class="btn btn-sm btn-outline-secondary" type="submit">
                <i class="bi bi-search"></i> Cari
              </button>

              <?php if ($cari !== '' || $filterStatus !== ''): ?>
                <a href="./?page=pengajuan" class="btn btn-sm">Reset</a>
              <?php endif; ?>
            </div>

            <div class="col-md text-md-end">
              <a href="./?page=tambah-pengajuan" class="btn btn-sm btn-success">
                <i class="bi bi-plus-lg"></i> Tambah Pengajuan
              </a>
            </div>
          </form>
        </div>

        <div class="card-body p-0 table-responsive">
          <table class="table table-hover align-middle mb-0 text-center">
            <thead>
              <tr>
                <th style="width:50px">No.</th>
                <th>Pengguna</th>
                <th>Telepon</th>
                <th>Jumlah</th>
                <th>Tanggal</th>
                <th>Alamat</th>
                <th style="width:170px">Status</th>
                <th style="width:150px" class="text-end">Aksi</th>
              </tr>
            </thead>

            <tbody>
              <?php if (!$data): ?>
                <tr>
                  <td colspan="8" class="text-center text-secondary py-4">
                    Tidak ada data pengajuan.
                  </td>
                </tr>
              <?php endif; ?>

              <?php foreach ($data as $m): ?>
                <tr>
                  <!-- Nomor urut tampilan, bukan ID database -->
                  <td><?= $nomor++ ?></td>

                  <td><?= e($m['nama_pengguna'] ?? '(pengguna dihapus)') ?></td>
                  <td><?= e($m['nomor_telepon']) ?></td>
                  <td><?= e(liter($m['jumlah_liter'])) ?> L</td>
                  <td><?= e(tgl_indo($m['tanggal_pengambilan'])) ?></td>

                  <td class="text-truncate" style="max-width:220px" title="<?= e($m['alamat_pengambilan']) ?>">
                    <?= e($m['alamat_pengambilan']) ?>
                  </td>

                  <td>
                    <form method="post" action="./?page=pengajuan" class="d-flex align-items-center gap-2">
                      <?= csrf_field() ?>

                      <input type="hidden" name="aksi" value="ubah_status">
                      <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                      <input type="hidden" name="filter_status" value="<?= e($filterStatus) ?>">
                      <input type="hidden" name="filter_cari" value="<?= e($cari) ?>">
                      <input type="hidden" name="filter_hal" value="<?= $hal > 1 ? $hal : '' ?>">

                      <select name="status_baru" class="form-select form-select-sm status-select status-<?= e(warna_status($m['status'])) ?>" onchange="this.form.submit()" aria-label="Ubah status">
                        <?php foreach (STATUS_LIST as $s): ?>
                          <option value="<?= e($s) ?>" <?= $m['status'] === $s ? 'selected' : '' ?>>
                            <?= e($s) ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                    </form>
                  </td>

                  <td class="text-end text-nowrap">
                    <a href="./?page=detail-pengajuan&amp;id=<?= (int) $m['id'] ?>" class="btn btn-sm btn-outline-secondary" title="Detail">
                      <i class="bi bi-eye"></i>
                    </a>

                    <a href="./?page=edit-pengajuan&amp;id=<?= (int) $m['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                      <i class="bi bi-pencil"></i>
                    </a>

                    <button type="button" class="btn btn-sm btn-outline-danger" title="Hapus"
                            data-bs-toggle="modal" data-bs-target="#modalHapus"
                            data-id="<?= (int) $m['id'] ?>"
                            data-nama="<?= e($m['nama_pengguna'] ?? '') ?> (<?= e(liter($m['jumlah_liter'])) ?> L)">
                      <i class="bi bi-trash"></i>
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div class="card-footer clearfix">
          <span class="text-secondary small">
            Menampilkan <?= count($data) ?> dari <?= $total ?> pengajuan
          </span>

          <?php paginasi($total, $perHalaman, $hal, $queryUrl); ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal konfirmasi hapus -->
  <div class="modal fade" id="modalHapus" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <form method="post" action="./?page=pengajuan" class="modal-content">
        <?= csrf_field() ?>

        <input type="hidden" name="aksi" value="hapus">
        <input type="hidden" name="id" id="hapusId" value="">
        <input type="hidden" name="filter_status" value="<?= e($filterStatus) ?>">
        <input type="hidden" name="filter_cari" value="<?= e($cari) ?>">
        <input type="hidden" name="filter_hal" value="<?= $hal > 1 ? $hal : '' ?>">

        <div class="modal-header">
          <h5 class="modal-title">Hapus Pengajuan</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>

        <div class="modal-body">
          Yakin ingin menghapus pengajuan <strong id="hapusNama"></strong>? Data tidak dapat dikembalikan.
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
      document.getElementById('hapusId').value = ev.relatedTarget.dataset.id;
      document.getElementById('hapusNama').textContent = '#' + ev.relatedTarget.dataset.id + ' - ' + ev.relatedTarget.dataset.nama;
    });
  </script>
</main>