<?php
// Unggah bukti pembayaran: transfer (bukti transfer) atau tunai (foto kwitansi); penuh, DP, atau pelunasan.
require_once __DIR__ . '/../includes/auth.php';
wajib_role('penghuni');
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/upload.php';
require_once __DIR__ . '/../includes/pemesanan.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../penghuni/index.php');
}
csrf_verify();

$id = input_int($_POST, 'id_pemesanan') ?? 0;
$kembali = input_str($_POST, 'kembali', 12);
$kembali = in_array($kembali, ['perpanjangan', 'tagihan'], true) ? $kembali : 'reservasi';   // whitelist
$metode = input_str($_POST, 'metode', 10);
$jenis = input_str($_POST, 'jenis', 10);
$url = fn(string $tujuan) => $tujuan;
$halamanBayar = $kembali === 'perpanjangan' ? '../penghuni/status-perpanjangan-sewa.php?id=' . $id : '../calon-penghuni/pembayaran.php?id=' . $id;
$halamanHasil = match ($kembali) {
    'perpanjangan' => '../penghuni/status-perpanjangan-sewa.php?id=' . $id,
    'tagihan' => '../penghuni/tagihan.php',
    default => '../calon-penghuni/status-reservasi.php?id=' . $id,
};

$nama = null;
try {
    if (!isset(METODE_BAYAR[$metode])) {
        throw new Exception('Pilih metode pembayaran (transfer atau tunai).');
    }
    if (!isset(JENIS_BAYAR[$jenis])) {
        throw new Exception('Pilih jenis pembayaran (penuh, DP, atau pelunasan).');
    }
    $nama = simpan_upload('bukti_transfer', 'bukti');   // tunai: foto kwitansi, transfer: bukti transfer (JPG/PNG, MIME asli dicek)
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("SELECT * FROM pemesanan WHERE id_pemesanan = :id AND id_penghuni = :u FOR UPDATE");
    $stmt->execute(['id' => $id, 'u' => $_SESSION['user_id']]);
    $p = $stmt->fetch();
    if (!$p) {
        throw new Exception('Reservasi tidak ditemukan.');
    }
    if (!in_array($p['status_pesanan'], ['menunggu_verifikasi', 'diterima'], true)) {
        throw new Exception('Reservasi berstatus "' . $p['status_pesanan'] . '", bukti tidak dapat diunggah.');
    }
    $cek = $pdo->prepare("SELECT 1 FROM pembayaran WHERE id_pemesanan = :id AND status_bayar = 'menunggu'");
    $cek->execute(['id' => $id]);
    if ($cek->fetch()) {
        throw new Exception('Bukti sebelumnya masih menunggu verifikasi.');
    }
    // Pemesanan yang sudah diterima hanya boleh menerima PELUNASAN; sebelum diterima hanya penuh/DP.
    if ($p['status_pesanan'] === 'diterima' && $jenis !== 'pelunasan') {
        throw new Exception('Reservasi sudah diterima. Pilih pelunasan untuk membayar sisa tagihan.');
    }
    if ($p['status_pesanan'] === 'menunggu_verifikasi' && $jenis === 'pelunasan') {
        throw new Exception('Pelunasan hanya tersedia setelah DP diterima pemilik.');
    }
    $jumlah = hitung_nominal_bayar($p, total_terbayar($pdo, $id), $jenis);   // nominal dihitung server

    // Unggah ulang setelah ditolak = BARIS pembayaran baru pada pemesanan yang sama.
    $pdo->prepare(
        "INSERT INTO pembayaran (jml_bayar, bukti_transfer, status_bayar, metode_bayar, jenis_bayar, id_pemesanan)
         VALUES (:jml, :bukti, 'menunggu', :metode, :jenis, :id)"
    )->execute(['jml' => $jumlah, 'bukti' => $nama, 'metode' => $metode, 'jenis' => $jenis, 'id' => $id]);
    $pdo->commit();
    require_once __DIR__ . '/../includes/notif_email.php';
    notif_admin_bukti_baru($pdo, (int) $id, $jenis, (float) $jumlah);   // email ke pemilik
    set_flash('sukses', ($metode === 'tunai' ? 'Foto kwitansi' : 'Bukti transfer') . ' terkirim (' . JENIS_BAYAR[$jenis] . ' ' . rupiah($jumlah) . '), menunggu verifikasi pemilik.');
    redirect($halamanHasil);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    hapus_upload('bukti', $nama);
    set_flash('error', $e instanceof PDOException ? 'Terjadi kesalahan database, coba lagi.' : $e->getMessage());
    redirect($halamanBayar);
}
