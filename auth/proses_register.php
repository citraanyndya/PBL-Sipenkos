<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/validasi.php';
require_once __DIR__ . '/../includes/throttle.php';
require_once __DIR__ . '/../includes/notif_email.php';
$app = require __DIR__ . '/../includes/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../calon-penghuni/registrasi.php');
}
csrf_verify();

// Batasi registrasi massal/otomatis dari satu IP.
$kunciDaftar = throttle_kunci('daftar');
if (throttle_terblokir($pdo, $kunciDaftar, $app['daftar_maks'], 60)) {
    set_flash('error', 'Terlalu banyak pendaftaran dari jaringan ini. Coba lagi dalam 1 jam.');
    redirect('../calon-penghuni/registrasi.php');
}
throttle_catat($pdo, $kunciDaftar);

[$d, $err] = validasi_registrasi($_POST);
$ingat = [
    'nama_lengkap' => trim((string) ($d['nama_lengkap'] ?? '')),
    'no_hp'        => trim((string) ($d['no_hp'] ?? '')),
    'email'        => trim((string) ($d['email'] ?? '')),
];
if ($err) {
    set_flash('error', $err);
    $_SESSION['old'] = $ingat;
    redirect('../calon-penghuni/registrasi.php');
}

// Email harus unik di SELURUH akun (penghuni + pengelola), tanpa membedakan huruf besar/kecil, karena login memakai satu form tanpa pilihan peran.
$cek = $pdo->prepare("SELECT 1 FROM penghuni WHERE lower(email) = :e UNION ALL SELECT 1 FROM pengelola WHERE lower(email) = :e2");
$cek->execute(['e' => $d['email'], 'e2' => $d['email']]);
if ($cek->fetch()) {
    set_flash('error', 'Email ini sudah terdaftar. Silakan masuk, atau gunakan email lain.');
    $_SESSION['old'] = $ingat;
    redirect('../calon-penghuni/registrasi.php');
}

try {
    $pdo->prepare(
        "INSERT INTO penghuni (nama_lengkap, no_hp, email, password_penghuni)
         VALUES (:nama, :hp, :em, :pw)"
    )->execute(['nama' => $d['nama_lengkap'], 'hp' => $d['no_hp'], 'em' => $d['email'], 'pw' => password_hash($d['password'], PASSWORD_DEFAULT)]);
} catch (PDOException $e) {
    // Dua pendaftaran dengan email sama pada saat bersamaan: ditangkap oleh UNIQUE di database.
    set_flash('error', $e->getCode() === '23505' ? 'Email ini sudah terdaftar. Silakan masuk, atau gunakan email lain.' : 'Terjadi kesalahan, coba lagi.');
    $_SESSION['old'] = $ingat;
    redirect('../calon-penghuni/registrasi.php');
}

notif_selamat_datang($pdo, $d['email'], $d['nama_lengkap']);
set_flash('sukses', 'Registrasi berhasil, silakan masuk dengan email dan kata sandi kamu.');
redirect('../calon-penghuni/login.php');
