<?php
require_once __DIR__ . '/../includes/auth.php';
wajib_role('penghuni');
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/validasi.php';
require_once __DIR__ . '/../includes/upload.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('data-diri.php');
}
csrf_verify();
require_once __DIR__ . '/../includes/fe.php';
$u = (int) $_SESSION['user_id'];

$d = [
    'nik' => input_str($_POST, 'nik', 16), 'kontak_darurat' => input_str($_POST, 'kontak_darurat', 20),
    'nama_kontak' => input_str($_POST, 'nama_kontak', 100), 'hubungan_kontak' => input_str($_POST, 'hubungan_kontak', 30),
];
$fotoBaru = null;
try {
    $pdo->beginTransaction();
    $s = $pdo->prepare('SELECT nik, foto_ktp, status_ktp FROM penghuni WHERE id_penghuni = :u FOR UPDATE');
    $s->execute(['u' => $u]);
    $g = $s->fetch();
    if (!$g) {
        throw new Exception('Akun tidak ditemukan.');
    }
    $terkunci = $g['status_ktp'] === 'diterima';
    $diperbaiki = false;
    $err = validasi_data_diri($d, !$terkunci);
    if ($err) {
        throw new Exception(implode(' ', $err));
    }
    $d['kontak_darurat'] = normalisasi_hp($d['kontak_darurat']);

    if ($terkunci) {
        // KTP sudah terverifikasi: hanya kontak darurat yang boleh diubah.
        $pdo->prepare('UPDATE penghuni SET kontak_darurat = :kd, nama_kontak_darurat = :nk, hubungan_kontak_darurat = :hk WHERE id_penghuni = :u')
            ->execute(['kd' => $d['kontak_darurat'], 'nk' => $d['nama_kontak'], 'hk' => $d['hubungan_kontak'], 'u' => $u]);
        $pesan = 'Kontak darurat diperbarui.';
    } else {
        $fotoBaru = simpan_upload('foto_ktp', 'ktp', false);
        $nikBerubah = $d['nik'] !== (string) $g['nik'];
        $diperbaiki = $fotoBaru !== null || $nikBerubah;
        if ($g['status_ktp'] === 'ditolak' && !$diperbaiki) {
            throw new Exception('Data diri kamu sebelumnya ditolak. Unggah foto KTP yang baru atau perbaiki NIK agar bisa diperiksa ulang.');
        }
        if (!$fotoBaru && !$g['foto_ktp']) {
            throw new Exception('Foto KTP wajib diunggah.');
        }
        if ($nikBerubah) {
            pastikan_nik_unik($pdo, $d['nik'], $u);   // satu NIK tidak boleh dipakai akun lain
        }
        $pdo->prepare(
            "UPDATE penghuni SET nik = :nik, foto_ktp = :ktp, kontak_darurat = :kd, nama_kontak_darurat = :nk, hubungan_kontak_darurat = :hk,
                    status_ktp = CASE WHEN :diperbaiki THEN 'menunggu' ELSE status_ktp END,
                    alasan_tolak_ktp = CASE WHEN :diperbaiki2 THEN NULL ELSE alasan_tolak_ktp END,
                    tgl_verifikasi_ktp = CASE WHEN :diperbaiki3 THEN NULL ELSE tgl_verifikasi_ktp END
              WHERE id_penghuni = :u"
        )->execute([
            'nik' => $d['nik'], 'ktp' => $fotoBaru ?: $g['foto_ktp'], 'kd' => $d['kontak_darurat'], 'nk' => $d['nama_kontak'], 'hk' => $d['hubungan_kontak'],
            'diperbaiki' => $diperbaiki ? 't' : 'f', 'diperbaiki2' => $diperbaiki ? 't' : 'f', 'diperbaiki3' => $diperbaiki ? 't' : 'f', 'u' => $u,
        ]);
        $pesan = $diperbaiki ? 'Data diri dikirim ulang. Pengelola akan memeriksanya; sewa kamu tidak terpengaruh.' : 'Data diri diperbarui.';
    }
    $pdo->commit();
    if ($fotoBaru && !empty($g['foto_ktp'])) {
        hapus_upload('ktp', $g['foto_ktp']);
    }
    set_flash('sukses', $pesan);
    if (!$terkunci && $diperbaiki) {
        require_once __DIR__ . '/../includes/notif_email.php';
        notif_admin_ktp_dikirim($pdo, $u);
    }
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    hapus_upload('ktp', $fotoBaru);
    if ($e instanceof PDOException) {
        $pesan = $e->getCode() === '23505' ? 'NIK ini sudah terdaftar pada akun lain, sehingga tidak dapat dipakai lagi.' : 'Terjadi kesalahan database, coba lagi.';
        if ($e->getCode() !== '23505') { error_log('SIPENKOS data diri: ' . $e->getMessage()); }
    } else {
        $pesan = $e->getMessage();
    }
    set_flash('error', $pesan);
    $_SESSION['old'] = $d;
}
// Penghuni aktif kembali ke Data Diri di dasbor penghuninya; calon penghuni ke halaman calon.
redirect(fe_sewa_aktif($pdo) ? '../penghuni/data-diri.php' : 'data-diri.php');
