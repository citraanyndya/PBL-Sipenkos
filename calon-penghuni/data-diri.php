<?php
// DATA DIRI penghuni: status verifikasi KTP, perbaikan/unggah ulang bila ditolak, ubah kontak darurat.
// Data diri cukup diisi SATU KALI (saat reservasi pertama); halaman ini hanya untuk memperbaiki.
$base = '../';
require_once __DIR__ . '/../includes/auth.php';
wajib_role('penghuni');
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/fe.php';

// Penghuni dengan sewa aktif dialihkan ke dasbor/halaman penghuni aktif
if (fe_sewa_aktif($pdo)) {
    redirect('../penghuni/data-diri.php');
}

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
$aksiForm = '../calon-penghuni/proses_data_diri.php';

// Render halaman
fe_awal_calon($pdo, 'Data Diri', ['data-diri'], 'kamar');
echo '<main class="section-halaman"><div class="container">';
require __DIR__ . '/../includes/data_diri_view.php';
echo '</div></main>';
fe_akhir_calon(['calon-penghuni/validasi-input']);