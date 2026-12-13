<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["id_dosen"])) {
    header("Location: login.php");
    exit;
}

$id_quiz = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
$id_dosen = $_SESSION["id_dosen"];

// Pastikan kuis benar-benar milik dosen yang login
$stmt = mysqli_prepare($conn,
    "SELECT id_quiz, judul_quiz
     FROM kuis
     WHERE id_quiz = ? AND id_dosen = ?"
);

mysqli_stmt_bind_param($stmt, "ii", $id_quiz, $id_dosen);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$kuis = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$kuis) {
    die("Kuis tidak ditemukan atau bukan milik akun kamu.");
}

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $pertanyaan = trim($_POST["pertanyaan"]);
    $opsi_a = trim($_POST["opsi_a"]);
    $opsi_b = trim($_POST["opsi_b"]);
    $opsi_c = trim($_POST["opsi_c"]);
    $opsi_d = trim($_POST["opsi_d"]);
    $jawaban = $_POST["jawaban_benar"];
    $penjelasan = trim($_POST["penjelasan"]);

    $is_surprise = isset($_POST["is_surprise"]) ? 1 : 0;
    $bonus_poin = $is_surprise ? 10 : 0;

    if (
        $pertanyaan == "" ||
        $opsi_a == "" ||
        $opsi_b == "" ||
        $opsi_c == "" ||
        $opsi_d == "" ||
        $penjelasan == ""
    ) {
        $error = "Semua bagian soal wajib diisi!";
    } elseif (!in_array($jawaban, ["A", "B", "C", "D"], true)) {
        $error = "Pilih jawaban yang benar!";
    } else {

        $insert = mysqli_prepare($conn,
            "INSERT INTO soal
            (id_quiz, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d,
             jawaban_benar, penjelasan, is_surprise, bonus_poin)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $insert,
            "isssssssii",
            $id_quiz,
            $pertanyaan,
            $opsi_a,
            $opsi_b,
            $opsi_c,
            $opsi_d,
            $jawaban,
            $penjelasan,
            $is_surprise,
            $bonus_poin
        );

        if (mysqli_stmt_execute($insert)) {
            $success = "Soal berhasil ditambahkan!";
        } else {
            $error = "Gagal menyimpan soal. Silakan coba lagi.";
        }

        mysqli_stmt_close($insert);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Soal - QuizKu</title>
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

<main class="page">

    <a href="daftar_soal.php?id=<?= (int)$id_quiz ?>" class="back">← Kembali ke Daftar Soal</a>

    <div class="panel">

        <h1 class="page-title">＋ Tambah Soal Baru</h1>
        <p class="page-sub">
            Kuis: <strong><?= htmlspecialchars($kuis["judul_quiz"]) ?></strong>.
            Masukkan soal dan pilihan jawabannya.
        </p>

        <?php if ($error != ""): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success != ""): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <form method="POST">

            <div class="field">
                <label>Pertanyaan</label>
                <textarea name="pertanyaan" class="form-control"
                          placeholder="Contoh: Apa itu PHP?" required></textarea>
            </div>

            <div class="field">
                <label>Pilihan Jawaban</label>

                <?php foreach (["A", "B", "C", "D"] as $huruf): ?>
                    <div class="opt-row">
                        <input type="radio" name="jawaban_benar" value="<?= $huruf ?>"
                               title="Tandai sebagai jawaban benar" required>
                        <span class="opt-letter"><?= $huruf ?></span>
                        <input type="text" name="opsi_<?= strtolower($huruf) ?>" class="form-control"
                               placeholder="Jawaban <?= $huruf ?>" required>
                    </div>
                <?php endforeach; ?>

                <div class="hint">Klik bulatan di sebelah kiri untuk menandai jawaban yang benar.</div>
            </div>

            <div class="field">
                <label>Pembahasan</label>
                <textarea name="penjelasan" class="form-control"
                          placeholder="Berikan penjelasan singkat mengenai jawaban..." required></textarea>
            </div>

            <div class="surprise-box">
                <label>
                    <input type="checkbox" name="is_surprise" value="1">
                    ⭐ Jadikan Surprise Question (+10 poin)
                </label>
                <p>Soal khusus yang memberikan bonus poin jika dijawab benar.</p>
            </div>

            <button type="submit" class="btn btn-orange btn-r btn-block">Simpan Soal</button>

        </form>
    </div>
</main>

</body>
</html>
