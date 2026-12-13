<?php
session_start();
require_once "../config/database.php";

// Pastikan hasil kuis tersedia
if (!isset($_SESSION["id_hasil"])) {
    header("Location: index.php");
    exit;
}

$id_hasil = (int) $_SESSION["id_hasil"];
$bonus_total = (int) ($_SESSION["bonus_total"] ?? 0);
$jawaban_peserta = $_SESSION["jawaban_peserta"] ?? [];

// Ambil data hasil
$stmt = $conn->prepare("
    SELECT h.*, s.nama_siswa, k.judul_quiz
    FROM hasil h
    JOIN siswa s ON h.id_siswa = s.id_siswa
    JOIN kuis k ON h.id_quiz = k.id_quiz
    WHERE h.id_hasil = ?
");

$stmt->bind_param("i", $id_hasil);
$stmt->execute();

$result = $stmt->get_result();
$hasil = $result->fetch_assoc();

$stmt->close();

if (!$hasil) {
    echo "Data hasil kuis tidak ditemukan.";
    exit;
}

// Ambil soal dan pembahasan
$id_quiz = (int) $hasil["id_quiz"];

$stmt = $conn->prepare("
    SELECT id_soal, pertanyaan, opsi_a, opsi_b, opsi_c, opsi_d,
           jawaban_benar, penjelasan, is_surprise
    FROM soal
    WHERE id_quiz = ?
    ORDER BY id_soal ASC
");

$stmt->bind_param("i", $id_quiz);
$stmt->execute();

$result_soal = $stmt->get_result();
$daftar_soal = [];

while ($row = $result_soal->fetch_assoc()) {
    $daftar_soal[] = $row;
}

$stmt->close();

$skor = (float) $hasil["skor_akhir"];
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

<header class="siswa-top">
    <a href="../index.php" class="logo"><span class="ic">🏆</span> QuizKu</a>
</header>

<main class="quiz-page">

    <!-- TAMPILAN 1: HASIL AKHIR -->
    <section id="viewHasil" class="result-hero">
        <div class="trophy">🏆</div>
        <h1>Selamat! 🎉</h1>
        <p class="muted">
            <?= htmlspecialchars($hasil["nama_siswa"]) ?> &middot;
            <?= htmlspecialchars($hasil["judul_quiz"]) ?>
        </p>

        <p style="margin-top:14px;font-weight:600;">Skor Akhir Kamu</p>
        <div class="big-score"><?= number_format($skor, 0) ?></div>

        <div class="streak-pill">🔥 Answer Streak: <?= (int) $hasil["streak_tertinggi"] ?></div>

        <?php if ($bonus_total > 0): ?>
            <div><span class="bonus-pill">⭐ Bonus Surprise: +<?= $bonus_total ?> poin</span></div>
        <?php endif; ?>

        <div class="result-actions">
            <button type="button" class="btn btn-primary btn-r" onclick="tampil('detail')">Lihat Detail Jawaban</button>
            <a href="../index.php" class="btn btn-orange btn-r">Kembali ke Beranda</a>
        </div>
    </section>

    <!-- TAMPILAN 2: DETAIL JAWABAN -->
    <section id="viewDetail" class="hidden">

        <div class="panel" style="margin-bottom:16px;">
            <div class="detail-head">
                <h1 class="page-title" style="font-size:20px;">📊 Detail Jawaban</h1>
                <div class="chip chip-score">Skor: <?= number_format($skor, 0) ?></div>
            </div>
            <div class="chips">
                <div class="chip"><span class="dot dot-ok"></span>Benar: <?= (int) $hasil["jumlah_benar"] ?></div>
                <div class="chip"><span class="dot dot-no"></span>Salah: <?= (int) $hasil["jumlah_salah"] ?></div>
            </div>
        </div>

        <?php foreach ($daftar_soal as $index => $item): ?>

            <?php
            $id_soal = (string) $item["id_soal"];

            // Ambil jawaban peserta berdasarkan ID soal
            $pilihan = strtoupper(
                (string) ($jawaban_peserta[$id_soal] ?? "")
            );

            $huruf_benar = strtoupper($item["jawaban_benar"]);

            $opsi = [
                "A" => $item["opsi_a"],
                "B" => $item["opsi_b"],
                "C" => $item["opsi_c"],
                "D" => $item["opsi_d"]
            ];

            $benar = ($pilihan !== "" && $pilihan === $huruf_benar);
            ?>

            <article class="answer-card">

                <h4>
                    <?= $index + 1 ?>. <?= htmlspecialchars($item["pertanyaan"]) ?>
                    <?php if ((int) $item["is_surprise"] === 1): ?>
                        <span class="badge badge-star">⭐ Surprise</span>
                    <?php endif; ?>
                </h4>

                <?php if ($benar): ?>

                    <div class="ans ans-key">
                        <b>Jawaban Kamu (Benar)</b>
                        <?= $pilihan ?>. <?= htmlspecialchars($opsi[$pilihan]) ?>
                    </div>

                <?php else: ?>

                    <?php if (isset($opsi[$pilihan])): ?>
                        <div class="ans ans-bad">
                            <b>Jawaban Kamu (Salah)</b>
                            <?= $pilihan ?>. <?= htmlspecialchars($opsi[$pilihan]) ?>
                        </div>
                    <?php else: ?>
                        <div class="ans ans-empty">
                            <b>Jawaban Kamu (Tidak dijawab)</b>
                            Tidak dijawab
                        </div>
                    <?php endif; ?>

                    <div class="ans ans-key">
                        <b>Jawaban Benar</b>
                        <?= $huruf_benar ?>. <?= htmlspecialchars($opsi[$huruf_benar] ?? "") ?>
                    </div>

                <?php endif; ?>

                <div class="explain">
                    <strong>💡 Pembahasan:</strong><br>
                    <?= nl2br(htmlspecialchars(
                        $item["penjelasan"] ?: "Belum ada pembahasan untuk soal ini."
                    )) ?>
                </div>

            </article>

        <?php endforeach; ?>

        <div class="result-actions">
            <button type="button" class="btn btn-ghost btn-r" onclick="tampil('hasil')">‹ Kembali ke Skor</button>
            <a href="../index.php" class="btn btn-orange btn-r">Kembali ke Beranda</a>
        </div>

    </section>

</main>

<script>
function tampil(nama) {
    document.getElementById("viewHasil").classList.toggle("hidden", nama !== "hasil");
    document.getElementById("viewDetail").classList.toggle("hidden", nama !== "detail");
    window.scrollTo({ top: 0, behavior: "smooth" });
}
</script>

</body>
</html>
