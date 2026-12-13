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

// Pastikan kuis milik dosen yang sedang login
$stmt = $conn->prepare("
    SELECT id_quiz, judul_quiz, kode_quiz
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

// Ambil seluruh soal dari kuis
$stmt = $conn->prepare("
    SELECT *
    FROM soal
    WHERE id_quiz = ?
    ORDER BY id_soal ASC
");

$stmt->bind_param("i", $id_quiz);
$stmt->execute();

$result = $stmt->get_result();

$daftar_soal = [];

while ($row = $result->fetch_assoc()) {
    $daftar_soal[] = $row;
}

$stmt->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Soal - QuizKu</title>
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

    <a href="daftar_kuis.php" class="back">← Kembali Daftar Kuis</a>

    <div class="soal-head">
        <div>
            <h1 class="page-title">Soal: <?= htmlspecialchars($kuis["judul_quiz"]) ?></h1>
            <p class="page-sub" style="margin-bottom:0">
                Kelola soal dalam kuis ini. Kode kuis:
                <strong><?= htmlspecialchars($kuis["kode_quiz"]) ?></strong>
            </p>
        </div>
        <div class="chip">Total Soal: <?= count($daftar_soal) ?></div>
    </div>

    <?php if (count($daftar_soal) > 0): ?>

        <div class="panel" style="padding:8px 22px;">

            <?php foreach ($daftar_soal as $index => $soal): ?>

                <div class="soal-row">
                    <div class="soal-num"><?= $index + 1 ?></div>

                    <div class="soal-body">
                        <div class="soal-q"><?= nl2br(htmlspecialchars($soal["pertanyaan"])) ?></div>
                        <div class="soal-meta">
                            <span class="badge">Kunci: <?= htmlspecialchars($soal["jawaban_benar"]) ?></span>
                            <?php if ((int)$soal["is_surprise"] === 1): ?>
                                <span class="badge badge-star">⭐ Surprise +<?= (int)$soal["bonus_poin"] ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="soal-actions">
                        <a href="edit_soal.php?id=<?= (int)$soal["id_soal"] ?>"
                           class="btn btn-blue btn-r btn-sm">✏️ Edit</a>
                        <button type="button" class="btn btn-red btn-r btn-sm"
                                onclick="bukaHapus(<?= (int)$soal["id_soal"] ?>)">Hapus</button>
                    </div>
                </div>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="empty">
            <h2>Belum Ada Soal 🎯</h2>
            <p>Yuk, tambahkan soal pertama untuk kuis ini!</p>
        </div>

    <?php endif; ?>

    <div style="text-align:center; margin-top:22px;">
        <a href="tambah_soal.php?id=<?= $id_quiz ?>" class="btn btn-orange btn-r">＋ Tambah Soal</a>
    </div>

</main>

<!-- MODAL KONFIRMASI HAPUS SOAL -->
<div class="modal" id="modalHapus">
    <div class="modal-box">
        <button type="button" class="modal-x" onclick="tutupHapus()" aria-label="Tutup">×</button>
        <div class="modal-ic">🗑️</div>
        <h3>Yakin ingin menghapus soal ini?</h3>
        <p>Soal akan dihapus permanen dari kuis ini.</p>

        <div class="modal-actions">
            <button type="button" class="btn btn-ghost btn-r btn-sm" onclick="tutupHapus()">Batal</button>
            <a href="#" id="hapusLink" class="btn btn-red btn-r btn-sm">Ya, Hapus</a>
        </div>
    </div>
</div>

<script>
const modal = document.getElementById("modalHapus");

function bukaHapus(id) {
    document.getElementById("hapusLink").href = "hapus_soal.php?id=" + id;
    modal.classList.add("show");
}
function tutupHapus() {
    modal.classList.remove("show");
}
modal.addEventListener("click", function (e) {
    if (e.target === modal) tutupHapus();
});
document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") tutupHapus();
});
</script>

</body>
</html>
