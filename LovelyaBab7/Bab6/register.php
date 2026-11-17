<?php
require 'session.php';
require 'koneksi.php';

if (sudah_login()) {
    header('Location: ' . halaman_beranda());
    exit;
}

$error = '';
$nama = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama  = trim($_POST['nama'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass  = $_POST['password'] ?? '';
    $konf  = $_POST['konfirmasi'] ?? '';

    if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Nama dan email harus diisi dengan benar.';
    } elseif (strlen($pass) < 6) {
        $error = 'Kata sandi minimal 6 karakter.';
    } elseif ($pass !== $konf) {
        $error = 'Konfirmasi kata sandi tidak sama.';
    } elseif (mb_strlen($nama) > 100 || mb_strlen($email) > 100) {
        $error = 'Nama dan email maksimal 100 karakter.';
    } elseif ($email === AKUN_DEMO_EMAIL || $email === AKUN_ADMIN_EMAIL) {
        $error = 'Email sudah terdaftar.';
    } else {
        // Simpan akun ke database (tb_akun), kata sandi di-hash
        try {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $q = $koneksi->prepare('INSERT INTO tb_akun (nama, email, password) VALUES (?, ?, ?)');
            $q->bind_param('sss', $nama, $email, $hash);
            $q->execute();
            header('Location: login.php?daftar=1');
            exit;
        } catch (mysqli_sql_exception $e) {
            // 1062 = email sudah ada (kolom email UNIQUE)
            $error = $e->getCode() === 1062 ? 'Email sudah terdaftar.' : 'Pendaftaran gagal, coba lagi.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daftar - HunianKu</title>
  <link rel="stylesheet" href="style.css">
</head>
<body class="login-page" data-tamu>

  <main class="login-card">

    <header class="login-header">
      <a href="index.php" class="logo">
        <svg class="logo-icon" viewBox="0 0 24 24" aria-hidden="true">
          <path d="M12 2 1 11h3v10h6v-6h4v6h6V11h3z" fill="#1f5fa8"/>
        </svg>
        <span class="logo-text">HunianKu</span>
      </a>
    </header>

    <h1 class="login-banner">Daftar Akun Hunianku</h1>

    <form class="login-form" action="register.php" method="post">
      <?php if ($error): ?>
        <p class="login-error" role="alert"><?= h($error) ?></p>
      <?php endif; ?>

      <div class="form-group">
        <label for="nama">Nama Lengkap</label>
        <input type="text" id="nama" name="nama" placeholder="Masukan Nama Lengkap" value="<?= h($nama) ?>" required>
      </div>

      <div class="form-group">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" placeholder="Masukan Email Anda" value="<?= h($email) ?>" required>
      </div>

      <div class="form-group">
        <label for="password">Kata Sandi</label>
        <input type="password" id="password" name="password" placeholder="Buat Kata Sandi" minlength="6" required>
      </div>

      <div class="form-group">
        <label for="konfirmasi">Konfirmasi Kata Sandi</label>
        <input type="password" id="konfirmasi" name="konfirmasi" placeholder="Konfirmasi Kata Sandi" minlength="6" required>
      </div>

      <button type="submit" class="btn-login">Daftar</button>

      <p class="register">Sudah punya akun ? <a href="login.php">Masuk</a></p>
    </form>

  </main>
  <script src="js/common.js"></script>
</body>
</html>