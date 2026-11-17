<?php
// admin-kategori.php - CRUD kategori (tabel tb_kategori). Kategori aktif tampil sebagai kotak di dashboard user.
require 'admin-layout.php';
require 'koneksi.php';
wajib_admin(); // cek admin sebelum memproses form apa pun

if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));

const IKON_PILIHAN = ['rumah' => 'Rumah', 'apartemen' => 'Apartemen', 'kost' => 'Kost', 'villa' => 'Villa'];

$pesan = '';
$galat = '';

/* ---------- Proses form ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $galat = 'Permintaan tidak valid.';

    } elseif (($_POST['aksi'] ?? '') === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        try {
            $d = $koneksi->prepare('DELETE FROM tb_kategori WHERE id_kategori = ?');
            $d->bind_param('i', $id);
            $d->execute();
            $pesan = 'Kategori dihapus.';
        } catch (mysqli_sql_exception $e) {
            // 1451 = masih dipakai tb_hunian (ON DELETE RESTRICT)
            $galat = $e->getCode() === 1451
                ? 'Kategori tidak bisa dihapus karena masih dipakai hunian. Nonaktifkan saja, atau pindahkan hunian-nya dulu.'
                : 'Gagal menghapus kategori.';
        }

    } elseif (($_POST['aksi'] ?? '') === 'simpan') {
        $id        = (int) ($_POST['id'] ?? 0);
        $nama      = trim($_POST['nama_kategori'] ?? '');
        $ikon      = $_POST['ikon'] ?? '';
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $status    = in_array($_POST['status'] ?? '', ['Aktif', 'Nonaktif'], true) ? $_POST['status'] : 'Aktif';

        // Nama harus unik (kolom tidak punya UNIQUE, jadi dicek di sini)
        $c = $koneksi->prepare('SELECT 1 FROM tb_kategori WHERE LOWER(nama_kategori) = LOWER(?) AND id_kategori <> ?');
        $c->bind_param('si', $nama, $id);
        $c->execute();
        $kembar = (bool) $c->get_result()->fetch_row();

        if ($nama === '' || mb_strlen($nama) > 50) {
            $galat = 'Nama kategori wajib diisi, maksimal 50 karakter.';
        } elseif (mb_strlen($deskripsi) > 150) {
            $galat = 'Deskripsi maksimal 150 karakter.';
        } elseif (!isset(IKON_PILIHAN[$ikon])) {
            $galat = 'Ikon tidak valid.';
        } elseif ($kembar) {
            $galat = 'Kategori "' . $nama . '" sudah ada.';
        } elseif ($id > 0) {
            $u = $koneksi->prepare('UPDATE tb_kategori SET nama_kategori=?, ikon=?, deskripsi=?, status=? WHERE id_kategori=?');
            $u->bind_param('ssssi', $nama, $ikon, $deskripsi, $status, $id);
            $u->execute();
            $pesan = 'Kategori diperbarui.';
        } else {
            $i = $koneksi->prepare('INSERT INTO tb_kategori (nama_kategori, ikon, deskripsi, status) VALUES (?,?,?,?)');
            $i->bind_param('ssss', $nama, $ikon, $deskripsi, $status);
            $i->execute();
            $pesan = 'Kategori ditambahkan.';
        }
    }
}

/* ---------- Data untuk tampilan ---------- */
$edit = null;
if (isset($_GET['edit'])) {
    $q = $koneksi->prepare('SELECT * FROM tb_kategori WHERE id_kategori = ?');
    $idEdit = (int) $_GET['edit'];
    $q->bind_param('i', $idEdit);
    $q->execute();
    $edit = $q->get_result()->fetch_assoc();
}

$cari = trim($_GET['q'] ?? '');
$like = '%' . $cari . '%';
$q = $koneksi->prepare(
    'SELECT k.*, COUNT(h.id_hunian) AS jumlah_hunian
       FROM tb_kategori k LEFT JOIN tb_hunian h ON h.id_kategori = k.id_kategori
      WHERE k.nama_kategori LIKE ? OR k.deskripsi LIKE ?
      GROUP BY k.id_kategori
      ORDER BY k.id_kategori'
);
$q->bind_param('ss', $like, $like);
$q->execute();
$daftar = $q->get_result()->fetch_all(MYSQLI_ASSOC);

