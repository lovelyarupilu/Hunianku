// admin.js - logika halaman admin (data disimpan di localStorage, tanpa database)
(function () {
  'use strict';

  var KEY_HUNIAN = 'hk_admin_hunian';

  // ---------- helper ----------
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function rupiah(n) { return 'Rp ' + Number(n || 0).toLocaleString('id-ID'); }
  function baca(key) {
    try { var d = JSON.parse(localStorage.getItem(key)); return Array.isArray(d) ? d : null; }
    catch (e) { return null; }
  }
  function simpan(key, data) { localStorage.setItem(key, JSON.stringify(data)); }
  function badge(status) {
    var k = String(status).toLowerCase();
    var cls = k === 'lunas' ? 'badge-lunas' : k === 'batal' ? 'badge-batal' : 'badge-pending';
    return '<span class="badge ' + cls + '">' + esc(status) + '</span>';
  }

  // Data transaksi dibuat oleh halaman transaksi.php (user) -> cari key yang mengandung "transaksi"
  function cariKeyTransaksi() {
    for (var i = 0; i < localStorage.length; i++) {
      var k = localStorage.key(i);
      if (k.toLowerCase().indexOf('transaksi') !== -1 && baca(k)) return k;
    }
    return null;
  }

  // ---------- data hunian ----------
  function dataHunian() {
    var d = baca(KEY_HUNIAN);
    if (!d) {
      d = [
        { id: 1, nama: 'Modern Minimalis', kota: 'Bandung', tipe: 'Rumah', harga: 30000000000, status: 'Tersedia' },
        { id: 2, nama: 'American Modern',  kota: 'Bogor',   tipe: 'Rumah', harga: 35000000000, status: 'Tersedia' }
      ];
      simpan(KEY_HUNIAN, d);
    }
    return d;
  }

  // ---------- BERANDA ----------
  function halamanBeranda() {
    var key = cariKeyTransaksi();
    var t = key ? baca(key) : [];
    var pendapatan = t.filter(function (x) { return String(x.status).toLowerCase() === 'lunas'; })
                      .reduce(function (a, x) { return a + Number(x.harga || 0); }, 0);

    document.getElementById('stat-transaksi').textContent = t.length;
    document.getElementById('stat-pendapatan').textContent = rupiah(pendapatan);

    var terbaru = t.slice().sort(function (a, b) { return String(b.tanggal).localeCompare(String(a.tanggal)); }).slice(0, 5);
    var tb = document.getElementById('tabel-terbaru');
    tb.innerHTML = terbaru.length ? terbaru.map(function (x) {
      return '<tr><td>' + esc(x.tanggal) + '</td><td>' + esc(x.pembeli) + '</td><td>' + esc(x.hunian) +
             '</td><td>' + rupiah(x.harga) + '</td><td>' + badge(x.status) + '</td></tr>';
    }).join('') : '<tr><td colspan="5" class="table-empty">Belum ada transaksi.</td></tr>';
  }

  // ---------- HUNIAN (CRUD) ----------
  function halamanHunian() {
    var form = document.getElementById('form-hunian');
    var tbody = document.getElementById('tabel-hunian');
    var cari = document.getElementById('cari');
    var f = {
      id: document.getElementById('hunian-id'), nama: document.getElementById('nama'),
      kota: document.getElementById('kota'), tipe: document.getElementById('tipe'),
      harga: document.getElementById('harga'), status: document.getElementById('status')
    };

    function reset() {
      form.reset(); f.id.value = '';
      document.getElementById('form-title').textContent = 'Tambah Hunian';
    }

    function tampil() {
      var q = cari.value.trim().toLowerCase();
      var d = dataHunian().filter(function (x) {
        return (x.nama + ' ' + x.kota + ' ' + x.tipe + ' ' + x.status).toLowerCase().indexOf(q) !== -1;
      });
      tbody.innerHTML = d.length ? d.map(function (x, i) {
        return '<tr><td>' + (i + 1) + '</td><td>' + esc(x.nama) + '</td><td>' + esc(x.kota) + '</td><td>' + esc(x.tipe) +
          '</td><td>' + rupiah(x.harga) + '</td><td>' + badge(x.status === 'Tersedia' ? 'Lunas' : 'Batal').replace(/>(Lunas|Batal)</, '>' + esc(x.status) + '<') +
          '</td><td><div class="table-actions">' +
          '<button type="button" class="btn btn-primary btn-sm" data-edit="' + x.id + '">Edit</button>' +
          '<button type="button" class="btn btn-danger btn-sm" data-hapus="' + x.id + '">Hapus</button>' +
          '</div></td></tr>';
      }).join('') : '<tr><td colspan="7" class="table-empty">Data tidak ditemukan.</td></tr>';
      document.getElementById('ringkasan').textContent = 'Total: ' + d.length + ' hunian';
    }

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var d = dataHunian();
      var item = {
        nama: f.nama.value.trim(), kota: f.kota.value.trim(), tipe: f.tipe.value,
        harga: Number(f.harga.value), status: f.status.value
      };
      if (!item.nama || !item.kota || item.harga < 0) { alert('Data belum lengkap.'); return; }

      if (f.id.value) {
        d = d.map(function (x) { return String(x.id) === f.id.value ? Object.assign({ id: x.id }, item) : x; });
      } else {
        item.id = Date.now();
        d.push(item);
      }
      simpan(KEY_HUNIAN, d);
      reset(); tampil();
    });

    document.getElementById('btn-batal').addEventListener('click', reset);
    cari.addEventListener('input', tampil);

    tbody.addEventListener('click', function (e) {
      var edit = e.target.getAttribute('data-edit');
      var hapus = e.target.getAttribute('data-hapus');
      if (edit) {
        var x = dataHunian().filter(function (y) { return String(y.id) === edit; })[0];
        if (!x) return;
        f.id.value = x.id; f.nama.value = x.nama; f.kota.value = x.kota;
        f.tipe.value = x.tipe; f.harga.value = x.harga; f.status.value = x.status;
        document.getElementById('form-title').textContent = 'Edit Hunian';
        window.scrollTo({ top: 0, behavior: 'smooth' });
      } else if (hapus && confirm('Hapus hunian ini?')) {
        simpan(KEY_HUNIAN, dataHunian().filter(function (y) { return String(y.id) !== hapus; }));
        tampil();
      }
    });

    tampil();
  }

  // ---------- TRANSAKSI (lihat, ubah status, hapus) ----------
  function halamanTransaksi() {
    var tbody = document.getElementById('tabel-transaksi');
    var cari = document.getElementById('cari');
    var filter = document.getElementById('filter-status');
    var key = cariKeyTransaksi();

    function semua() { return key ? (baca(key) || []) : []; }

    function tampil() {
      var q = cari.value.trim().toLowerCase();
      var s = filter.value;
      var d = semua().filter(function (x) {
        var cocok = (x.pembeli + ' ' + x.hunian + ' ' + x.kategori).toLowerCase().indexOf(q) !== -1;
        return cocok && (!s || x.status === s);
      });
      tbody.innerHTML = d.length ? d.map(function (x, i) {
        return '<tr><td>' + (i + 1) + '</td><td>' + esc(x.tanggal) + '</td><td>' + esc(x.pembeli) + '</td><td>' + esc(x.hunian) +
          '</td><td>' + esc(x.kategori) + '</td><td>' + rupiah(x.harga) + '</td><td>' + badge(x.status) +
          '</td><td><div class="table-actions">' +
          '<select data-status="' + esc(x.id) + '" aria-label="Ubah status">' +
          ['Pending', 'Lunas', 'Batal'].map(function (o) {
            return '<option' + (o === x.status ? ' selected' : '') + '>' + o + '</option>';
          }).join('') + '</select>' +
          '<button type="button" class="btn btn-danger btn-sm" data-hapus="' + esc(x.id) + '">Hapus</button>' +
          '</div></td></tr>';
      }).join('') : '<tr><td colspan="8" class="table-empty">' +
          (key ? 'Data tidak ditemukan.' : 'Belum ada data transaksi.') + '</td></tr>';

      var total = d.reduce(function (a, x) { return a + Number(x.harga || 0); }, 0);
      document.getElementById('ringkasan').textContent = 'Total: ' + d.length + ' transaksi | Nilai: ' + rupiah(total);
    }

    cari.addEventListener('input', tampil);
    filter.addEventListener('change', tampil);

    tbody.addEventListener('change', function (e) {
      var id = e.target.getAttribute('data-status');
      if (id === null) return;
      simpan(key, semua().map(function (x) {
        if (String(x.id) === id) x.status = e.target.value;
        return x;
      }));
      tampil();
    });

    tbody.addEventListener('click', function (e) {
      var id = e.target.getAttribute('data-hapus');
      if (id !== null && confirm('Hapus transaksi ini?')) {
        simpan(key, semua().filter(function (x) { return String(x.id) !== id; }));
        tampil();
      }
    });

    tampil();
  }

  // ---------- router halaman ----------
  var halaman = document.body.getAttribute('data-page');
  if (halaman === 'beranda') halamanBeranda();
  else if (halaman === 'hunian') halamanHunian();
  else if (halaman === 'transaksi') halamanTransaksi();
})();