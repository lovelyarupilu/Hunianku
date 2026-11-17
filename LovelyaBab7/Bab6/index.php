<?php
require 'session.php';
wajib_tamu(); // khusus pengunjung (belum login)
require 'koneksi.php';

// Rekomendasi hunian: 12 hunian terbaru dari database (kategori aktif)
$hunian = $koneksi->query(
    "SELECT h.id_hunian, h.nama_hunian, h.kota, h.perumahan, h.harga, h.foto, k.nama_kategori
       FROM tb_hunian h
       JOIN tb_kategori k ON k.id_kategori = h.id_kategori
      WHERE k.status = 'Aktif'
      ORDER BY h.id_hunian DESC
      LIMIT 12"
)->fetch_all(MYSQLI_ASSOC);

// Pilihan dropdown mengikuti data yang tampil, supaya filter selalu ada hasilnya
function opsi_unik(array $baris, string $kolom): array {
    $nilai = array_unique(array_filter(array_column($baris, $kolom), fn($v) => $v !== null && $v !== ''));
    sort($nilai, SORT_NATURAL | SORT_FLAG_CASE);
    return $nilai;
}
$opsiKota      = opsi_unik($hunian, 'kota');
$opsiTipe      = opsi_unik($hunian, 'nama_kategori');
$opsiPerumahan = opsi_unik($hunian, 'perumahan');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>HunianKu</title>
  <link rel="stylesheet" href="style.css">
</head>
<body data-tamu>
  <div class="page">

    <!-- HEADER -->
    <header class="header">
      <a href="index.php" class="logo">
        <svg class="logo-icon" viewBox="0 0 24 24" aria-hidden="true">
          <path d="M12 2 1 11h3v10h6v-6h4v6h6V11h3z" fill="#1f5fa8"/>
        </svg>
        <span class="logo-text">HunianKu</span>
      </a>
      <nav class="header-auth">
        <a href="login.php" class="header-link">Masuk</a>
          <a href="register.php" class="header-link header-link-primary">Daftar</a>
      </nav>
    </header>

    <!-- HERO -->
    <section class="hero">
      <h1 class="hero-title">Temukan Hunian Idamanmu!</h1>
      <p class="hero-subtitle" id="sapaan">Rekomendasi Hunian sebagai referensimu</p>

      <div class="hero-image">
        <form class="search-box" id="formCari" action="#" method="get">
          <div class="search-row">
            <select name="lokasi" id="lokasi" aria-label="Lokasi">
              <option value="">Lokasi</option>
              <?php foreach ($opsiKota as $v): ?><option><?= h($v) ?></option><?php endforeach; ?>
            </select>
            <select name="tipe" id="tipe" aria-label="Tipe Hunian">
              <option value="">Tipe Hunian</option>
              <?php foreach ($opsiTipe as $v): ?><option><?= h($v) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="search-row">
            <select name="harga" id="harga" aria-label="Harga">
              <option value="">Harga</option>
              <option>&lt; Rp 500 Juta</option>
              <option>Rp 500 Juta - 1 M</option>
              <option>&gt; Rp 1 M</option>
            </select>
            <select name="perumahan" id="perumahan" aria-label="Perumahan">
              <option value="">Perumahan</option>
              <?php foreach ($opsiPerumahan as $v): ?><option><?= h($v) ?></option><?php endforeach; ?>
            </select>
            <button type="submit" class="btn-search">
              Cari Hunian
              <svg viewBox="0 0 24 24" width="12" height="12" aria-hidden="true">
                <circle cx="10" cy="10" r="6" fill="none" stroke="#fff" stroke-width="3"/>
                <line x1="15" y1="15" x2="22" y2="22" stroke="#fff" stroke-width="3" stroke-linecap="round"/>
              </svg>
            </button>
          </div>
        </form>
      </div>
    </section>

    <!-- REKOMENDASI -->
    <section class="recommend">
      <h2 class="section-title"><span>Rekomendasi Hunian</span></h2>

      <p class="hasil-cari" id="hasilCari"></p>

      <div class="card-list" id="daftarHunian">
        <?php foreach ($hunian as $r): ?>
          <article class="card"
                   data-kota="<?= h((string) $r['kota']) ?>"
                   data-tipe="<?= h($r['nama_kategori']) ?>"
                   data-harga="<?= (int) $r['harga'] ?>"
                   data-perumahan="<?= h((string) $r['perumahan']) ?>">
            <img src="<?= h($r['foto'] ?: 'images/modern-minimalis.jpg') ?>" alt="<?= h($r['nama_hunian']) ?>">
            <h3 class="card-name"><?= h($r['nama_hunian']) ?></h3>
            <div class="card-info">
              <span class="card-city"><?= h((string) $r['kota']) ?></span>
              <span class="card-price">Rp. <?= number_format((int) $r['harga'], 0, ',', '.') ?></span>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
      <?php if (!$hunian): ?>
        <p style="font-size:12px;color:#777;margin:8px 0;">Belum ada hunian.</p>
      <?php endif; ?>

      <a href="login.php" class="btn-all" id="btnLihat">Lihat Semua</a>
    </section>

  </div>

  <!-- JavaScript eksternal (diletakkan di bawah body agar loading halaman tidak terhambat) -->
  <script src="js/common.js"></script>
  <script src="js/index.js"></script>
</body>
</html>