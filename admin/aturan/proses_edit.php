<?php
require_once __DIR__ . '/../../includes/auth.php';
wajib_role('pengelola');
require_once __DIR__ . '/../../includes/koneksi.php';
require_once __DIR__ . '/../../includes/validasi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('list.php');
}
csrf_verify();

$id = input_int($_POST, 'id') ?? 0;
if ($id < 1) {
    redirect('edit.php');
}

[$d, $err] = validasi_aturan($_POST);
if ($err) {
    set_flash('error', $err);
    $_SESSION['old'] = $d + ['id' => $id];
    redirect('edit.php');
}

$st = $pdo->prepare("UPDATE aturan_kos SET nama_aturan = :nama, deskripsi_aturan = :deskripsi, id_pengelola = :pengelola WHERE id_aturan = :id");
$st->execute([
    'nama'      => $d['nama_aturan'],
    'deskripsi' => $d['deskripsi_aturan'],
    'pengelola' => (int) $_SESSION['user_id'],
    'id'        => $id,
]);

if ($st->rowCount() === 0) {
    set_flash('error', 'Aturan tidak ditemukan (mungkin sudah dihapus).');
} else {
    set_flash('sukses', 'Aturan berhasil diperbarui.');
}
redirect('edit.php');
