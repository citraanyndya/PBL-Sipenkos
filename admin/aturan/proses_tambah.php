<?php
require_once __DIR__ . '/../../includes/auth.php';
wajib_role('pengelola');
require_once __DIR__ . '/../../includes/koneksi.php';
require_once __DIR__ . '/../../includes/validasi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('list.php');
}
csrf_verify();

[$d, $err] = validasi_aturan($_POST);
if ($err) {
    set_flash('error', $err);
    $_SESSION['old'] = $d + ['id' => 0];
    redirect('edit.php');
}

$pdo->prepare("INSERT INTO aturan_kos (nama_aturan, deskripsi_aturan, id_pengelola) VALUES (:nama, :deskripsi, :pengelola)")->execute([
    'nama'      => $d['nama_aturan'],
    'deskripsi' => $d['deskripsi_aturan'],
    'pengelola' => (int) $_SESSION['user_id'],
]);

set_flash('sukses', 'Aturan berhasil ditambahkan.');
redirect('edit.php');
