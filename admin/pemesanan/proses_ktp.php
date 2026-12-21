<?php
require_once __DIR__ . '/../../includes/auth.php';
wajib_role('pengelola');
require_once __DIR__ . '/../../includes/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('list.php');
}
csrf_verify();

$idPemesanan = (int) ($_POST['id_pemesanan'] ?? 0);
$idPenghuni  = (int) ($_POST['id_penghuni'] ?? 0);
$keputusan   = input_str($_POST, 'status_ktp', 15);
$alasan      = input_str($_POST, 'alasan_tolak_ktp', 255);

if ($idPemesanan <= 0 || $idPenghuni <= 0 || !in_array($keputusan, ['diterima', 'ditolak'], true)) {
    set_flash('error', 'Permintaan verifikasi KTP tidak valid.');
    redirect($idPemesanan > 0 ? 'detail.php?id=' . $idPemesanan : 'list.php');
}

if ($keputusan === 'ditolak' && $alasan === '') {
    set_flash('error', 'Alasan penolakan KTP wajib diisi.');
    redirect('detail.php?id=' . $idPemesanan);
}

try {
    $stmt = $pdo->prepare(
        "UPDATE penghuni
            SET status_ktp = :st,
                alasan_tolak_ktp = :al,
                tgl_verifikasi_ktp = NOW(),
                id_pengelola_ktp = :adm
          WHERE id_penghuni = :u"
    );
    $stmt->execute([
        'st'  => $keputusan,
        'al'  => $keputusan === 'ditolak' ? $alasan : null,
        'adm' => (int) $_SESSION['user_id'],
        'u'   => $idPenghuni,
    ]);

    if ($keputusan === 'diterima') {
        set_flash('sukses', 'Data pribadi & foto KTP telah disetujui.');
    } else {
        set_flash('info', 'Foto KTP ditolak. Penghuni tetap dapat menempati kamar dan menerima pemberitahuan untuk mengunggah ulang KTP.');
    }
} catch (Throwable $e) {
    error_log('SIPENKOS proses_ktp: ' . $e->getMessage());
    set_flash('error', 'Gagal memperbarui status KTP.');
}

redirect('detail.php?id=' . $idPemesanan);
