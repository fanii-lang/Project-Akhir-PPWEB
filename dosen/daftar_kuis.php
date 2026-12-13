<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["id_dosen"])) {
    header("Location: login.php");
    exit;
}

$id_dosen = (int) $_SESSION["id_dosen"];

// Token keamanan untuk proses hapus kuis
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION["csrf_token"];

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
    <title>Daftar Kuis - QuizKu</title>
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

        <h1 class="page-title">Kelola Soal Kuis 📚</h1>
        <p class="page-sub">Pilih kuis yang ingin kamu lihat, edit, atau hapus.</p>

        <?php if (isset($_GET["status"]) && $_GET["status"] === "hapus_berhasil"): ?>
            <div class="alert alert-success">
                Kuis berhasil dihapus beserta soal dan riwayat hasilnya.
            </div>
        <?php elseif (isset($_GET["status"]) && $_GET["status"] === "hapus_gagal"): ?>
            <div class="alert alert-error">
                Kuis gagal dihapus. Silakan coba lagi.
            </div>
        <?php endif; ?>

        <?php if (mysqli_num_rows($result) > 0): ?>

            <?php while ($kuis = mysqli_fetch_assoc($result)): ?>

                <div class="quiz-card">
                    <h3><?= htmlspecialchars($kuis["judul_quiz"]) ?></h3>

                    <div class="quiz-meta">
                        Kode: <strong><?= htmlspecialchars($kuis["kode_quiz"]) ?></strong>
                        &nbsp;|&nbsp;
                        Durasi: <?= (int)$kuis["durasi"] ?> menit
                    </div>

                    <div class="actions">
                        <a href="edit_kuis.php?id=<?= (int)$kuis["id_quiz"] ?>"
                           class="btn btn-blue btn-r btn-sm">✏️ Edit Kuis</a>
                        <a href="daftar_soal.php?id=<?= (int)$kuis["id_quiz"] ?>"
                           class="btn btn-blue btn-r btn-sm">Lihat &amp; Edit Soal</a>
                        <button type="button" class="btn btn-red btn-r btn-sm"
                                onclick="bukaHapus(<?= (int)$kuis["id_quiz"] ?>)">🗑️ Hapus Kuis</button>
                    </div>
                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="empty">
                <h2>Belum Ada Kuis 🎯</h2>
                <p>Kamu belum membuat kuis.</p>
                <a href="buat_kuis.php" class="btn btn-orange btn-r">Buat Kuis Sekarang</a>
            </div>

        <?php endif; ?>

    </main>
</div>

<!-- MODAL KONFIRMASI HAPUS -->
<div class="modal" id="modalHapus">
    <div class="modal-box">
        <button type="button" class="modal-x" onclick="tutupHapus()" aria-label="Tutup">×</button>
        <div class="modal-ic">🗑️</div>
        <h3>Yakin ingin menghapus kuis ini?</h3>
        <p>Semua soal dan riwayat hasil peserta juga akan terhapus permanen.</p>

        <form action="hapus_kuis.php" method="POST" class="modal-actions">
            <input type="hidden" name="id_quiz" id="hapusId" value="">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
            <button type="button" class="btn btn-ghost btn-r btn-sm" onclick="tutupHapus()">Batal</button>
            <button type="submit" class="btn btn-red btn-r btn-sm">Ya, Hapus</button>
        </form>
    </div>
</div>

<script>
const modal = document.getElementById("modalHapus");

function bukaHapus(id) {
    document.getElementById("hapusId").value = id;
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

<?php
mysqli_stmt_close($stmt);
?>
