<?php
session_start();
require_once "../config/database.php";

// Pastikan dosen sudah login
if (!isset($_SESSION["id_dosen"])) {
    header("Location: login.php");
    exit;
}

$id_dosen = (int) $_SESSION["id_dosen"];

// Ambil seluruh hasil kuis milik dosen yang sedang login
$stmt = $conn->prepare("
    SELECT
        h.id_hasil,
        h.skor_akhir,
        h.jumlah_benar,
        h.jumlah_salah,
        h.streak_tertinggi,
        h.waktu_selesai,
        s.nama_siswa,
        k.judul_quiz,
        k.kode_quiz
    FROM hasil h
    JOIN siswa s ON h.id_siswa = s.id_siswa
    JOIN kuis k ON h.id_quiz = k.id_quiz
    WHERE k.id_dosen = ?
    ORDER BY h.waktu_selesai DESC
");

$stmt->bind_param("i", $id_dosen);
$stmt->execute();

$result = $stmt->get_result();

$daftar_hasil = [];

while ($row = $result->fetch_assoc()) {
    $daftar_hasil[] = $row;
}

$stmt->close();

// Hitung ringkasan hasil
$total_peserta = count($daftar_hasil);
$total_nilai = 0;

foreach ($daftar_hasil as $item) {
    $total_nilai += (float) $item["skor_akhir"];
}

$rata_rata = $total_peserta > 0
    ? $total_nilai / $total_peserta
    : 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hasil Kuis - QuizKu</title>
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
        <a href="dashboard.php">🏠 Dashboard</a>
        <a href="buat_kuis.php">📝 Buat Kuis</a>
        <a href="daftar_kuis.php">📚 Kelola Kuis</a>
        <a href="hasil.php" class="active">📊 Hasil</a>
        <a href="logout.php">🚪 Logout</a>
    </aside>

    <main class="main">

        <h1 class="page-title">📊 Hasil Kuis Peserta</h1>
        <p class="page-sub">Lihat nilai dan perkembangan peserta yang mengerjakan kuis kamu.</p>

        <div class="stats" style="max-width:520px;">
            <div class="stat-card">
                <div class="stat-icon ic-green">👥</div>
                <div class="label">Total Peserta Mengerjakan</div>
                <div class="value"><?= $total_peserta ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon ic-purple">📊</div>
                <div class="label">Rata-rata Nilai</div>
                <div class="value"><?= number_format($rata_rata, 2) ?></div>
            </div>
        </div>

        <div class="panel">
            <h2 style="margin-bottom:14px;">Daftar Hasil Peserta</h2>

            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Peserta</th>
                            <th>Judul Kuis</th>
                            <th>Kode</th>
                            <th>Nilai</th>
                            <th>Benar</th>
                            <th>Salah</th>
                            <th>Streak 🔥</th>
                            <th>Waktu Selesai</th>
                            <th>Detail</th>
                        </tr>
                    </thead>
                    <tbody>

                    <?php if ($total_peserta > 0): ?>

                        <?php foreach ($daftar_hasil as $index => $item): ?>

                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= htmlspecialchars($item["nama_siswa"]) ?></td>
                                <td><?= htmlspecialchars($item["judul_quiz"]) ?></td>
                                <td><?= htmlspecialchars($item["kode_quiz"]) ?></td>
                                <td><span class="score-pill"><?= number_format((float) $item["skor_akhir"], 2) ?></span></td>
                                <td><?= (int) $item["jumlah_benar"] ?></td>
                                <td><?= (int) $item["jumlah_salah"] ?></td>
                                <td><?= (int) $item["streak_tertinggi"] ?></td>
                                <td><?= date("d-m-Y H:i", strtotime($item["waktu_selesai"])) ?></td>
                                <td>
                                    <a href="detail_hasil.php?id=<?= (int) $item["id_hasil"] ?>"
                                       class="btn btn-blue btn-r btn-sm">Lihat Detail</a>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="10" class="tbl-empty">
                                Belum ada peserta yang mengerjakan kuis.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>
                </table>
            </div>
        </div>

    </main>
</div>

</body>
</html>
