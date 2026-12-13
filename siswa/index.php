<?php
session_start();
require_once "../config/database.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $nama = trim($_POST["nama_siswa"]);
    $kode = strtoupper(trim($_POST["kode_quiz"]));

    if ($nama == "" || $kode == "") {
        $error = "Nama dan kode kuis wajib diisi!";
    } else {

        // Cari kuis berdasarkan kode
        $stmt = mysqli_prepare($conn,
            "SELECT id_quiz, judul_quiz, durasi
             FROM kuis
             WHERE kode_quiz = ?"
        );

        mysqli_stmt_bind_param($stmt, "s", $kode);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $kuis = mysqli_fetch_assoc($result);

        mysqli_stmt_close($stmt);

        if (!$kuis) {
            $error = "Kode kuis tidak ditemukan! Periksa kembali kode kamu.";
        } else {

            // Pastikan kuis sudah memiliki soal
            $cek = mysqli_prepare($conn,
                "SELECT COUNT(*) AS total
                 FROM soal
                 WHERE id_quiz = ?"
            );

            mysqli_stmt_bind_param($cek, "i", $kuis["id_quiz"]);
            mysqli_stmt_execute($cek);

            $hasil = mysqli_stmt_get_result($cek);
            $jumlah = mysqli_fetch_assoc($hasil);

            mysqli_stmt_close($cek);

            if ($jumlah["total"] < 1) {
                $error = "Kuis ini belum memiliki soal. Silakan hubungi dosen.";
            } else {

                // Simpan identitas peserta sementara di session
                session_regenerate_id(true);

                $_SESSION["nama_siswa"] = $nama;
                $_SESSION["id_quiz"] = $kuis["id_quiz"];
                $_SESSION["judul_quiz"] = $kuis["judul_quiz"];
                $_SESSION["durasi"] = $kuis["durasi"];

                header("Location: kerjakan.php");
                exit;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk ke Kuis - QuizKu</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/app.css">
</head>
<body class="auth-page">

<div class="auth-card">
    <a href="../index.php" class="logo"><span class="ic">🏆</span> QuizKu</a>

    <div style="font-size:46px;margin:6px 0 0;">👥</div>
    <h2>Masuk ke Kuis</h2>
    <p class="sub">Masukkan nama dan kode kuis untuk mulai mengerjakan.</p>

    <?php if ($error != ""): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>Nama Anda</label>
            <input type="text" name="nama_siswa" class="form-control"
                   placeholder="Contoh: Budi Santoso" maxlength="100" required>
        </div>

        <div class="form-group">
            <label>Kode Kuis</label>
            <input type="text" name="kode_quiz" class="form-control"
                   placeholder="Contoh: 264BD7" maxlength="20"
                   style="text-transform:uppercase;" required>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Mulai Quiz</button>
    </form>

    <a href="../index.php" class="back-link">← Kembali ke Beranda</a>
</div>

</body>
</html>
