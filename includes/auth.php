<?php
// Guard clause: include di baris paling atas setiap halaman terproteksi.
// Setelah itu panggil wajib_role('penghuni') atau wajib_role('pengelola').
require_once __DIR__ . '/bootstrap.php';

if (empty($_SESSION['user_id'])) {
    // Simpan halaman tujuan (hanya GET) agar setelah login kembali ke sini.
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
        $_SESSION['setelah_login'] = $_SERVER['REQUEST_URI'];
    }
    if (empty($_SESSION['flash'])) {   // jangan menimpa pesan lain, mis. "Sesi berakhir"
        set_flash('error', 'Silakan login terlebih dahulu.');
    }
    header('Location: ' . $base . 'calon-penghuni/login.php');
    exit;
}

/** Batasi halaman untuk role tertentu ('penghuni' atau 'pengelola'). */
function wajib_role(string ...$role): void
{
    if (!in_array($_SESSION['role'] ?? '', $role, true)) {
        http_response_code(403);
        exit('Akses ditolak: akun Anda tidak diizinkan membuka halaman ini.');
    }
}
