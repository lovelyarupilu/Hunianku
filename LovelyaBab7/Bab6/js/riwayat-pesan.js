/* =====================================================
   riwayat-pesan.js  -  Halaman Riwayat Pesan
   Membaca riwayat chat yang dibuat di pesan.php (localStorage "hk_pesan").
   - PopUp: confirm (hapus riwayat)
   - Event: input (cari), click (delegasi)
   - Promise + async/await
   ===================================================== */
"use strict";

HK.siap(async () => {
  const wadah = document.getElementById("daftar-riwayat");
  if (!wadah) return;
  const cari = document.getElementById("cari");
  const ringkasan = document.getElementById("ringkasan");

  /* Nama percakapan: id sama dengan yang dipakai pesan.js */
  const NAMA = { modern: "Rumah Modern Minimalis", kost: "Kost dekat Kampus" };

  /* Nilai awal harus sama dengan pesan.js supaya data tidak bentrok */
  const PESAN_AWAL = {
    modern: [],
    kost: [
      { dari: "saya", teks: "Halo, Apakah kost dekat kampus masih tersedia kamar kosong?" },
      { dari: "admin", teks: "Halo, Masih Tersedia kak, apakah mau survey terlebih dahulu?" },
    ],
  };

  let riwayat = await HK.db.ambil(HK.KEY.PESAN, PESAN_AWAL);

  function render() {
    const kata = cari.value.trim().toLowerCase();
    wadah.replaceChildren();
    let totalPesan = 0;
    let adaTampil = false;

    Object.keys(riwayat).forEach((id) => {
      const pesan = riwayat[id] || [];
      if (!pesan.length) return; // percakapan kosong tidak ditampilkan
      totalPesan += pesan.length;

      const tampil = pesan.filter((p) => p.teks.toLowerCase().includes(kata));
      if (!tampil.length) return;
      adaTampil = true;

      const kartu = HK.el("section", { kelas: "crud-card" });
      const kepala = HK.el("div", { kelas: "crud-toolbar" });
      kepala.appendChild(HK.el("h2", { kelas: "dash-subtitle" }, `${NAMA[id] || id} (${pesan.length} pesan)`));
      const aksi = HK.el("div", { kelas: "table-actions" });
      aksi.append(
        HK.el("a", { kelas: "btn btn-light btn-sm", attr: { href: "pesan.php" } }, "Buka Chat"),
        HK.el("button", { kelas: "btn btn-danger btn-sm", attr: { type: "button", "data-hapus": id } }, "Hapus Riwayat")
      );
      kepala.appendChild(aksi);
      kartu.appendChild(kepala);

      const tabel = HK.el("table", { kelas: "table" });
      const tbody = HK.el("tbody");
      tampil.forEach((p) => {
        const tr = HK.el("tr");
        tr.appendChild(HK.el("td", {}, p.dari === "saya" ? "Saya" : "Admin"));
        tr.appendChild(HK.el("td", {}, p.teks));
        tbody.appendChild(tr);
      });
      tabel.appendChild(tbody);
      const bungkus = HK.el("div", { kelas: "table-wrap" });
      bungkus.appendChild(tabel);
      kartu.appendChild(bungkus);
      wadah.appendChild(kartu);
    });

    if (!adaTampil) {
      wadah.appendChild(HK.el("p", { kelas: "table-empty" }, kata ? "Pesan tidak ditemukan." : "Belum ada riwayat pesan."));
    }
    ringkasan.textContent = `Total ${totalPesan} pesan tersimpan`;
  }

  /* click (delegasi): hapus riwayat satu percakapan */
  wadah.addEventListener("click", async (e) => {
    const btn = e.target.closest("button[data-hapus]");
    if (!btn) return;
    const id = btn.dataset.hapus;
    if (!confirm(`Hapus semua pesan di "${NAMA[id] || id}"?`)) return; // CONFIRM BOX
    riwayat[id] = [];
    try {
      await HK.db.simpan(HK.KEY.PESAN, riwayat);
      HK.toast("Riwayat dihapus", "info");
    } catch (err) {
      alert("Gagal menghapus: " + err.message);
    }
    render();
  });

  cari.addEventListener("input", render);
  render();
});