<?php
require_once __DIR__ . '/../../includes/auth.php';
wajib_role('pengelola');
require_once __DIR__ . '/../../includes/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('list.php');
}
csrf_verify();

$st = $pdo->prepare(
    "INSERT INTO penagihan (id_pemesanan, id_pengelola)
     SELECT id_pemesanan, CAST(:adm AS INT) FROM pemesanan
      WHERE id_pemesanan = :id AND status_pesanan IN ('diterima', 'menunggu_verifikasi')
     ON CONFLICT (id_pemesanan, hari_tagih) DO NOTHING"
);
$st->execute(['adm' => (int) $_SESSION['user_id'], 'id' => (int) ($_POST['id'] ?? 0)]);
if ($st->rowCount()) {
    set_flash('sukses', 'Pengingat tagihan dikirim.');
} else {
    set_flash('info', 'Sudah ditagih hari ini.');
}
redirect('list.php');
