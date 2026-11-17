<?php require 'session.php'; wajib_user(); ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Riwayat Pesan - HunianKu</title>
  <link rel="stylesheet" href="style.css">
</head>
<body data-email="<?= h(email_user()) ?>">
  <div class="dash">

    <!-- HEADER -->
    <header class="dash-header">
      <a href="dashboard.php" class="logo">
        <svg class="logo-icon" viewBox="0 0 24 24" aria-hidden="true">
          <path d="M12 2 1 11h3v10h6v-6h4v6h6V11h3z" fill="#1f5fa8"/>
        </svg>
        <span class="logo-text">HunianKu</span>
      </a>
      <a href="profil.php" class="dash-profile">
        <span><?= h(nama_user()) ?></span>
        <img class="dash-avatar dash-avatar-img" src="images/profil.jpg" alt="Foto profil">
      </a>
    </header>

    <div class="dash-body">

      <!-- SIDEBAR -->
      <aside class="dash-sidebar">
        <nav>
          <a href="dashboard.php" class="dash-link"><i></i>Beranda</a>
          <a href="profil.php" class="dash-link"><i></i>Profil</a>
          <a href="pesan.php" class="dash-link"><i></i>Pesan</a>
          <a href="riwayat-pesan.php" class="dash-link active"><i></i>Riwayat Pesan</a>
        </nav>
      </aside>

      <!-- KONTEN -->
      <main class="dash-main">
        <h1 class="dash-title">Riwayat Pesan</h1>

        <div class="crud-toolbar">
          <h2 class="dash-subtitle">Percakapan dengan Admin Hunian</h2>
          <div class="dash-search crud-search">
            <input type="text" id="cari" placeholder="Cari isi pesan....." aria-label="Cari pesan">
          </div>
        </div>

        <div id="daftar-riwayat"></div>
        <p class="crud-summary" id="ringkasan"></p>
      </main>

    </div>
  </div>
  <script src="js/common.js"></script>
  <script src="js/riwayat-pesan.js"></script>
</body>
</html>