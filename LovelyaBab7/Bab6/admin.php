<?php
require 'admin-layout.php';
require 'koneksi.php';
admin_head('Dashboard', 'beranda', 'beranda');

// Jumlah pengguna: akun admin + akun demo + akun terdaftar di tb_akun
$jumlahUser = 2 + (int) $koneksi->query('SELECT COUNT(*) FROM tb_akun')->fetch_row()[0];
$jumlahHunian = (int) $koneksi->query('SELECT COUNT(*) FROM tb_hunian')->fetch_row()[0];
?>
        <h1 class="dash-title">Dashboard Admin</h1>
        <p class="admin-sub">Selamat datang, <?= h(nama_user()) ?>. Ringkasan data HunianKu:</p>

        <div class="stat-grid">
          <div class="stat-card"><span class="stat-label">Total Hunian</span><span class="stat-num" id="stat-hunian"><?= $jumlahHunian ?></span></div>
          <div class="stat-card"><span class="stat-label">Total Pengguna</span><span class="stat-num" id="stat-user"><?= $jumlahUser ?></span></div>
          <div class="stat-card"><span class="stat-label">Total Transaksi</span><span class="stat-num" id="stat-transaksi">0</span></div>
          <div class="stat-card"><span class="stat-label">Pendapatan (Lunas)</span><span class="stat-num stat-small" id="stat-pendapatan">Rp 0</span></div>
        </div>

        <h2 class="dash-subtitle">Transaksi Terbaru</h2>
        <div class="table-wrap">
          <table class="table table-lg">
            <thead><tr><th>Tanggal</th><th>Pembeli</th><th>Hunian</th><th>Harga</th><th>Status</th></tr></thead>
            <tbody id="tabel-terbaru"></tbody>
          </table>
        </div>

        <h2 class="dash-subtitle admin-gap">Menu Cepat</h2>
        <div class="crud-actions">
          <a href="admin-hunian.php" class="btn btn-primary">Kelola Hunian</a>
          <a href="admin-pengguna.php" class="btn btn-light">Kelola Pengguna</a>
          <a href="admin-transaksi.php" class="btn btn-light">Kelola Transaksi</a>
        </div>
<?php admin_foot(); ?>