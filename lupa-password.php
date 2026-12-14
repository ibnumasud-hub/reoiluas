
<?php
require_once __DIR__ . '/includes/fungsi.php';
require_once __DIR__ . '/config/config.php';

$db = new Database();
$error = '';
$success = '';
$username = $email = '';

// Batasi percobaan: maksimal 5 kali per 15 menit per sesi
$batas = 5;
$jendela = 15 * 60;
$_SESSION['lupa_percobaan'] = array_filter($_SESSION['lupa_percobaan'] ?? [], function ($t) use ($jendela) {
    return $t > time() - $jendela;
});

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = post('username');
    $email = post('email');
    $baru = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $konfirmasi = isset($_POST['password_confirm']) && is_string($_POST['password_confirm']) ? $_POST['password_confirm'] : '';

    if (!csrf_valid()) {
        $error = 'Sesi formulir kedaluwarsa. Silakan coba lagi.';
    } elseif (count($_SESSION['lupa_percobaan']) >= $batas) {
        $error = 'Terlalu banyak percobaan. Silakan coba lagi dalam 15 menit.';
    } elseif ($username === '' || $email === '' || $baru === '' || $konfirmasi === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif (strlen($baru) < 8) {
        $error = 'Password baru minimal 8 karakter.';
    } elseif ($baru !== $konfirmasi) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        $user = q1($db, "SELECT id FROM users WHERE username = ? AND email = ?", [$username, $email]);

        if ($user) {
            jalankan($db, "UPDATE users SET password = ? WHERE id = ?", [password_hash($baru, PASSWORD_DEFAULT), $user['id']]);
            $_SESSION['lupa_percobaan'] = [];
            $success = 'Password berhasil diubah. Silakan login dengan password baru.';
            $username = $email = '';
        } else {
            $_SESSION['lupa_percobaan'][] = time();
            $error = 'Username dan email tidak cocok dengan data kami.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password | ReOil</title>
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/adminlte.min.css">
    <link rel="stylesheet" href="assets/css/reoil.css">

    <style>
        .toggle-password { cursor:pointer; }
        .toggle-password:hover { background:var(--bs-tertiary-bg); }
        .toggle-password:focus { outline:2px solid var(--bs-success); outline-offset:1px; z-index:3; }
    </style>
</head>
<body class="login-page bg-body-secondary">
    <div class="login-box">
        <div class="login-logo">
            <a href="index.php" class="text-success text-decoration-none"><img src="assets/img/logo.png" alt="" width="36" class="me-1 align-text-bottom"><b>ReOil</b></a>
        </div>

        <div class="card">
            <div class="card-body login-card-body">
                <p class="login-box-msg">Silahkan isi username dan email akun Anda, lalu buat password baru.</p>

                <?php tampil_alert($error, 'danger'); ?>

                <?php if ($success !== ''): ?>
                    <?php tampil_alert($success, 'success'); ?>
                    <div class="d-grid"><a href="login.php" class="btn btn-success">Ke Halaman Login</a></div>
                <?php else: ?>
                    <form method="post" action="">
                        <?= csrf_field() ?>

                        <div class="input-group mb-3">
                            <input type="text" name="username" class="form-control" placeholder="Username" style="font-size: 14px;" value="<?= e($username) ?>" autocomplete="username" autofocus required>
                            <div class="input-group-text"><span class="bi bi-person"></span></div>
                        </div>

                        <div class="input-group mb-3">
                            <input type="email" name="email" class="form-control" placeholder="Email terdaftar" style="font-size: 14px;" value="<?= e($email) ?>" required>
                            <div class="input-group-text"><span class="bi bi-envelope"></span></div>
                        </div>

                        <!-- Password Baru -->
                        <div class="input-group mb-3">
                            <input type="password" name="password" id="password" class="form-control" placeholder="Password baru (min. 8 karakter)" style="font-size: 14px;" minlength="8" autocomplete="new-password" required>
                            <button type="button" class="input-group-text toggle-password" data-target="password" aria-label="Tampilkan password" title="Tampilkan password">
                                <span class="bi bi-eye"></span>
                            </button>
                        </div>

                        <!-- Konfirmasi Password -->
                        <div class="input-group mb-3">
                            <input type="password" name="password_confirm" id="password_confirm" class="form-control" placeholder="Ulangi password baru" style="font-size: 14px;" minlength="8" autocomplete="new-password" required>
                            <button type="button" class="input-group-text toggle-password" data-target="password_confirm" aria-label="Tampilkan ulangi password" title="Tampilkan ulangi password">
                                <span class="bi bi-eye"></span>
                            </button>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-success">Ubah Password</button>
                        </div>
                    </form>

                    <p class="mt-3 mb-0 text-center" style="font-size: 14px;">Sudah ingat? <a href="login.php" style="text-decoration: none;">Kembali ke login</a></p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Script tampil/sembunyikan password -->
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
