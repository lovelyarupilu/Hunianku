<?php
// session.php - dipanggil paling atas di setiap halaman yang memakai session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Akun demo (selalu tersedia)
const AKUN_DEMO_EMAIL = 'vey@gmail.com';
const AKUN_DEMO_PASS  = '123456';
const AKUN_DEMO_NAMA  = 'Vey Jeanin';

// Akun admin (selalu tersedia)
const AKUN_ADMIN_EMAIL = 'admin@hunianku.com';
const AKUN_ADMIN_PASS  = 'admin123';
const AKUN_ADMIN_NAMA  = 'Admin HunianKu';

function sudah_login(): bool {
    return isset($_SESSION['user']);
}

// Panggil di halaman yang wajib login
function wajib_login(): void {
    if (!sudah_login()) {
        header('Location: login.php');
        exit;
    }
}

function adalah_admin(): bool {
    return ($_SESSION['user']['role'] ?? '') === 'admin';
}

// Panggil di halaman admin: belum login -> login, bukan admin -> dashboard
function wajib_admin(): void {
    wajib_login();
    if (!adalah_admin()) {
        header('Location: dashboard.php');
        exit;
    }
}

// Halaman tujuan sesuai peran: admin -> admin.php, user -> dashboard.php
function halaman_beranda(): string {
    return adalah_admin() ? 'admin.php' : 'dashboard.php';
}

// Halaman khusus USER: guest -> login, admin -> admin.php
function wajib_user(): void {
    wajib_login();
    if (adalah_admin()) {
        header('Location: admin.php');
        exit;
    }
}

// Halaman khusus TAMU (belum login), mis. index.php: yang sudah login diarahkan ke beranda sesuai perannya
function wajib_tamu(): void {
    if (sudah_login()) {
        header('Location: ' . halaman_beranda());
        exit;
    }
}

function nama_user(): string {
    return $_SESSION['user']['nama'] ?? 'Tamu';
}

function telepon_user(): string {
    return $_SESSION['user']['telepon'] ?? '';
}

function alamat_user(): string {
    return $_SESSION['user']['alamat'] ?? '';
}

function email_user(): string {
    return $_SESSION['user']['email'] ?? '';
}

// Escape output supaya aman dari XSS
function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}