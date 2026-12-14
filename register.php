
<?php
require_once __DIR__ . '/includes/fungsi.php';
require_once __DIR__ . '/config/config.php';

$db = new Database();
$error = '';
$success = '';
$nama = $email = $username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = post('nama');
    $email = post('email');
    $username = post('username');
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $konfirmasi = isset($_POST['password_confirm']) && is_string($_POST['password_confirm']) ? $_POST['password_confirm'] : '';

    if (!csrf_valid()) {
        $error = 'Sesi formulir kedaluwarsa. Silakan coba lagi.';
    } elseif ($nama === '' || $email === '' || $username === '' || $password === '' || $konfirmasi === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]{4,20}$/', $username)) {
        $error = 'Username harus 4-20 karakter: huruf, angka, dan underscore.';
    } elseif (strlen($password) < 8) {
        $error = 'Password minimal 8 karakter.';
    } elseif ($password !== $konfirmasi) {
        $error = 'Konfirmasi password tidak cocok.';
    } elseif (q1($db, "SELECT id FROM users WHERE username = ? OR email = ?", [$username, $email])
           || q1($db, "SELECT id FROM admin WHERE username = ?", [$username])) {
        $error = 'Username atau email sudah digunakan.';
    } else {
        $hasil = $db->insert('users', [
            'nama' => $nama,
            'email' => $email,
            'username' => $username,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'role' => 'user',
        ]);

        if ($hasil == 1) {
            $success = 'Pendaftaran berhasil. Silakan login menggunakan akun Anda.';
            $nama = $email = $username = '';
        } else {
            $error = 'Pendaftaran gagal. Silakan coba lagi.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar | ReOil</title>
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/adminlte.min.css">
    <link rel="stylesheet" href="assets/css/reoil.css">

    <style>
        .toggle-password { cursor:pointer; }
        .toggle-password:focus { outline:2px solid var(--bs-success); outline-offset:1px; z-index:3; }
    </style>
</head>
<body class="register-page bg-body-secondary">
    <div class="register-box">
        <div class="register-logo">
            <a href="index.php" class="text-success text-decoration-none"><img src="assets/img/logo.png" alt="" width="36" class="me-1 align-text-bottom"><b>ReOil</b></a>
        </div>

        <div class="card">
            <div class="card-body register-card-body">
                <p class="register-box-msg">Buat akun baru</p>

                <?php tampil_alert($error, 'danger'); ?>

                <?php if ($success !== ''): ?>
                    <?php tampil_alert($success, 'success'); ?>
                    <div class="d-grid"><a href="login.php" class="btn btn-success">Ke Halaman Login</a></div>
                <?php else: ?>
                    <form method="post" action="">
                        <?= csrf_field() ?>

                        <div class="input-group mb-3">
                            <input type="text" name="nama" class="form-control" placeholder="Nama lengkap" style="font-size: 14px;" value="<?= e($nama) ?>" maxlength="150" required>
                            <div class="input-group-text"><span class="bi bi-person"></span></div>
                        </div>

                        <div class="input-group mb-3">
                            <input type="email" name="email" class="form-control" placeholder="Email" style="font-size: 14px;" value="<?= e($email) ?>" maxlength="190" required>
                            <div class="input-group-text"><span class="bi bi-envelope"></span></div>
                        </div>

                        <div class="input-group mb-3">
                            <input type="text" name="username" class="form-control" placeholder="Username min. 4 huruf" style="font-size: 14px;" value="<?= e($username) ?>" pattern="[A-Za-z0-9_]{4,20}" minlength="4" maxlength="20" required>
                            <div class="input-group-text"><span class="bi bi-at"></span></div>
                        </div>

                        <!-- Password -->
                        <div class="input-group mb-3">
                            <input type="password" name="password" id="password" class="form-control" placeholder="Password (min. 8 karakter)" style="font-size: 14px;" minlength="8" autocomplete="new-password" required>
                            <button type="button" class="input-group-text toggle-password" data-target="password" aria-label="Tampilkan password" title="Tampilkan password">
                                <span class="bi bi-eye"></span>
                            </button>
                        </div>

                        <!-- Konfirmasi Password -->
                        <div class="input-group mb-3">
                            <input type="password" name="password_confirm" id="password_confirm" class="form-control" placeholder="Ulangi password" style="font-size: 14px;" minlength="8" autocomplete="new-password" required>
                            <button type="button" class="input-group-text toggle-password" data-target="password_confirm" aria-label="Tampilkan ulangi password" title="Tampilkan ulangi password">
                                <span class="bi bi-eye"></span>
                            </button>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-success">Daftar</button>
                        </div>
                    </form>

                    <p class="mt-3 mb-0 text-center" style="font-size: 14px;">Sudah punya akun? <a href="login.php" style="text-decoration: none;">Login di sini</a></p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- JavaScript Toggle Password -->
    <script>
        document.querySelectorAll('.toggle-password').forEach(function(button) {
            button.addEventListener('click', function() {
                const input = document.getElementById(this.dataset.target);
                const icon = this.querySelector('span');
                const tampil = input.type === 'password';

                input.type = tampil ? 'text' : 'password';
                icon.classList.toggle('bi-eye', !tampil);
                icon.classList.toggle('bi-eye-slash', tampil);

                this.setAttribute('aria-label', tampil ? 'Sembunyikan password' : 'Tampilkan password');
                this.setAttribute('title', tampil ? 'Sembunyikan password' : 'Tampilkan password');
            });
        });
    </script>
</body>
</html>