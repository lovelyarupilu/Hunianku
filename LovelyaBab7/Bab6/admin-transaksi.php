<?php
require 'admin-layout.php';
admin_head('Kelola Transaksi', 'transaksi', 'transaksi');
?>
        <h1 class="dash-title">Kelola Transaksi</h1>

        <div class="crud-toolbar">
          <h2 class="dash-subtitle">Semua Transaksi</h2>
          <div class="dash-search crud-search">
            <input type="text" id="cari" placeholder="Cari transaksi....." aria-label="Cari transaksi">
          </div>
          <select id="filter-status" class="admin-filter" aria-label="Filter status">
            <option value="">Semua Status</option>
            <option>Pending</option>
            <option>Lunas</option>
            <option>Batal</option>
          </select>
        </div>

        <div class="table-wrap">
          <table class="table table-lg">
            <thead><tr><th>No</th><th>Tanggal</th><th>Pembeli</th><th>Hunian</th><th>Kategori</th><th>Harga</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody id="tabel-transaksi"></tbody>
          </table>
        </div>
        <p class="crud-summary" id="ringkasan"></p>
<?php admin_foot(); ?>