admin_head('Kelola Kategori', 'kategori', 'kategori-db');
?>
        <h1 class="dash-title">Kelola Kategori</h1>

        <?php if ($pesan): ?><p class="admin-alert"><?= h($pesan) ?></p><?php endif; ?>
        <?php if ($galat): ?><p class="login-error" role="alert"><?= h($galat) ?></p><?php endif; ?>

        <!-- FORM TAMBAH / EDIT -->
        <section class="crud-card">
          <h2 class="dash-subtitle"><?= $edit ? 'Edit Kategori' : 'Tambah Kategori' ?></h2>
          <form class="crud-form" action="admin-kategori.php" method="post">
            <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
            <input type="hidden" name="aksi" value="simpan">
            <input type="hidden" name="id" value="<?= $edit ? (int) $edit['id_kategori'] : 0 ?>">

            <div class="crud-fields">
              <div class="form-group">
                <label for="nama_kategori">Nama Kategori</label>
                <input type="text" id="nama_kategori" name="nama_kategori" maxlength="50" required value="<?= h($edit['nama_kategori'] ?? '') ?>" placeholder="Contoh: Rumah">
              </div>
              <div class="form-group">
                <label for="ikon">Ikon</label>
                <select id="ikon" name="ikon">
                  <?php foreach (IKON_PILIHAN as $nilai => $label): ?>
                    <option value="<?= $nilai ?>" <?= ($edit['ikon'] ?? 'rumah') === $nilai ? 'selected' : '' ?>><?= $label ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label for="status">Status</label>
                <select id="status" name="status">
                  <?php foreach (['Aktif', 'Nonaktif'] as $s): ?>
                    <option <?= ($edit['status'] ?? 'Aktif') === $s ? 'selected' : '' ?>><?= $s ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label for="deskripsi">Deskripsi</label>
                <input type="text" id="deskripsi" name="deskripsi" maxlength="150" value="<?= h($edit['deskripsi'] ?? '') ?>" placeholder="Deskripsi singkat kategori">
              </div>
            </div>

            <div class="crud-actions">
              <button type="submit" class="btn btn-primary"><?= $edit ? 'Perbarui' : 'Simpan' ?></button>
              <?php if ($edit): ?><a href="admin-kategori.php" class="btn btn-light">Batal</a><?php endif; ?>
            </div>
          </form>
        </section>

        <!-- DAFTAR -->
        <section>
          <div class="crud-toolbar">
            <h2 class="dash-subtitle">Daftar Kategori</h2>
            <form class="dash-search crud-search" action="admin-kategori.php" method="get">
              <input type="text" name="q" value="<?= h($cari) ?>" placeholder="Cari kategori....." aria-label="Cari kategori">
            </form>
          </div>
          <div class="table-wrap">
            <table class="table">
              <thead><tr><th>No</th><th>Nama</th><th>Ikon</th><th>Deskripsi</th><th>Hunian</th><th>Status</th><th>Aksi</th></tr></thead>
              <tbody>
                <?php if (!$daftar): ?>
                  <tr><td colspan="7" class="table-empty">Data tidak ditemukan.</td></tr>
                <?php endif; ?>
                <?php foreach ($daftar as $i => $r): ?>
                  <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= h($r['nama_kategori']) ?></td>
                    <td><?= h((string) $r['ikon']) ?></td>
                    <td><?= h((string) $r['deskripsi']) ?: '-' ?></td>
                    <td><?= (int) $r['jumlah_hunian'] ?></td>
                    <td><span class="badge <?= $r['status'] === 'Aktif' ? 'badge-lunas' : 'badge-batal' ?>"><?= h($r['status']) ?></span></td>
                    <td>
                      <div class="table-actions">
                        <a href="admin-kategori.php?edit=<?= (int) $r['id_kategori'] ?>" class="btn btn-light btn-sm">Edit</a>
                        <form method="post" action="admin-kategori.php" onsubmit="return confirm('Hapus kategori ini?');">
                          <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                          <input type="hidden" name="aksi" value="hapus">
                          <input type="hidden" name="id" value="<?= (int) $r['id_kategori'] ?>">
                          <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <p class="crud-summary">Total: <?= count($daftar) ?> kategori</p>
        </section>
<?php admin_foot(); ?>