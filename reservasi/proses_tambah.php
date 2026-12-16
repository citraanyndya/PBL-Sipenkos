<?php
require_once __DIR__ . '/../includes/auth.php';
wajib_role('penghuni');
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/fe.php';
require_once __DIR__ . '/../includes/validasi.php';
require_once __DIR__ . '/../includes/upload.php';
$app = require __DIR__ . '/../includes/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../calon-penghuni/daftar-kamar.php');
}
csrf_verify();

$idPenghuni = (int) $_SESSION['user_id'];

// Data diri (NIK, KTP, kontak darurat) cukup diisi SATU KALI. Bila sudah lengkap, tidak diminta lagi dan kiriman dari browser diabaikan.
$cekData = $pdo->prepare('SELECT nik, foto_ktp, kontak_darurat, nama_kontak_darurat, hubungan_kontak_darurat FROM penghuni WHERE id_penghuni = :id');
$cekData->execute(['id' => $idPenghuni]);
$dataLengkap = data_diri_lengkap($cekData->fetch() ?: null);

[$d, $err] = validasi_reservasi($_POST, !$dataLengkap);
if (($_POST['setuju'] ?? '') !== '1') {
    $err[] = 'Kamu harus menyetujui aturan kos.';
}
$balik = '../calon-penghuni/form-sewa.php?cabang=' . (int) $d['cabang'] . '&kelas=' . urlencode($d['kelas']) . '&durasi=' . (int) $d['durasi_bulan'];
$_SESSION['old'] = ['tgl_mulai' => $d['tgl_mulai'], 'kontak_darurat' => $d['kontak_darurat'], 'nama_kontak' => $d['nama_kontak'], 'hubungan_kontak' => $d['hubungan_kontak'], 'nik' => $d['nik']];
if ($err) {
    set_flash('error', $err);
    redirect($balik);
}

