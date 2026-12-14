<?php
require_once __DIR__ . '/includes/fungsi.php';
require_once __DIR__ . '/config/config.php';

// Jika sudah login, langsung arahkan ke dashboard sesuai peran
if (($_SESSION['role'] ?? '') === 'admin' && isset($_SESSION['admin_id'])) {
    redirect('admin/');
}
if (($_SESSION['role'] ?? '') === 'user' && isset($_SESSION['user_id'])) {
    redirect('user/');
}

$db = new Database();
$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = post('username');
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';

    if (!csrf_valid()) {
        $error = 'Sesi formulir kedaluwarsa. Silakan coba lagi.';
    } elseif ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $admin = q1($db, "SELECT * FROM admin WHERE username = ?", [$username]);

        if ($admin && password_verify($password, $admin['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_nama'] = $admin['nama'];
            $_SESSION['role'] = 'admin';
            redirect('admin/');
        }

        $user = q1($db, "SELECT * FROM users WHERE username = ?", [$username]);

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_nama'] = $user['nama'];
            $_SESSION['role'] = 'user';
            redirect('user/');
        }

        $error = 'Username atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | ReOil</title>
    <link rel="icon" type="image/png" href="assets/img/favicon.png">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="assets/css/adminlte.min.css">
    <link rel="stylesheet" href="assets/css/reoil.css">
</head>
<body class="login-page bg-body-secondary">
    <div class="login-box">
        <div class="login-logo">
            <a href="index.php" class="text-success text-decoration-none"><img src="assets/img/logo.png" alt="" width="36" class="me-1 align-text-bottom"><b>ReOil</b></a>
        </div>

        <div class="card">
            <div class="card-body login-card-body">
                <p class="login-box-msg">Silakan login ke akun Anda</p>

                <?php tampil_alert($error, 'danger'); ?>

                <form method="post" action="">
                    <?= csrf_field() ?>
                    <div class="input-group mb-3">
                        <input type="text" name="username" class="form-control" placeholder="Username" style="font-size: 14px;" value="<?= e($username) ?>" autocomplete="username" autofocus required>
                        <div class="input-group-text"><span class="bi bi-person"></span></div>
                    </div>

                    <div class="input-group mb-3">
                        <input type="password" name="password" id="password" class="form-control" placeholder="Password" style="font-size: 14px;" autocomplete="current-password" required>
                        <button type="button" class="input-group-text" id="togglePassword" aria-label="Tampilkan password">
                            <span class="bi bi-eye" id="eyeIcon"></span>
                        </button>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-success">Login</button>
                    </div>
                </form>

                <div class="d-flex justify-content-between align-items-center mt-3" style="font-size: 14px;">
                    <span>
                        Belum punya akun?<a href="register.php" style="text-decoration: none;"> Daftar</a>
                    </span>
                    <a href="lupa-password.php" style="text-decoration: none;">Lupa Password?</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('togglePassword').addEventListener('click', function () {
            var input = document.getElementById('password');
            var icon = document.getElementById('eyeIcon');
            var tampil = input.type === 'password';
            input.type = tampil ? 'text' : 'password';
            icon.className = tampil ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    </script>
</body>
</html>
