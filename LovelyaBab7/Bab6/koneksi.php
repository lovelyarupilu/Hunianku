<?php
// koneksi.php - koneksi MySQL untuk database "hunianku"
// Pemakaian di halaman lain:  require 'koneksi.php';  lalu pakai $koneksi

// Pengaturan default XAMPP/Laragon; ubah kalau berbeda
const DB_HOST = 'localhost';
const DB_USER = 'root';
const DB_PASS = '';
const DB_NAME = 'hunianku';

// Biar error MySQL dilempar sebagai exception (bukan warning diam-diam)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $koneksi = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $koneksi->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    // Detail error dicatat di log server, tidak ditampilkan ke pengunjung
    error_log('Koneksi database gagal: ' . $e->getMessage());
    http_response_code(500);
    exit('Koneksi database gagal. Pastikan MySQL menyala dan database "' . DB_NAME . '" sudah dibuat.');
}

/* Contoh pemakaian (prepared statement, aman dari SQL injection):

   require 'koneksi.php';
   $stmt = $koneksi->prepare('SELECT * FROM hunian WHERE kota = ?');
   $stmt->bind_param('s', $kota);
   $stmt->execute();
   $hasil = $stmt->get_result();
   while ($baris = $hasil->fetch_assoc()) { ... }
*/
