<?php
session_start();
require_once "../config/database.php";

// Pastikan dosen sudah login
if (!isset($_SESSION["id_dosen"])) {
    header("Location: login.php");
    exit;
}

$id_dosen = $_SESSION["id_dosen"];
$username = $_SESSION["username"];

// Ambil daftar kuis milik dosen yang login
$stmt = mysqli_prepare($conn,
    "SELECT id_quiz, judul_quiz, kode_quiz, durasi
     FROM kuis
     WHERE id_dosen = ?
     ORDER BY id_quiz DESC"
);

mysqli_stmt_bind_param($stmt, "i", $id_dosen);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Dosen - QuizKu</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/app.css">
</head>
<body>

<header class="topbar">
    <a href="dashboard.php" class="logo"><span class="ic">🏆</span> QuizKu</a>
    <div class="user">
        Halo, <?= htmlspecialchars($_SESSION["username"] ?? "Dosen") ?>!
        <span class="avatar"><?= htmlspecialchars(substr($_SESSION["username"] ?? "D", 0, 1)) ?></span>
    </div>
</header>

<div class="app">

    <aside class="sidebar">
        <a href="dashboard.php" class="active">🏠 Dashboard</a>
        <a href="buat_kuis.php">📝 Buat Kuis</a>
        <a href="daftar_kuis.php">📚 Kelola Kuis</a>
        <a href="hasil.php">📊 Hasil</a>
        <a href="logout.php">🚪 Logout</a>
    </aside>

    <main class="main">

        <div class="welcome-row">
            <div>
                <h1 class="page-title">Selamat Datang, <?= htmlspecialchars($username) ?>!</h1>
                <p class="page-sub">Kelola kuis dan pantau hasilnya dengan mudah.</p>
            </div>
            <div class="welcome-art">🧑‍💻</div>
        </div>

        <div class="stats">
            <div class="stat-card">
                <div class="stat-icon ic-blue">🎓</div>
                <div class="label">Total Kuis</div>
                <div class="value"><?= mysqli_num_rows($result) ?></div>
            </div>
        </div>

        <h2 class="section-title">Menu Cepat</h2>
        <div class="quick-menu">
            <a href="buat_kuis.php" class="quick-card">
                <div class="qi">➕</div>
                <strong>Buat Kuis Baru</strong>
                <small>Mulai membuat kuis untuk peserta</small>
            </a>
            <a href="daftar_kuis.php" class="quick-card">
                <div class="qi">📚</div>
                <strong>Kelola Soal</strong>
                <small>Tambah dan edit soal kuis</small>
            </a>
            <a href="hasil.php" class="quick-card">
                <div class="qi">📈</div>
                <strong>Lihat Hasil</strong>
                <small>Periksa hasil kuis peserta</small>
            </a>
        </div>

        <h2 class="section-title" style="margin-top:28px;">Kuis Saya 📋</h2>

        <?php if (mysqli_num_rows($result) > 0): ?>

            <?php while ($kuis = mysqli_fetch_assoc($result)): ?>

                <div class="quiz-card">
                    <h3><?= htmlspecialchars($kuis["judul_quiz"]) ?></h3>

                    <div class="quiz-meta" style="margin-bottom:0;">
                        Kode: <strong><?= htmlspecialchars($kuis["kode_quiz"]) ?></strong>
                        &nbsp;|&nbsp;
                        Durasi: <?= (int)$kuis["durasi"] ?> menit
                    </div>
                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="empty">
                <div style="font-size:45px;">🎯</div>
                <h2>Belum Ada Kuis</h2>
                <p>Kamu belum membuat kuis. Yuk, buat kuis pertamamu!</p>
                <a href="buat_kuis.php" class="btn btn-orange btn-r">Buat Kuis</a>
            </div>

        <?php endif; ?>

    </main>
</div>

</body>
</html>

<?php
mysqli_stmt_close($stmt);
?>