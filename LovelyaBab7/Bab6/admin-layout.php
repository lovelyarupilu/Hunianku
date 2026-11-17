<?php
// admin-layout.php - kerangka bersama halaman admin (header + sidebar)
require_once 'session.php';

function admin_head(string $judul, string $aktif, string $halaman): void {
    wajib_admin();
    $menu = [
        'beranda'   => ['admin.php',           'Beranda'],
        'hunian'    => ['admin-hunian.php',    'Hunian'],
        'kategori'  => ['admin-kategori.php',  'Kategori'],
        'pengguna'  => ['admin-pengguna.php',  'Pengguna'],
        'transaksi' => ['admin-transaksi.php', 'Transaksi'],
    ];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($judul) ?> - Admin HunianKu</title>
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="admin.css">
</head>
<body data-page="<?= h($halaman) ?>" data-email="<?= h(email_user()) ?>">
  <div class="dash">

    <header class="dash-header">
      <a href="admin.php" class="logo">
        <svg class="logo-icon" viewBox="0 0 24 24" aria-hidden="true">
          <path d="M12 2 1 11h3v10h6v-6h4v6h6V11h3z" fill="#1f5fa8"/>
        </svg>
        <span class="logo-text">HunianKu <span class="admin-tag">Admin</span></span>
      </a>
      <span class="dash-profile"><span><?= h(nama_user()) ?></span></span>
    </header>

    <div class="dash-body">
      <aside class="dash-sidebar">
        <nav>
          <?php foreach ($menu as $key => [$url, $label]): ?>
            <a href="<?= $url ?>" class="dash-link<?= $key === $aktif ? ' active' : '' ?>"><i></i><?= $label ?></a>
          <?php endforeach; ?>
          <a href="logout.php" class="dash-link"><i></i>Keluar</a>
        </nav>
      </aside>

      <main class="dash-main">
<?php
}

function admin_foot(): void {
?>
      </main>
    </div>
  </div>
  <script src="js/common.js"></script>
  <script src="js/admin.js"></script>
</body>
</html>
<?php
}