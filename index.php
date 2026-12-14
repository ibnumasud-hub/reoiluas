
<?php
session_start();

// Tombol utama mengarah ke dashboard jika pengguna sudah login
$tujuan = 'login.php';
if (($_SESSION['role'] ?? '') === 'admin') {
    $tujuan = 'admin/';
} elseif (($_SESSION['role'] ?? '') === 'user') {
    $tujuan = 'user/';
}
$sudahLogin = $tujuan !== 'login.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ReOil - Pengajuan Penjemputan Minyak Goreng Bekas</title>
    <meta name="description" content="ReOil membantu masyarakat mengajukan penjemputan minyak goreng bekas (jelantah) secara online dan memantau statusnya.">
    <link rel="icon" type="image/png" href="assets/img/favicon.png">

    <style>
        :root {
            --hijau:#1f7a43;
            --hijau-tua:#165a31;
            --hijau-muda:#e8f4ec;
            --teks:#25302a;
            --abu:#5f6b64;
            --garis:#dfe8e2;
        }

        * { margin:0; padding:0; box-sizing:border-box; }

        body {
            font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;
            color:var(--teks);
            background:#f8faf8;
            line-height:1.6;
        }

        a { color:inherit; }
        .wrap { width:min(1080px,92%); margin:0 auto; }

        /* Navigasi */
        nav {
            background:#fff;
            border-bottom:1px solid var(--garis);
            position:sticky;
            top:0;
            z-index:10;
        }

        nav .wrap {
            display:flex;
            align-items:center;
            justify-content:space-between;
            padding:14px 0;
            gap:16px;
        }

        .logo {
            display:flex;
            align-items:center;
            gap:8px;
            font-size:22px;
            font-weight:700;
            color:var(--hijau);
            text-decoration:none;
        }

        .logo img { width:32px; height:32px; object-fit:contain; }

        .menu {
            display:flex;
            align-items:center;
            gap:22px;
            font-size:15px;
        }

        .menu a { text-decoration:none; color:var(--teks); }
        .menu a:hover { color:var(--hijau); }

        /* Tombol */
        .btn {
            display:inline-block;
            background:var(--hijau);
            color:#fff !important;
            padding:12px 26px;
            border-radius:8px;
            text-decoration:none;
            font-weight:600;
            font-size:15px;
            border:2px solid var(--hijau);
            transition:background .15s;
        }

        .btn:hover {
            background:var(--hijau-tua);
            border-color:var(--hijau-tua);
        }

        .btn.garis {
            background:transparent;
            color:var(--hijau) !important;
        }

        .btn.garis:hover { background:var(--hijau-muda); }
        .btn.kecil { padding:8px 18px; font-size:14px; }

        /* Hero */
        .hero {
            padding:84px 0 72px;
            background:linear-gradient(180deg,var(--hijau-muda),#f8faf8);
        }

        .hero .wrap {
            display:grid;
            grid-template-columns:1.15fr .85fr;
            gap:40px;
            align-items:center;
        }

        .hero h1 {
            font-size:clamp(28px,4.4vw,44px);
            line-height:1.2;
            color:var(--hijau-tua);
            margin-bottom:16px;
        }

        .hero p {
            color:var(--abu);
            font-size:17px;
            max-width:520px;
            margin-bottom:28px;
        }

        .hero .aksi { display:flex; gap:12px; flex-wrap:wrap; }
        .hero .gambar { text-align:center; }

        .hero .gambar img {
            width:min(260px,70%);
            filter:drop-shadow(0 12px 24px rgba(31,122,67,.25));
        }

        /* Section */
        section { padding:64px 0; }

        h2 {
            font-size:28px;
            color:var(--hijau-tua);
            margin-bottom:8px;
        }

        .sub {
            color:var(--abu);
            margin-bottom:32px;
            max-width:640px;
        }

        /* Cara Kerja */
        .kartu-grid {
            display:grid;
            grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
            gap:18px;
        }

        .kartu {
            background:#fff;
            border:1px solid var(--garis);
            border-radius:12px;
            padding:24px;
        }

        .kartu .no {
            width:38px;
            height:38px;
            border-radius:50%;
            background:var(--hijau);
            color:#fff;
            display:grid;
            place-items:center;
            font-weight:700;
            margin-bottom:14px;
        }

        .kartu h3 { font-size:17px; margin-bottom:6px; }
        .kartu p { color:var(--abu); font-size:14.5px; }

        /* Status Pengajuan */
        .alt {
            background:#fff;
            border-top:1px solid var(--garis);
            border-bottom:1px solid var(--garis);
        }

        .status {
            display:grid;
            grid-template-columns:repeat(5,minmax(0,1fr));
            gap:14px;
            align-items:stretch;
        }

        .status > div {
            display:flex;
            flex-direction:column;
            align-items:flex-start;
            min-width:0;
            min-height:125px;
            height:100%;
            padding:12px;
            border:1px solid var(--garis);
            border-radius:9px;
            background:#fbfdfb;
        }

        .status > div > b {
            display:flex;
            align-items:center;
            justify-content:center;
            width:100%;
            max-width:162px;
            min-width:0;
            height:28px;
            flex:0 0 28px;
            padding:0 8px;
            border-radius:999px;
            font-size:13px;
            line-height:1;
            margin-bottom:8px;
            color:#fff;
            text-align:center;
            white-space:nowrap;
            box-sizing:border-box;
        }

        .status > div > p {
            width:100%;
            flex:1;
            margin:0;
            color:var(--abu);
            font-size:13px;
            line-height:1.5;
            overflow-wrap:break-word;
        }

        .s1 { background:#d99a00; }
        .s2 { background:#0f8fa8; }
        .s3 { background:#2f66d0; }
        .s4 { background:#1f8a4c; }
        .s5 { background:#c9392f; }

        /* Footer */
        footer {
            text-align:center;
            padding:32px 16px;
            color:var(--abu);
            font-size:13.5px;
        }

        /* Tablet */
        @media (max-width:992px) {
            .status {
                grid-template-columns:repeat(2,minmax(0,1fr));
            }
        }

        /* HP */
        @media (max-width:760px) {
            .hero { padding:48px 0 40px; }

            .hero .wrap {
                grid-template-columns:1fr;
                text-align:center;
            }

            .hero p {
                margin-left:auto;
                margin-right:auto;
            }

            .hero .aksi { justify-content:center; }
            .hero .gambar { order:-1; }
            .hero .gambar img { width:120px; }
            .menu .tautan { display:none; }
        }

        @media (max-width:575px) {
            .status {
                grid-template-columns:1fr;
                gap:10px;
            }

            .status > div {
                min-height:110px;
                padding:10px;
            }
        }
    </style>
</head>
<body>

    <!-- Navigasi -->
    <nav>
        <div class="wrap">
            <a href="index.php" class="logo">
                <img src="assets/img/logo.png" alt="">ReOil
            </a>

            <div class="menu">
                <a href="#cara" class="tautan">Cara Kerja</a>
                <a href="#status" class="tautan">Status</a>

                <?php if ($sudahLogin): ?>
                    <a href="<?= $tujuan ?>" class="btn kecil">Dashboard</a>
                <?php else: ?>
                    <a href="login.php" class="tautan">Login</a>
                    <a href="register.php" class="btn kecil">Daftar</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Hero -->
    <header class="hero">
        <div class="wrap">
            <div>
                <h1>Pengajuan dan Penjemputan Minyak Goreng Bekas</h1>
                <p>
                    ReOil membantu masyarakat menyalurkan minyak jelantah dengan mudah: ajukan penjemputan
                    lewat formulir online, lalu pantau statusnya sampai selesai. Minyak bekas tidak lagi
                    dibuang sembarangan dan tidak mencemari lingkungan.
                </p>

                <div class="aksi">
                    <a href="<?= $tujuan ?>" class="btn">
                        <?= $sudahLogin ? 'Buka Dashboard' : 'Ajukan Sekarang' ?>
                    </a>

                    <?php if (!$sudahLogin): ?>
                        <a href="register.php" class="btn garis">Buat Akun</a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="gambar">
                <img src="assets/img/logo.png" alt="Logo daur ulang ReOil">
            </div>
        </div>
    </header>

    <!-- Cara Kerja -->
    <section id="cara">
        <div class="wrap">
            <h2>Cara Kerja</h2>
            <p class="sub">Empat langkah sederhana dari pengajuan sampai minyak dijemput.</p>

            <div class="kartu-grid">
                <div class="kartu">
                    <div class="no">1</div>
                    <h3>Daftar &amp; Login</h3>
                    <p>Buat akun gratis, lalu masuk ke halaman pengguna.</p>
                </div>

                <div class="kartu">
                    <div class="no">2</div>
                    <h3>Isi Formulir</h3>
                    <p>Tulis tanggal penjemputan, jumlah minyak, alamat, nomor telepon, dan catatan.</p>
                </div>

                <div class="kartu">
                    <div class="no">3</div>
                    <h3>Diproses Admin</h3>
                    <p>Admin memeriksa pengajuan dan menentukan jadwal penjemputan.</p>
                </div>

                <div class="kartu">
                    <div class="no">4</div>
                    <h3>Pantau Status</h3>
                    <p>Lihat riwayat dan perkembangan status pengajuan kapan saja.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Status Pengajuan -->
    <section id="status" class="alt">
        <div class="wrap">
            <h2>Status Pengajuan</h2>
            <p class="sub">Setiap pengajuan memiliki status yang diperbarui oleh admin.</p>

            <div class="status">
                <div>
                    <b class="s1">Menunggu</b>
                    <p>Pengajuan terkirim dan menunggu diperiksa.</p>
                </div>

                <div>
                    <b class="s2">Diproses</b>
                    <p>Admin sedang memeriksa pengajuan Anda.</p>
                </div>

                <div>
                    <b class="s3">Dijadwalkan</b>
                    <p>Jadwal penjemputan sudah ditetapkan.</p>
                </div>

                <div>
                    <b class="s4">Selesai</b>
                    <p>Minyak jelantah sudah dijemput.</p>
                </div>

                <div>
                    <b class="s5">Ditolak</b>
                    <p>Pengajuan belum dapat dipenuhi.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        &copy; <?= date('Y') ?> ReOil. Sistem Informasi Pengajuan dan Pengelolaan Penjemputan Minyak Goreng Bekas.
    </footer>

</body>
</html>