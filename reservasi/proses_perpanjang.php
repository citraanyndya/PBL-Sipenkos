<?php
// Perpanjangan sewa: hanya untuk kamar yang SAMA dan hanya pada bulan terakhir masa sewa.
// Pindah kamar bukan bagian dari perpanjangan (bisa bentrok dengan calon penghuni lain): penghuni
// menyelesaikan masa sewa lebih dulu, lalu reservasi ulang. Penghuni tidak mengisi ulang data diri/KTP.
require_once __DIR__ . '/../includes/auth.php';
wajib_role('penghuni');
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/validasi.php';
$app = require __DIR__ . '/../includes/config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../penghuni/perpanjangan-sewa.php');
}
csrf_verify();
[$d, $err] = validasi_durasi($_POST);
if ($err) {
    set_flash('error', $err);
    redirect('../penghuni/perpanjangan-sewa.php');
}
$durasi = $d['durasi_bulan'];
try {
    $pdo->beginTransaction();
    // Kunci baris penghuni: dua klik/dua tab diproses bergantian.
    $pdo->prepare('SELECT 1 FROM penghuni WHERE id_penghuni = :u FOR UPDATE')->execute(['u' => $_SESSION['user_id']]);
    $menunggu = $pdo->prepare("SELECT 1 FROM pemesanan WHERE id_penghuni = :u AND status_pesanan = 'menunggu_verifikasi'");
    $menunggu->execute(['u' => $_SESSION['user_id']]);
    if ($menunggu->fetch()) {
        throw new Exception('Masih ada pengajuan yang menunggu verifikasi.');
    }
    $stmt = $pdo->prepare(
        "SELECT p.id_pemesanan, p.id_kamar, k.id_cabang, k.kelas_kamar, k.harga_sewa, " . sql_selesai('p') . " AS tgl_selesai
           FROM pemesanan p JOIN kamar k ON k.id_kamar = p.id_kamar
          WHERE p.id_penghuni = :u AND p.status_pesanan = 'diterima' AND " . sql_selesai('p') . " >= CURRENT_DATE
          ORDER BY " . sql_selesai('p') . " DESC LIMIT 1"
    );
    $stmt->execute(['u' => $_SESSION['user_id']]);
    $sewa = $stmt->fetch();
    if (!$sewa) {
        throw new Exception('Tidak ada masa sewa aktif yang dapat diperpanjang.');
    }

    if (!perpanjangan_dibuka($sewa['tgl_selesai'])) {
        throw new Exception('Perpanjangan baru bisa diajukan mulai ' . tgl_indo(tgl_buka_perpanjangan($sewa['tgl_selesai'])) . ' (bulan terakhir masa sewa).');
    }
    $kamar = $sewa['id_kamar'];   // selalu kamar yang sama (status kamar tetap terisi)
    $harga = $sewa['harga_sewa'];
    $hold = $app['hold_jam'];   // pengajuan yang tidak dibayar ikut kedaluwarsa (kamar tetap terisi)
    // Harga yang dilihat penghuni harus sama dengan harga yang dikunci sekarang.
    $kiriman = $_POST['harga_tampil'] ?? [];
    $hargaTampil = (is_array($kiriman) && isset($kiriman[$sewa['kelas_kamar']])) ? filter_var($kiriman[$sewa['kelas_kamar']], FILTER_VALIDATE_INT) : null;
    pastikan_harga_sama($harga, $hargaTampil === false ? null : $hargaTampil);
    $ins = $pdo->prepare(
        "INSERT INTO pemesanan (tgl_mulai, durasi_bulan, harga_sewa_saat_pesan, total_tagihan, status_pesanan, batas_hold, id_penghuni, id_kamar, id_pemesanan_asal)
         VALUES (:mulai, :durasi, :harga, :total, 'menunggu_verifikasi', CASE WHEN CAST(:hold AS INT) IS NULL THEN NULL ELSE NOW() + (CAST(:hold2 AS INT) * INTERVAL '1 hour') END, :u, :kamar, :asal)
         RETURNING id_pemesanan"
    );
    $ins->execute([
        'mulai' => $sewa['tgl_selesai'], 'durasi' => $durasi, 'harga' => $harga, 'total' => $harga * $durasi, 'hold' => $hold, 'hold2' => $hold,
        'u' => $_SESSION['user_id'], 'kamar' => $kamar, 'asal' => $sewa['id_pemesanan'],
    ]);
    $id = $ins->fetchColumn();
    $pdo->commit();
    set_flash('sukses', 'Pengajuan perpanjangan dikirim. Silakan lakukan pembayaran.');
    redirect('../penghuni/status-perpanjangan-sewa.php?id=' . $id);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('error', $e instanceof PDOException ? 'Terjadi kesalahan database, coba lagi.' : $e->getMessage());
    redirect('../penghuni/perpanjangan-sewa.php');
}
