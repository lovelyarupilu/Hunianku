<?php
require 'admin-layout.php';
require 'koneksi.php';

// Token CSRF sederhana untuk aksi hapus
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));

$pesan = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_admin();
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $pesan = 'Permintaan tidak valid.';
    } else {
        $target = strtolower(trim($_POST['email'] ?? ''));
        try {
            $d = $koneksi->prepare('DELETE FROM tb_akun WHERE email = ?');
            $d->bind_param('s', $target);
            $d->execute();
            $pesan = $d->affected_rows > 0 ? 'Pengguna berhasil dihapus.' : 'Pengguna tidak ditemukan.';
        } catch (mysqli_sql_exception $e) {
            // 1451 = sudah punya transaksi (tb_transaksi memakai ON DELETE RESTRICT)
            $pesan = $e->getCode() === 1451
                ? 'Pengguna tidak bisa dihapus karena sudah punya transaksi.'
                : 'Gagal menghapus pengguna.';
        }
    }
}

// Gabungkan semua akun
$daftar = [
    ['nama' => AKUN_ADMIN_NAMA, 'email' => AKUN_ADMIN_EMAIL, 'role' => 'Admin',  'hapus' => false],
    ['nama' => AKUN_DEMO_NAMA,  'email' => AKUN_DEMO_EMAIL,  'role' => 'User',   'hapus' => false],
];
foreach ($koneksi->query('SELECT nama, email FROM tb_akun ORDER BY id_akun')->fetch_all(MYSQLI_ASSOC) as $akun) {
    $daftar[] = ['nama' => $akun['nama'], 'email' => $akun['email'], 'role' => 'User', 'hapus' => true];
}

admin_head('Kelola Pengguna', 'pengguna', 'pengguna');
?>
        <h1 class="dash-title">Kelola Pengguna</h1>
        <?php if ($pesan): ?>
          <p class="admin-alert"><?= h($pesan) ?></p>
        <?php endif; ?>

        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>No</th><th>Nama</th><th>Email</th><th>Peran</th><th>Aksi</th></tr></thead>
            <tbody>
              <?php foreach ($daftar as $i => $u): ?>
                <tr>
                  <td><?= $i + 1 ?></td>
                  <td><?= h($u['nama']) ?></td>
                  <td><?= h($u['email']) ?></td>
                  <td><span class="badge <?= $u['role'] === 'Admin' ? 'badge-lunas' : 'badge-pending' ?>"><?= $u['role'] ?></span></td>
                  <td>
                    <?php if ($u['hapus']): ?>
                      <form method="post" action="admin-pengguna.php" onsubmit="return confirm('Hapus pengguna ini?');">
                        <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                        <input type="hidden" name="email" value="<?= h($u['email']) ?>">
                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                      </form>
                    <?php else: ?>
                      <span class="admin-muted">Akun bawaan</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <p class="crud-summary">Total: <?= count($daftar) ?> pengguna</p>
        <p class="admin-muted">Akun hasil registrasi disimpan di tabel tb_akun. Akun admin dan demo adalah akun bawaan.</p>
<?php admin_foot(); ?>