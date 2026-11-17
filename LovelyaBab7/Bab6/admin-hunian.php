<?php
// admin-hunian.php - CRUD hunian (tabel tb_hunian). Data ini tampil di "Hunian Terbaru" dashboard user.
require 'admin-layout.php';
require 'koneksi.php';
wajib_admin(); // cek admin sebelum memproses form apa pun

if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));

$pesan = '';
$galat = '';

/* Simpan foto upload ke images/hunian/. Mengembalikan path, atau null (tidak ada upload / gagal -> $galat terisi) */
function simpan_foto(array $f, string &$galat): ?string {
    $err = $f['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($err === UPLOAD_ERR_NO_FILE) return null;
    if ($err !== UPLOAD_ERR_OK)       { $galat = 'Upload foto gagal.'; return null; }
    if ($f['size'] > 2 * 1024 * 1024) { $galat = 'Ukuran foto maksimal 2 MB.'; return null; }

    // Cek tipe dari isi file (bukan dari nama/ekstensi yang bisa dipalsukan)
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if ($ext === null) { $galat = 'Foto harus berformat JPG, PNG, atau WEBP.'; return null; }

    $dir = __DIR__ . '/images/hunian';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $nama = bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $nama)) { $galat = 'Gagal menyimpan foto.'; return null; }
    return 'images/hunian/' . $nama; // maks 34 karakter, muat di kolom foto varchar(100)
}

/* Hapus file foto hanya jika memang hasil upload kita */
function hapus_foto(?string $path): void {
    if ($path && strpos($path, 'images/hunian/') === 0 && strpos($path, '..') === false) {
        $file = __DIR__ . '/' . $path;
        if (is_file($file)) unlink($file);
    }
}

function foto_lama(mysqli $db, int $id): ?string {
    $q = $db->prepare('SELECT foto FROM tb_hunian WHERE id_hunian = ?');
    $q->bind_param('i', $id);
    $q->execute();
    $r = $q->get_result()->fetch_assoc();
    return $r['foto'] ?? null;
}

/* ---------- Proses form ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $galat = 'Permintaan tidak valid.';

    } elseif (($_POST['aksi'] ?? '') === 'hapus') {
        $id = (int) ($_POST['id'] ?? 0);
        try {
            $lama = foto_lama($koneksi, $id);
            $d = $koneksi->prepare('DELETE FROM tb_hunian WHERE id_hunian = ?');
            $d->bind_param('i', $id);
            $d->execute();
            hapus_foto($lama);
            $pesan = 'Hunian dihapus.';
        } catch (mysqli_sql_exception $e) {
            // 1451 = masih dipakai tabel lain (tb_transaksi memakai ON DELETE RESTRICT)
            $galat = $e->getCode() === 1451
                ? 'Hunian tidak bisa dihapus karena sudah dipakai di transaksi.'
                : 'Gagal menghapus hunian.';
        }

    } elseif (($_POST['aksi'] ?? '') === 'simpan') {
        $id        = (int) ($_POST['id'] ?? 0);
        $nama      = trim($_POST['nama_hunian'] ?? '');
        $kota      = trim($_POST['kota'] ?? '');
        $perumahan = trim($_POST['perumahan'] ?? '');
        $perumahan = $perumahan === '' ? null : $perumahan;
        $kid       = (int) ($_POST['id_kategori'] ?? 0);
        $harga     = (int) ($_POST['harga'] ?? -1);

        $c = $koneksi->prepare('SELECT 1 FROM tb_kategori WHERE id_kategori = ?');
        $c->bind_param('i', $kid);
        $c->execute();
        $kategoriAda = (bool) $c->get_result()->fetch_row();

        if ($nama === '' || mb_strlen($nama) > 80 || $kota === '' || mb_strlen($kota) > 50 || mb_strlen((string) $perumahan) > 50) {
            $galat = 'Nama (maks 80), kota (maks 50), dan perumahan (maks 50) harus diisi dengan benar.';
        } elseif (!$kategoriAda) {
            $galat = 'Kategori tidak valid.';
        } elseif ($harga < 0) {
            $galat = 'Harga tidak valid.';
        } else {
            $foto = simpan_foto($_FILES['foto'] ?? ['error' => UPLOAD_ERR_NO_FILE], $galat);
            if ($galat === '') {
                if ($id > 0) {
                    $lama = foto_lama($koneksi, $id);
                    $u = $koneksi->prepare('UPDATE tb_hunian SET nama_hunian=?, id_kategori=?, kota=?, perumahan=?, harga=?, foto=COALESCE(?, foto) WHERE id_hunian=?');
                    $u->bind_param('sissisi', $nama, $kid, $kota, $perumahan, $harga, $foto, $id);
                    $u->execute();
                    if ($foto) hapus_foto($lama); // foto lama diganti
                    $pesan = 'Hunian diperbarui.';
                } else {
                    $i = $koneksi->prepare('INSERT INTO tb_hunian (nama_hunian, id_kategori, kota, perumahan, harga, foto) VALUES (?,?,?,?,?,?)');
                    $i->bind_param('sissis', $nama, $kid, $kota, $perumahan, $harga, $foto);
                    $i->execute();
                    $pesan = 'Hunian ditambahkan.';
                }
            }
        }
    }
}

/* ---------- Data untuk tampilan ---------- */
$kategori = $koneksi->query("SELECT id_kategori, nama_kategori FROM tb_kategori WHERE status = 'Aktif' ORDER BY nama_kategori")->fetch_all(MYSQLI_ASSOC);