$fotoBaru = null;
try {
    $fotoBaru = $dataLengkap ? null : simpan_upload('foto_ktp', 'ktp', false);
    $pdo->beginTransaction();

    // (1) Kunci baris penghuni: dua permintaan dari akun yang sama (mis. HP + laptop) diserialkan,
    //     sehingga pemeriksaan "masih punya reservasi aktif" di bawah tidak bisa dilompati.
    $kp = $pdo->prepare("SELECT nik, foto_ktp, status_ktp FROM penghuni WHERE id_penghuni = :id FOR UPDATE");
    $kp->execute(['id' => $idPenghuni]);
    $penghuni = $kp->fetch();
    if (!$penghuni) {
        throw new Exception('Akun tidak ditemukan.');
    }

    $aktif = $pdo->prepare("SELECT COUNT(*) FROM pemesanan p WHERE p.id_penghuni = :id AND " . sql_pemesanan_aktif('p'));
    $aktif->execute(['id' => $idPenghuni]);
    if ($aktif->fetchColumn() > 0) {
        throw new Exception('Kamu masih memiliki reservasi/sewa yang aktif.');
    }

    $ked = $pdo->prepare("SELECT COUNT(*) FROM pemesanan WHERE id_penghuni = :id AND status_pesanan = 'kedaluwarsa' AND tgl_pemesanan > NOW() - INTERVAL '7 days'");
    $ked->execute(['id' => $idPenghuni]);
    if ($ked->fetchColumn() >= $app['maks_kedaluwarsa']) {
        throw new Exception('Reservasi kamu sudah beberapa kali kedaluwarsa. Coba lagi setelah beberapa hari atau hubungi pengelola.');
    }

    // (2) Pilih kamar DI CABANG YANG DIPILIH. SKIP LOCKED: kamar yang sedang dipegang transaksi lain dilewati.
    //     Urut termurah dulu agar sama dengan harga yang ditampilkan di formulir.
    $cb = $pdo->prepare('SELECT 1 FROM cabang WHERE id_cabang = :c AND aktif');
    $cb->execute(['c' => $d['cabang']]);
    if (!$cb->fetch()) {
        throw new Exception('Lokasi kos tidak ditemukan.');
    }
    $sql = "SELECT id_kamar, nomor_kamar, harga_sewa FROM kamar
             WHERE id_cabang = :c AND kelas_kamar = :k AND status_kamar = 'tersedia' ORDER BY harga_sewa, nomor_kamar LIMIT 1 FOR UPDATE";
    $cari = $pdo->prepare($sql . " SKIP LOCKED");
    $cari->execute(['c' => $d['cabang'], 'k' => $d['kelas']]);
    $kamar = $cari->fetch();
    if (!$kamar) {
        // Mungkin kamar terakhir masih dipegang transaksi lain yang bisa saja gagal/batal.
        // Tunggu sebentar (maks. 3 detik): jika transaksi itu sukses, status berubah dan kita gagal;
        // jika batal, kamar kembali tersedia dan kita yang mendapatkannya.
        $pdo->exec("SET LOCAL lock_timeout = '3s'");
        $cari = $pdo->prepare($sql);
        $cari->execute(['c' => $d['cabang'], 'k' => $d['kelas']]);
        $kamar = $cari->fetch();
    }
    if (!$kamar) {
        throw new Exception('Maaf, kamar tipe ini baru saja dipesan orang lain dan sekarang sudah penuh.');
    }

    // (2b) Harga yang dilihat pengguna harus sama dengan harga yang akan ditagih.
    pastikan_harga_sama($kamar['harga_sewa'], input_int($_POST, 'harga_tampil'));

    // (3) Data diri: hanya ditulis bila belum lengkap. NIK wajib unik antar akun.
    if (!$dataLengkap) {
        pastikan_nik_unik($pdo, $d['nik'], $idPenghuni);
        $foto = $fotoBaru ?: $penghuni['foto_ktp'];
        if (!$foto) {
            throw new Exception('Foto KTP wajib diunggah.');
        }
        // Data penunjang: statusnya "menunggu" dan diverifikasi pengelola SETELAH pembayaran, tidak menahan pemesanan.
        $pdo->prepare("UPDATE penghuni SET nik = :nik, kontak_darurat = :kd, nama_kontak_darurat = :nk, hubungan_kontak_darurat = :hk, foto_ktp = :ktp,
                              status_ktp = 'menunggu', alasan_tolak_ktp = NULL, tgl_verifikasi_ktp = NULL WHERE id_penghuni = :id")
            ->execute(['nik' => $d['nik'], 'kd' => $d['kontak_darurat'], 'nk' => $d['nama_kontak'], 'hk' => $d['hubungan_kontak'], 'ktp' => $foto, 'id' => $idPenghuni]);
    }

    // (4) Hold kamar: kamar "ditahan" dan batas_hold terisi. kode_booking dibuat otomatis oleh trigger database.
    $pdo->prepare("UPDATE kamar SET status_kamar = 'ditahan' WHERE id_kamar = :k")->execute(['k' => $kamar['id_kamar']]);
    $ins = $pdo->prepare(
        "INSERT INTO pemesanan (tgl_mulai, durasi_bulan, harga_sewa_saat_pesan, total_tagihan, status_pesanan, batas_hold, id_penghuni, id_kamar)
         VALUES (:mulai, :durasi, :harga, :total, 'menunggu_verifikasi', NOW() + (:jam * INTERVAL '1 hour'), :penghuni, :kamar)
         RETURNING id_pemesanan"
    );
    $ins->execute([
        'mulai' => $d['tgl_mulai'], 'durasi' => $d['durasi_bulan'], 'harga' => $kamar['harga_sewa'], 'total' => $kamar['harga_sewa'] * $d['durasi_bulan'],
        'jam' => $app['hold_jam'], 'penghuni' => $idPenghuni, 'kamar' => $kamar['id_kamar'],
    ]);
    $idPemesanan = $ins->fetchColumn();

    $pdo->commit();
    if ($fotoBaru && $penghuni['foto_ktp']) {
        hapus_upload('ktp', $penghuni['foto_ktp']);
    }
    unset($_SESSION['old']);
    if (!$dataLengkap) {
        require_once __DIR__ . '/../includes/notif_email.php';
        notif_admin_ktp_dikirim($pdo, $idPenghuni);   // data diri baru menunggu verifikasi
    }
    set_flash('sukses', 'Reservasi dikirim dan kamar ditahan sementara. Silakan bayar sekarang; data diri diverifikasi pengelola setelahnya.');
    redirect('../calon-penghuni/pembayaran.php?id=' . $idPemesanan);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    hapus_upload('ktp', $fotoBaru);
    if ($e instanceof PDOException) {
        $m = $e->getMessage();
        if ($e->getCode() === '23505') {            // jaring pengaman database
            if (strpos($m, 'uq_pemesanan_hold_kamar') !== false) {
                $pesan = 'Maaf, kamar tersebut baru saja dipesan orang lain. Silakan coba lagi.';
            } elseif (strpos($m, 'uq_pemesanan_pending_penghuni') !== false) {
                $pesan = 'Kamu sudah memiliki reservasi yang sedang menunggu.';
            } else {   // penghuni_nik_key: dua akun mengirim NIK yang sama pada saat bersamaan
                $pesan = 'NIK ini sudah terdaftar pada akun lain, sehingga tidak dapat dipakai lagi.';
            }
        } elseif ($e->getCode() === '55P03') {      // lock_timeout
            $pesan = 'Sistem sedang sibuk memproses pesanan lain. Silakan coba lagi sebentar lagi.';
        } else {
            error_log('SIPENKOS reservasi: ' . $m);
            $pesan = 'Terjadi kesalahan database, coba lagi.';
        }
    } else {
        $pesan = $e->getMessage();
    }
    set_flash('error', $pesan);
    redirect($balik);
}
