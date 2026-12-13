<?php
session_start();
require_once "../config/database.php";

// Pastikan dosen sudah login
if (!isset($_SESSION["id_dosen"])) {
    header("Location: login.php");
    exit;
}

$error = "";
$success = "";
$kode_berhasil = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $judul = trim($_POST["judul_quiz"]);
    $durasi = (int) $_POST["durasi"];
    

    if ($judul == "") {
        $error = "Judul kuis tidak boleh kosong!";
    } elseif ($durasi < 1 || $durasi > 300) {
        $error = "Durasi harus antara 1 sampai 300 menit!";
    } else {

        // Membuat kode kuis otomatis dan unik
        do {
            $kode = strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));

            $cek = mysqli_prepare($conn,
                "SELECT id_quiz FROM kuis WHERE kode_quiz = ?"
            );

            mysqli_stmt_bind_param($cek, "s", $kode);
            mysqli_stmt_execute($cek);
            $hasil_cek = mysqli_stmt_get_result($cek);

            $kode_ada = mysqli_num_rows($hasil_cek) > 0;

            mysqli_stmt_close($cek);

        } while ($kode_ada);

        // Simpan kuis ke database
        $stmt = mysqli_prepare($conn,
            "INSERT INTO kuis (id_dosen, judul_quiz, kode_quiz, durasi)
             VALUES (?, ?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "issi",
            $_SESSION["id_dosen"],
            $judul,
            $kode,
            $durasi
        );

        if (mysqli_stmt_execute($stmt)) {
            $success = "Kuis berhasil dibuat!";
            $kode_berhasil = $kode;
        } else {
            $error = "Kuis gagal dibuat. Silakan coba lagi.";
        }

        mysqli_stmt_close($stmt);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Kuis - QuizKu</title>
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
        <a href="buat_kuis.php" class="active">📝 Buat Kuis</a>
        <a href="daftar_kuis.php">📚 Kelola Kuis</a>
        <a href="hasil.php">📊 Hasil</a>
        <a href="logout.php">🚪 Logout</a>
    </aside>

    <main class="main">

        <h1 class="page-title">Buat Kuis Baru</h1>
        <p class="page-sub">Isi informasi kuis yang ingin kamu buat.</p>

        <div class="panel panel-narrow">

            <?php if ($error != ""): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if ($success != ""): ?>

                <div class="alert alert-success"><strong><?= htmlspecialchars($success) ?></strong></div>

                <div class="code-box">
                    <span class="cb-ic">🔑</span>
                    <div>
                        <div class="cb-label">Kode kuis kamu</div>
                        <div class="cb-code" id="kodeKuis"><?= htmlspecialchars($kode_berhasil) ?></div>
                        <small>Bagikan kode ini kepada peserta.</small>
                    </div>
                    <button type="button" class="btn btn-blue btn-r btn-sm" onclick="salinKode()">📋 Salin</button>
                </div>

                <div class="actions">
                    <a href="daftar_kuis.php" class="btn btn-orange btn-r">Lanjut Kelola Soal →</a>
                    <a href="buat_kuis.php" class="btn btn-ghost btn-r">Buat Kuis Lagi</a>
                </div>

            <?php else: ?>

                <form method="POST">
                    <div class="field">
                        <label>Judul Kuis</label>
                        <input type="text" name="judul_quiz" class="form-control"
                               placeholder="Contoh: Kuis Pemrograman Web" maxlength="100" required>
                    </div>

                    <div class="field">
                        <label>Durasi Pengerjaan (Menit)</label>
                        <input type="number" name="durasi" class="form-control"
                               placeholder="Contoh: 30" min="1" max="300" required>
                    </div>

                    <button type="submit" class="btn btn-orange btn-r btn-block">Buat Kuis Sekarang →</button>
                </form>

            <?php endif; ?>

        </div>
    </main>
</div>

<script>
function salinKode() {
    const kode = document.getElementById("kodeKuis").innerText.trim();

    navigator.clipboard.writeText(kode)
        .then(() => alert("Kode kuis berhasil disalin!"))
        .catch(() => alert("Gagal menyalin kode. Silakan salin secara manual."));
}
</script>

</body>
</html>
