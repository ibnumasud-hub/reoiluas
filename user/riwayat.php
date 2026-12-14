
<?php
if (!defined('REOIL_APP')) { header('Location: ./'); exit; }

// Batalkan (hapus) pengajuan sendiri yang masih Menunggu
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) post('id', '0');
    if (!csrf_valid()) {
        set_flash('Permintaan tidak valid. Silakan ulangi.', 'danger');
    } elseif (post('aksi') !== 'hapus' || $id <= 0) {
        set_flash('Aksi tidak dikenali.', 'danger');
    } elseif (jalankan($db, "DELETE FROM data_minyak WHERE id = ? AND user_id = ? AND status = 'Menunggu'", [$id, $userId]) > 0) {
        set_flash('Pengajuan #' . $id . ' berhasil dibatalkan.');
    } else {
        set_flash('Pengajuan tidak dapat dibatalkan (tidak ditemukan atau sudah diproses).', 'danger');
    }
    redirect('./?page=riwayat');
}

// Filter status
$filterStatus = isset($_GET['status']) && in_array($_GET['status'], STATUS_LIST, true) ? $_GET['status'] : '';
$hal = max(1, (int) ($_GET['hal'] ?? 1));
$perHalaman = 10;

$sqlWhere = 'WHERE user_id = ?';
$param = [$userId];

if ($filterStatus !== '') {
    $sqlWhere .= ' AND status = ?';
    $param[] = $filterStatus;
}

// Menghitung total data
$total = (int) (q1($db, "SELECT COUNT(*) AS total FROM data_minyak $sqlWhere", $param)['total'] ?? 0);

// Menghitung nomor urut tampilan
$offset = ($hal - 1) * $perHalaman;
$nomor = $offset + 1;

// Mengambil data berdasarkan ID asli, diurutkan dari terkecil ke terbesar
$data = q($db, "SELECT * FROM data_minyak $sqlWhere ORDER BY id ASC LIMIT $perHalaman OFFSET $offset", $param);

$queryUrl = array_filter(['page' => 'riwayat', 'status' => $filterStatus], function ($v) { return $v !== ''; });
?>

<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row">
        <div class="col-sm-6">
          <h1 class="mb-0 fs-3">Riwayat &amp; Status Pengajuan</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-end">
            <li class="breadcrumb-item"><a href="./">Home</a></li>
            <li class="breadcrumb-item active" aria-current="page">Riwayat</li>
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
            <input type="hidden" name="page" value="riwayat">
            <div class="col-md-3">
              <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua status</option>
                <?php foreach (STATUS_LIST as $s): ?>
                  <option value="<?= e($s) ?>" <?= $filterStatus === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md text-md-end">
              <a href="./?page=ajukan" class="btn btn-sm btn-success"><i class="bi bi-plus-lg"></i> Ajukan Penjemputan</a>
            </div>
          </form>
        </div>

        <div class="card-body p-0 table-responsive">
          <table class="table table-hover align-middle mb-0 text-center status-table">
            <thead>
              <tr>
                <th style="width:50px">No.</th>
                <th>Diajukan</th>
                <th>Jumlah</th>
                <th>Tgl. Jemput</th>
                <th>Alamat</th>
                <th>Status</th>
                <th style="width:140px" class="text-end">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!$data): ?>
                <tr>
                  <td colspan="7" class="text-center text-secondary py-4">
                    Belum ada pengajuan<?= $filterStatus !== '' ? ' dengan status ' . e($filterStatus) : '' ?>.
                  </td>
                </tr>
              <?php endif; ?>

              <?php foreach ($data as $m): ?>
                <tr>
                  <td><?= $nomor++ ?></td>
                  <td><?= e(tgl_indo($m['created_at'])) ?></td>
                  <td><?= e(liter($m['jumlah_liter'])) ?> L</td>
                  <td><?= e(tgl_indo($m['tanggal_pengambilan'])) ?></td>
                  <td class="text-truncate" style="max-width:240px" title="<?= e($m['alamat_pengambilan']) ?>"><?= e($m['alamat_pengambilan']) ?></td>
                  <td class="status-cell"><?= badge_status($m['status']) ?></td>
                  <td class="text-end text-nowrap">
                    <a href="./?page=detail&amp;id=<?= (int) $m['id'] ?>" class="btn btn-sm btn-outline-secondary" title="Detail">
                      <i class="bi bi-eye"></i>
                    </a>
                    <?php if ($m['status'] === 'Menunggu'): ?>
                      <a href="./?page=edit-ajuan&amp;id=<?= (int) $m['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                        <i class="bi bi-pencil"></i>
                      </a>
                      <button type="button" class="btn btn-sm btn-outline-danger" title="Batalkan" data-bs-toggle="modal" data-bs-target="#modalHapus" data-id="<?= (int) $m['id'] ?>">
                        <i class="bi bi-x-lg"></i>
                      </button>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div class="card-footer clearfix">
          <span class="text-secondary small">Menampilkan <?= count($data) ?> dari <?= $total ?> pengajuan</span>
          <?php paginasi($total, $perHalaman, $hal, $queryUrl); ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal konfirmasi pembatalan -->
  <div class="modal fade" id="modalHapus" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <form method="post" action="./?page=riwayat" class="modal-content">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="hapus">
        <input type="hidden" name="id" id="hapusId" value="">
        <div class="modal-header">
          <h5 class="modal-title">Batalkan Pengajuan</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          Yakin ingin membatalkan pengajuan <strong id="hapusNama"></strong>? Pengajuan akan dihapus.
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kembali</button>
          <button type="submit" class="btn btn-danger">Ya, Batalkan</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    document.getElementById('modalHapus').addEventListener('show.bs.modal', function (ev) {
      document.getElementById('hapusId').value = ev.relatedTarget.dataset.id;
      document.getElementById('hapusNama').textContent = '#' + ev.relatedTarget.dataset.id;
    });
  </script>
</main>