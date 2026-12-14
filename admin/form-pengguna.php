<?php
if (!defined('REOIL_APP')) { header('Location: ./'); exit; } // jangan dibuka langsung

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$user = $id > 0 ? q1($db, "SELECT id, nama, email, username FROM users WHERE id = ?", [$id]) : null;
if (!$user) {
    set_flash('Pengguna tidak ditemukan.', 'danger');
    redirect('./?page=pengguna');
}

$pesan = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = post('nama');
    $email = post('email');
    $username = post('username');
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $konfirmasi = isset($_POST['konfirmasi']) && is_string($_POST['konfirmasi']) ? $_POST['konfirmasi'] : '';

    // tampilkan kembali isian jika gagal
    $user['nama'] = $nama;
    $user['email'] = $email;
    $user['username'] = $username;

    if (!csrf_valid()) {
        $pesan = 'Permintaan tidak valid. Silakan ulangi.';
    } elseif ($nama === '' || $email === '' || $username === '') {
        $pesan = 'Nama, email, dan username wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan = 'Format email tidak valid.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]{4,20}$/', $username)) {
        $pesan = 'Username harus 4-20 karakter: huruf, angka, atau underscore.';
    } elseif ($password !== '' && strlen($password) < 8) {
        $pesan = 'Password baru minimal 8 karakter.';
    } elseif ($password !== $konfirmasi) {
        $pesan = 'Konfirmasi password tidak cocok.';
    } elseif (q1($db, "SELECT id FROM users WHERE (username = ? OR email = ?) AND id <> ?", [$username, $email, $id])) {
        $pesan = 'Email atau username sudah digunakan pengguna lain.';
    } else {
        $sql = "UPDATE users SET nama = ?, email = ?, username = ?";
        $param = [$nama, $email, $username];
        if ($password !== '') {
            $sql .= ", password = ?";
            $param[] = password_hash($password, PASSWORD_DEFAULT);
        }
        $param[] = $id;
        jalankan($db, $sql . " WHERE id = ?", $param);
        set_flash('Data pengguna berhasil diperbarui.');
        redirect('./?page=pengguna');
    }
}
?>
<main class="app-main">
  <div class="app-content-header">
    <div class="container-fluid">
      <div class="row">
        <div class="col-sm-6"><h1 class="mb-0 fs-3">Edit Pengguna</h1></div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-end">
            <li class="breadcrumb-item"><a href="./">Home</a></li>
            <li class="breadcrumb-item"><a href="./?page=pengguna">Data Pengguna</a></li>
            <li class="breadcrumb-item active" aria-current="page">Edit</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <div class="app-content">
    <div class="container-fluid">
      <?php tampil_alert($pesan, 'danger'); ?>
      <div class="card card-success card-outline">
        <form method="post" action="./?page=edit-pengguna&amp;id=<?= $id ?>" autocomplete="off">
          <?= csrf_field() ?>
          <div class="card-body">
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label" for="nama">Nama Lengkap</label>
                <input type="text" name="nama" id="nama" class="form-control" value="<?= e($user['nama']) ?>" maxlength="150" required>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label" for="email">Email</label>
                <input type="email" name="email" id="email" class="form-control" value="<?= e($user['email']) ?>" maxlength="190" required>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label" for="username">Username</label>
                <input type="text" name="username" id="username" class="form-control" value="<?= e($user['username']) ?>" pattern="[A-Za-z0-9_]{4,20}" required>
              </div>
              <div class="col-md-6"></div>
              <div class="col-md-6 mb-3">
                <label class="form-label" for="password">Password Baru <span class="text-secondary">(kosongkan jika tidak diganti)</span></label>
                <input type="password" name="password" id="password" class="form-control" minlength="8" autocomplete="new-password">
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label" for="konfirmasi">Konfirmasi Password Baru</label>
                <input type="password" name="konfirmasi" id="konfirmasi" class="form-control" minlength="8" autocomplete="new-password">
              </div>
            </div>
          </div>
          <div class="card-footer">
            <button type="submit" class="btn btn-success"><i class="bi bi-save"></i> Simpan</button>
            <a href="./?page=pengguna" class="btn btn-outline-secondary">Batal</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</main>
