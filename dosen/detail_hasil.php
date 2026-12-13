<?php
session_start();
require_once "../config/database.php";

// Pastikan dosen sudah login
if (!isset($_SESSION["id_dosen"])) {
    header("Location: login.php");
    exit;
}

$id_dosen = (int) $_SESSION["id_dosen"];

// Ambil ID hasil dari URL
$id_hasil = isset($_GET["id"]) ? (int) $_GET["id"] : 0;

if ($id_hasil <= 0) {
    header("Location: hasil.php");
    exit;
}

// Ambil informasi hasil peserta
// Pastikan hasil tersebut milik dosen yang sedang login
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
    WHERE h.id_hasil = ?
    AND k.id_dosen = ?
");

$stmt->bind_param("ii", $id_hasil, $id_dosen);
$stmt->execute();

$result = $stmt->get_result();
$data_hasil = $result->fetch_assoc();
$stmt->close();

// Jika hasil tidak ditemukan atau bukan milik dosen ini
if (!$data_hasil) {
    echo "Data hasil kuis tidak ditemukan.";
    exit;
}

// Ambil detail jawaban peserta
$stmt_detail = $conn->prepare("
    SELECT
        d.id_detail,
        d.jawaban_peserta,
        d.is_benar,
        so.pertanyaan,
        so.opsi_a,
        so.opsi_b,
        so.opsi_c,
        so.opsi_d,
        so.jawaban_benar,
        so.penjelasan,
        so.is_surprise,
        so.bonus_poin
    FROM detail_hasil d
    JOIN soal so ON d.id_soal = so.id_soal
    WHERE d.id_hasil = ?
    ORDER BY d.id_detail ASC
");

$stmt_detail->bind_param("i", $id_hasil);
$stmt_detail->execute();

$result_detail = $stmt_detail->get_result();

$detail_soal = [];
$bonus_total = 0;

while ($row = $result_detail->fetch_assoc()) {
    $detail_soal[] = $row;

    // Hitung bonus dari Surprise Question yang dijawab benar
    if (
        (int) $row["is_benar"] === 1 &&
        (int) $row["is_surprise"] === 1
    ) {
        $bonus_total += (int) $row["bonus_poin"];
    }
}

$stmt_detail->close();

$total_soal = count($detail_soal);

function tampilkanJawaban($huruf, $item) {
    if (!$huruf) {
        return "Tidak dijawab";
    }

    $kolom = "opsi_" . strtolower($huruf);

    return $huruf . ". " . ($item[$kolom] ?? "");
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Hasil Peserta - QuizKu</title>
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

    <a href="hasil.php" class="back">← Kembali ke Hasil Kuis</a>

    <div class="panel" style="margin-bottom:18px;">
        <div class="detail-head">
            <h1 class="page-title" style="font-size:20px;">📋 Detail Jawaban</h1>
            <div class="chip chip-score">Skor: <?= number_format((float) $data_hasil["skor_akhir"], 2) ?></div>
        </div>

        <div class="chips">
            <div class="chip"><span class="dot dot-ok"></span>Benar: <?= (int) $data_hasil["jumlah_benar"] ?></div>
            <div class="chip"><span class="dot dot-no"></span>Salah: <?= (int) $data_hasil["jumlah_salah"] ?></div>
            <div class="chip">🔥 Streak: <?= (int) $data_hasil["streak_tertinggi"] ?></div>
            <?php if ($bonus_total > 0): ?>
                <div class="chip">⭐ Bonus: +<?= $bonus_total ?> poin</div>
            <?php endif; ?>
        </div>

        <div class="info-grid">
            <div><span>Nama Peserta</span><strong><?= htmlspecialchars($data_hasil["nama_siswa"]) ?></strong></div>
            <div><span>Judul Kuis</span><strong><?= htmlspecialchars($data_hasil["judul_quiz"]) ?></strong></div>
            <div><span>Kode Kuis</span><strong><?= htmlspecialchars($data_hasil["kode_quiz"]) ?></strong></div>
            <div><span>Waktu Selesai</span><strong><?= htmlspecialchars($data_hasil["waktu_selesai"]) ?></strong></div>
        </div>
    </div>

    <?php if ($total_soal > 0): ?>

        <?php foreach ($detail_soal as $index => $item): ?>

            <?php
                $jawaban_peserta = $item["jawaban_peserta"];
                $jawaban_benar = $item["jawaban_benar"];

                $status_benar = (int) $item["is_benar"] === 1;

                $kelas_status = $status_benar
                    ? "benar"
                    : ($jawaban_peserta === null ? "kosong" : "salah");

                $teks_status = $status_benar
                    ? "Benar"
                    : ($jawaban_peserta === null ? "Tidak Dijawab" : "Salah");
            ?>

            <article class="answer-card">

                <h4>
                    <?= $index + 1 ?>. <?= nl2br(htmlspecialchars($item["pertanyaan"])) ?>
                    <?php if ((int) $item["is_surprise"] === 1): ?>
                        <span class="badge badge-star">⭐ Surprise</span>
                    <?php endif; ?>
                </h4>

                <?php if ($status_benar): ?>

                    <div class="ans ans-key">
                        <b>Jawaban Peserta (Benar)</b>
                        <?= htmlspecialchars(tampilkanJawaban($jawaban_peserta, $item)) ?>
                    </div>

                <?php else: ?>

                    <div class="ans <?= $jawaban_peserta === null ? 'ans-empty' : 'ans-bad' ?>">
                        <b>Jawaban Peserta (<?= $teks_status ?>)</b>
                        <?= htmlspecialchars(tampilkanJawaban($jawaban_peserta, $item)) ?>
                    </div>

                    <div class="ans ans-key">
                        <b>Kunci Jawaban</b>
                        <?= htmlspecialchars(tampilkanJawaban($jawaban_benar, $item)) ?>
                    </div>

                <?php endif; ?>

                <?php if ((int) $item["is_surprise"] === 1 && $status_benar): ?>
                    <div class="bonus-note">
                        ⭐ Peserta mendapatkan bonus +<?= (int) $item["bonus_poin"] ?> poin!
                    </div>
                <?php endif; ?>

                <?php if (!empty($item["penjelasan"])): ?>
                    <div class="explain">
                        <strong>💡 Pembahasan:</strong><br>
                        <?= nl2br(htmlspecialchars($item["penjelasan"])) ?>
                    </div>
                <?php endif; ?>

            </article>

        <?php endforeach; ?>

    <?php else: ?>

        <div class="empty">
            Belum ada detail jawaban yang tersimpan untuk hasil ini.
        </div>

    <?php endif; ?>

</main>

</body>
</html>
