<?php
require_once __DIR__ . '/../../includes/auth.php';
wajib_role('pengelola');
require_once __DIR__ . '/../../includes/koneksi.php';
require_once __DIR__ . '/../../includes/validasi.php';
$judul_halaman = "Pengeluaran";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('list.php');
}
csrf_verify();

// Normalisasi format nominal ribuan (mis. "50.000", "49.999", "Rp 50.000", atau "50000,00") menjadi bilangan bulat murni
$rawBiaya = trim((string) ($_POST['jml_biaya'] ?? ''));
$rawBiaya = trim(preg_replace('/^(rp|idr)\s*/i', '', $rawBiaya));
if ($rawBiaya !== '' && !str_starts_with($rawBiaya, '-')) {
    $rawBiaya = preg_replace('/[.,]\d{1,2}$/', '', $rawBiaya);
    $digitsOnly = preg_replace('/\D+/', '', $rawBiaya);
    $_POST['jml_biaya'] = $digitsOnly !== '' ? $digitsOnly : '0';
}

[$d, $err] = validasi_pengeluaran($_POST);
if ($err) {
    set_flash('error', $err);
    $_SESSION['old'] = $d;
    redirect('tambah.php');
}

$idCabangInt = max(1, (int) preg_replace('/\D+/', '', (string) ($_POST['id_cabang'] ?? '1')));

try {
    try {
        $pdo->prepare(
            "INSERT INTO pengeluaran_operasional (tgl_pengeluaran, kategori, deskripsi_pengeluaran, jml_biaya, id_pengelola, id_cabang)
             VALUES (:tgl_pengeluaran, :kategori, :deskripsi_pengeluaran, :jml_biaya, :adm, :cabang)"
        )->execute([
            'tgl_pengeluaran'       => $d['tgl_pengeluaran'],
            'kategori'              => $d['kategori'],
            'deskripsi_pengeluaran' => $d['deskripsi_pengeluaran'],
            'jml_biaya'             => $d['jml_biaya'],
            'adm'                   => $_SESSION['user_id'],
            'cabang'                => $idCabangInt,
        ]);
    } catch (PDOException $eCol) {
        // Fallback apabila database lokal belum memiliki kolom id_cabang
        $pdo->prepare(
            "INSERT INTO pengeluaran_operasional (tgl_pengeluaran, kategori, deskripsi_pengeluaran, jml_biaya, id_pengelola)
             VALUES (:tgl_pengeluaran, :kategori, :deskripsi_pengeluaran, :jml_biaya, :adm)"
        )->execute([
            'tgl_pengeluaran'       => $d['tgl_pengeluaran'],
            'kategori'              => $d['kategori'],
            'deskripsi_pengeluaran' => $d['deskripsi_pengeluaran'],
            'jml_biaya'             => $d['jml_biaya'],
            'adm'                   => $_SESSION['user_id'],
        ]);
    }
    set_flash('sukses', 'Pengeluaran berhasil ditambahkan.');
    redirect('list.php');
} catch (Throwable $e) {
    error_log('SIPENKOS tambah pengeluaran: ' . $e->getMessage());
    set_flash('error', 'Gagal menyimpan data pengeluaran. Periksa kembali isian formulir.');
    $_SESSION['old'] = $d;
    redirect('tambah.php');
}