$edit = null;
if (isset($_GET['edit'])) {
    $q = $koneksi->prepare('SELECT * FROM tb_hunian WHERE id_hunian = ?');
    $idEdit = (int) $_GET['edit'];
    $q->bind_param('i', $idEdit);
    $q->execute();
    $edit = $q->get_result()->fetch_assoc();
}

$cari = trim($_GET['q'] ?? '');
$like = '%' . $cari . '%';
$q = $koneksi->prepare(
    'SELECT h.*, k.nama_kategori FROM tb_hunian h JOIN tb_kategori k ON k.id_kategori = h.id_kategori
      WHERE h.nama_hunian LIKE ? OR h.kota LIKE ? OR h.perumahan LIKE ? OR k.nama_kategori LIKE ?
      ORDER BY h.id_hunian DESC'
);
$q->bind_param('ssss', $like, $like, $like, $like);
$q->execute();
$daftar = $q->get_result()->fetch_all(MYSQLI_ASSOC);

admin_head('Kelola Hunian', 'hunian', 'hunian-db');
?>
        <h1 class="dash-title">Kelola Hunian</h1>

        <?php if ($pesan): ?><p class="admin-alert"><?= h($pesan) ?></p><?php endif; ?>
        <?php if ($galat): ?><p class="login-error" role="alert"><?= h($galat) ?></p><?php endif; ?>
        <?php if (!$kategori): ?><p class="login-error" role="alert">Belum ada kategori aktif di tb_kategori. Isi dulu (mis. lewat data-awal.sql).</p><?php endif; ?>

        <!-- FORM TAMBAH / EDIT -->
        <section class="crud-card">
          <h2 class="dash-subtitle"><?= $edit ? 'Edit Hunian' : 'Tambah Hunian' ?></h2>
          <form class="crud-form" action="admin-hunian.php" method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
            <input type="hidden" name="aksi" value="simpan">
            <input type="hidden" name="id" value="<?= $edit ? (int) $edit['id_hunian'] : 0 ?>">

            <div class="crud-fields">
              <div class="form-group">
                <label for="nama_hunian">Nama Hunian</label>
                <input type="text" id="nama_hunian" name="nama_hunian" maxlength="80" required value="<?= h($edit['nama_hunian'] ?? '') ?>" placeholder="Contoh: Rumah Premium">
              </div>
              <div class="form-group">
                <label for="id_kategori">Kategori</label>
                <select id="id_kategori" name="id_kategori" required>
                  <?php foreach ($kategori as $k): ?>
                    <option value="<?= (int) $k['id_kategori'] ?>" <?= ($edit['id_kategori'] ?? 0) == $k['id_kategori'] ? 'selected' : '' ?>><?= h($k['nama_kategori']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label for="kota">Kota</label>
                <input type="text" id="kota" name="kota" maxlength="50" required value="<?= h($edit['kota'] ?? '') ?>" placeholder="Contoh: Bandung">
              </div>
              <div class="form-group">
                <label for="perumahan">Perumahan</label>
                <input type="text" id="perumahan" name="perumahan" maxlength="50" value="<?= h($edit['perumahan'] ?? '') ?>" placeholder="Contoh: Cluster A">
              </div>
              <div class="form-group">
                <label for="harga">Harga (Rp)</label>
                <input type="number" id="harga" name="harga" min="0" step="1" required value="<?= h((string) ($edit['harga'] ?? '')) ?>" placeholder="Contoh: 500000000">
              </div>
              <div class="form-group">
                <label for="foto">Foto <?= $edit ? '(kosongkan jika tidak diganti)' : '' ?></label>
                <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">
                <small class="form-hint">JPG/PNG/WEBP, maksimal 2 MB.</small>
              </div>
            </div>

            <div class="crud-actions">
              <button type="submit" class="btn btn-primary"><?= $edit ? 'Perbarui' : 'Simpan' ?></button>
              <?php if ($edit): ?><a href="admin-hunian.php" class="btn btn-light">Batal</a><?php endif; ?>
            </div>
          </form>
        </section>

        <!-- DAFTAR -->
        <section>
          <div class="crud-toolbar">
            <h2 class="dash-subtitle">Daftar Hunian</h2>
            <form class="dash-search crud-search" action="admin-hunian.php" method="get">
              <input type="text" name="q" value="<?= h($cari) ?>" placeholder="Cari hunian....." aria-label="Cari hunian">
            </form>
          </div>
          <div class="table-wrap">
            <table class="table table-lg">
              <thead><tr><th>No</th><th>Foto</th><th>Nama</th><th>Kategori</th><th>Kota</th><th>Perumahan</th><th>Harga</th><th>Aksi</th></tr></thead>
              <tbody>
                <?php if (!$daftar): ?>
                  <tr><td colspan="8" class="table-empty">Data tidak ditemukan.</td></tr>
                <?php endif; ?>
                <?php foreach ($daftar as $i => $r): ?>
                  <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?php if ($r['foto']): ?><img src="<?= h($r['foto']) ?>" alt="" width="40" height="30" style="object-fit:cover;border-radius:3px;"><?php endif; ?></td>
                    <td><?= h($r['nama_hunian']) ?></td>
                    <td><?= h($r['nama_kategori']) ?></td>
                    <td><?= h((string) $r['kota']) ?></td>
                    <td><?= h((string) $r['perumahan']) ?></td>
                    <td>Rp <?= number_format((int) $r['harga'], 0, ',', '.') ?></td>
                    <td>
                      <div class="table-actions">
                        <a href="admin-hunian.php?edit=<?= (int) $r['id_hunian'] ?>" class="btn btn-light btn-sm">Edit</a>
                        <form method="post" action="admin-hunian.php" onsubmit="return confirm('Hapus hunian ini?');">
                          <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                          <input type="hidden" name="aksi" value="hapus">
                          <input type="hidden" name="id" value="<?= (int) $r['id_hunian'] ?>">
                          <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <p class="crud-summary">Total: <?= count($daftar) ?> hunian</p>
        </section>
<?php admin_foot(); ?>