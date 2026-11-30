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
if ($id > 0) {
    $st = $pdo->prepare("DELETE FROM aturan_kos WHERE id_aturan = :id");
    $st->execute(['id' => $id]);
    set_flash($st->rowCount() ? 'sukses' : 'error', $st->rowCount() ? 'Aturan berhasil dihapus.' : 'Aturan tidak ditemukan.');
}
redirect('edit.php');
