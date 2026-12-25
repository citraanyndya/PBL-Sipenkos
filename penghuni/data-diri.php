<?php
// DATA DIRI penghuni aktif: status verifikasi KTP, perbaikan/unggah ulang bila ditolak, ubah kontak darurat.
$base = '../';
require_once __DIR__ . '/../includes/auth.php';
wajib_role('penghuni');
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/fe.php';

// Ambil data diri dan status verifikasi KTP penghuni
$u  = (int) $_SESSION['user_id'];
$st = $pdo->prepare('
    SELECT
        nama_lengkap,
        no_hp,
        nik,
        foto_ktp,
        kontak_darurat,
        nama_kontak_darurat,
        hubungan_kontak_darurat,
        status_ktp,
        alasan_tolak_ktp
    FROM penghuni
    WHERE id_penghuni = :u
');
$st->execute(['u' => $u]);
$g = $st->fetch();

// Ambil dan bersihkan input lama bila ada validasi gagal sebelumnya
$old = $_SESSION['old'] ?? [];
unset($_SESSION['old']);

// Status verifikasi & badge tampilan
$statusKtp      = $g['status_ktp'] ?? 'belum';
$terkunci       = $statusKtp === 'diterima'; // KTP terverifikasi: NIK/foto tidak diubah sendiri
$perluPerbaikan = $statusKtp === 'ditolak';

$daftarPill = [
    'belum'    => ['Belum diisi', ''],
    'menunggu' => ['Menunggu verifikasi', 'dd-menunggu'],
    'diterima' => ['Terverifikasi', 'dd-ok'],
    'ditolak'  => ['Ditolak, perlu diperbaiki', 'dd-ditolak'],
];
$pill     = $daftarPill[$statusKtp] ?? ['Belum diisi', ''];
$aksiForm = '../calon-penghuni/proses-data-diri.php';

// Render halaman dengan kerangka penghuni aktif
fe_awal_penghuni($pdo, 'Data Diri', ['dashboard'], 'datadiri');
echo '<main class="section-halaman"><div class="container">';
require __DIR__ . '/../includes/data_diri_view.php';
echo '</div></main>';
fe_akhir_penghuni(['calon-penghuni/validasi-input']);
