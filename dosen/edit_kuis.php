<?php
session_start();
require_once "../config/database.php";

// Pastikan dosen sudah login
if (!isset($_SESSION["id_dosen"])) {
    header("Location: login.php");
    exit;
}

$id_dosen = (int) $_SESSION["id_dosen"];
$id_quiz = isset($_GET["id"]) ? (int) $_GET["id"] : 0;

if ($id_quiz <= 0) {
    header("Location: daftar_kuis.php");
    exit;
}

// Ambil data kuis milik dosen
$stmt = $conn->prepare("
    SELECT id_quiz, judul_quiz, kode_quiz, durasi
    FROM kuis
    WHERE id_quiz = ? AND id_dosen = ?
");

$stmt->bind_param("ii", $id_quiz, $id_dosen);
$stmt->execute();

$kuis = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$kuis) {
    header("Location: daftar_kuis.php");
    exit;
}

$pesan_error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $judul_quiz = trim($_POST["judul_quiz"] ?? "");
    $durasi = (int) ($_POST["durasi"] ?? 0);

    if ($judul_quiz === "") {
        $pesan_error = "Judul kuis wajib diisi.";
    } elseif ($durasi < 1 || $durasi > 300) {
        $pesan_error = "Durasi harus antara 1 sampai 300 menit.";
    } else {

        $stmt = $conn->prepare("
            UPDATE kuis
            SET judul_quiz = ?, durasi = ?
            WHERE id_quiz = ? AND id_dosen = ?
        ");

        $stmt->bind_param(
            "siii",
            $judul_quiz,
            $durasi,
            $id_quiz,
            $id_dosen
        );

        if ($stmt->execute()) {
            $stmt->close();

            header("Location: daftar_kuis.php");
            exit;
        } else {
            $pesan_error = "Data kuis gagal diperbarui.";
            $stmt->close();
        }
    }

    $kuis["judul_quiz"] = $judul_quiz;
    $kuis["durasi"] = $durasi;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Kuis - QuizKu</title>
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
        <a href="daftar_kuis.php" class="active">📚 Kelola Kuis</a>
        <a href="hasil.php">📊 Hasil</a>
        <a href="logout.php">🚪 Logout</a>
    </aside>

    <main class="main">

        <a href="daftar_kuis.php" class="back">← Kembali ke Kelola Kuis</a>

        <h1 class="page-title">✏️ Edit Data Kuis</h1>
        <p class="page-sub">Ubah informasi kuis sesuai kebutuhanmu.</p>

        <div class="panel panel-narrow">

            <div class="code-box">
                <span class="cb-ic">🔑</span>
                <div>
                    <div class="cb-label">Kode kuis</div>
                    <div class="cb-code"><?= htmlspecialchars($kuis["kode_quiz"]) ?></div>
                    <small>Kode ini tidak berubah ketika data kuis diedit.</small>
                </div>
            </div>

            <?php if ($pesan_error !== ""): ?>
                <div class="alert alert-error"><?= htmlspecialchars($pesan_error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="field">
                    <label>Judul Kuis</label>
                    <input type="text" name="judul_quiz" class="form-control" maxlength="100"
                           value="<?= htmlspecialchars($kuis["judul_quiz"]) ?>" required>
                </div>

                <div class="field">
                    <label>Durasi (menit)</label>
                    <input type="number" name="durasi" class="form-control" min="1" max="300"
                           value="<?= (int)$kuis["durasi"] ?>" required>
                </div>

                <button type="submit" class="btn btn-orange btn-r btn-block">Simpan Perubahan</button>
            </form>

        </div>
    </main>
</div>

</body>
</html>
