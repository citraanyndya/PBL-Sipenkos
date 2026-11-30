<?php
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('list.php');
}
csrf_verify();

// Penanda "sudah dibaca" disimpan di session karena PDM belum punya tabel notifikasi.
$_SESSION['notif_dibaca'] = time();
$tujuan = ['penghuni' => '../penghuni/notifikasi.php', 'calon' => '../calon-penghuni/notifikasi.php'][$_POST['kembali'] ?? ''] ?? 'list.php';
redirect($tujuan);
