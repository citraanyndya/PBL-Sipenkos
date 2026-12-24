<?php
require_once __DIR__ . '/../../includes/auth.php';
wajib_role('pengelola');
require_once __DIR__ . '/../../includes/koneksi.php';
require_once __DIR__ . '/../../includes/pemesanan.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('list.php');
}
csrf_verify();

$id = (int) ($_POST['id'] ?? 0);
try {
    $adm = (int) $_SESSION['user_id'];
    $idBayar = (int) ($_POST['id_pembayaran'] ?? 0);
    if ($idBayar > 0) {
        $cekBayar = $pdo->prepare(
            'SELECT p.status_pesanan
               FROM pembayaran b JOIN pemesanan p ON p.id_pemesanan = b.id_pemesanan
              WHERE b.id_pembayaran = :bayar AND p.id_pemesanan = :pesanan'
        );
        $cekBayar->execute(['bayar' => $idBayar, 'pesanan' => $id]);
        $statusPesanan = $cekBayar->fetchColumn();
        if ($statusPesanan === 'diterima') {
            pembayaran_terima_susulan($pdo, $idBayar, $adm);
        } elseif ($statusPesanan === 'menunggu_verifikasi') {
            pemesanan_terima($pdo, $id, $adm);
        } else {
            throw new Exception('Pembayaran tidak ditemukan atau status pemesanan sudah berubah.');
        }
    } else {
        pemesanan_terima($pdo, $id, $adm);
    }
    // Begitu resmi menjadi penghuni, KTP yang sudah terlampir langsung otomatis di-ACC (kecuali nanti ditolak manual oleh admin).
    try {
        $pdo->prepare(
            "UPDATE penghuni
                SET status_ktp = 'diterima', alasan_tolak_ktp = NULL, tgl_verifikasi_ktp = NOW(), id_pengelola_ktp = :adm
              WHERE id_penghuni = (SELECT id_penghuni FROM pemesanan WHERE id_pemesanan = :id)
                AND foto_ktp IS NOT NULL AND foto_ktp <> '' AND status_ktp = 'menunggu'"
        )->execute(['adm' => $adm, 'id' => $id]);
    } catch (Throwable $ignore) {
    }
    set_flash('sukses', 'Pembayaran diterima, kamar berstatus terisi.');
} catch (Exception $e) {
    set_flash('error', $e->getMessage());
}
redirect(($_POST['kembali'] ?? '') === 'list' ? 'list.php' : 'detail.php?id=' . $id);
