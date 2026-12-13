<?php
session_start();
require_once "../config/database.php";

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"]);
    $password = $_POST["password"];
    $konfirmasi = $_POST["konfirmasi"];

    if (strlen($username) < 4) {
        $error = "Username minimal 4 karakter!";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter!";
    } elseif ($password !== $konfirmasi) {
        $error = "Konfirmasi password tidak cocok!";
    } else {
        // Periksa apakah username sudah digunakan
        $cek = mysqli_prepare($conn,
            "SELECT id_dosen FROM dosen WHERE username = ?"
        );

        mysqli_stmt_bind_param($cek, "s", $username);
        mysqli_stmt_execute($cek);

        $hasil = mysqli_stmt_get_result($cek);

        if (mysqli_num_rows($hasil) > 0) {
            $error = "Username sudah digunakan!";
        } else {
            // Amankan password sebelum disimpan
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = mysqli_prepare($conn,
                "INSERT INTO dosen (username, password) VALUES (?, ?)"
            );

            mysqli_stmt_bind_param($stmt, "ss", $username, $password_hash);

            if (mysqli_stmt_execute($stmt)) {
                $success = "Pendaftaran berhasil! Silakan login.";
            } else {
                $error = "Pendaftaran gagal. Silakan coba lagi.";
            }

            mysqli_stmt_close($stmt);
        }

        mysqli_stmt_close($cek);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Dosen - QuizKu</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/app.css">
</head>
<body class="auth-page">

<div class="auth-card">
    <a href="../index.php" class="logo"><span class="ic">🏆</span> QuizKu</a>
    <h2>Buat Akun Dosen</h2>
    <p class="sub">Daftar sekarang dan mulai buat kuis serumu!</p>

    <?php if ($error != ""): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success != ""): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($success) ?>
            <a href="login.php"><strong>Login sekarang →</strong></a>
        </div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>Username</label>
            <input type="text" name="username" class="form-control" placeholder="Buat username"
                   minlength="4" maxlength="50" required>
        </div>

        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" class="form-control" placeholder="Buat password"
                   minlength="6" required>
        </div>

        <div class="form-group">
            <label>Konfirmasi Password</label>
            <input type="password" name="konfirmasi" class="form-control" placeholder="Ulangi password"
                   minlength="6" required>
        </div>

        <button type="submit" class="btn btn-orange btn-block">Daftar Akun →</button>
    </form>

    <p class="auth-foot">Sudah punya akun? <a href="login.php">Login di sini</a></p>
    <a href="../index.php" class="back-link">← Kembali ke halaman utama</a>
</div>

</body>
</html>
