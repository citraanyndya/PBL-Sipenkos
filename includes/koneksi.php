<?php
// Koneksi PostgreSQL via PDO_PGSQL.
// Lokal (XAMPP/Laragon): memakai nilai bawaan di bawah.
// Server (Railway): nilai diambil dari environment variable DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS.
$host = getenv('DB_HOST') ?: 'localhost';
$port = getenv('DB_PORT') ?: '5432';
$db   = getenv('DB_NAME') ?: 'pblsipenkos';
$user = getenv('DB_USER') ?: 'postgres';
$pass = getenv('DB_PASS') ?: '';
$ssl  = getenv('DB_SSLMODE') ?: 'prefer';

try {
    $dsn = "pgsql:host=$host;port=$port;dbname=$db;sslmode=$ssl;connect_timeout=10";
    $pdo = new PDO($dsn, $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec("SET TIME ZONE 'Asia/Jakarta'");
} catch (PDOException $e) {
    // Detail teknis hanya ke log server; pengunjung tidak boleh melihat host/user database.
    error_log('SIPENKOS koneksi database gagal: ' . $e->getMessage());
    http_response_code(500);
    exit('Layanan sedang tidak tersedia. Periksa pengaturan di includes/koneksi.php (lihat log error PHP untuk detailnya).');
}

// Lepas hold kamar yang sudah habis (PHP tidak punya proses latar belakang, jadi dicek
// setiap request yang membuka database). Diabaikan bila tabel belum dibuat.
require_once __DIR__ . '/hold.php';
try {
    lepas_hold_kedaluwarsa($pdo);
} catch (Throwable $e) {
    // belum ada tabel pemesanan/kamar
}