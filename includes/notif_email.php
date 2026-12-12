<?php
// Notifikasi lewat EMAIL. Dipanggil SETELAH proses utama sukses (transaksi sudah commit). Semua fungsi di sini
// aman dipanggil: kegagalan email hanya dicatat di email_log dan tidak mengganggu alur (tidak melempar).
require_once __DIR__ . '/email.php';

/** Susun isi email: [teks, html]. $paragraf = teks polos (di-escape otomatis untuk HTML). */
function email_susun(string $judul, array $paragraf, ?string $url = null, ?string $label = null): array
{
    $teks = $judul . "\n\n" . implode("\n\n", $paragraf);
    $html = '<div style="font-family:Arial,Helvetica,sans-serif;max-width:560px;margin:0 auto;color:#1f2937;line-height:1.6">'
        . '<div style="background:#2563eb;color:#fff;padding:16px 20px;border-radius:10px 10px 0 0;font-weight:700">SIPENKOS · Kos Bu Nining</div>'
        . '<div style="border:1px solid #e5e7eb;border-top:0;padding:20px;border-radius:0 0 10px 10px">'
        . '<h2 style="margin:0 0 12px;font-size:18px">' . e($judul) . '</h2>';
    foreach ($paragraf as $p) {
        $html .= '<p style="margin:0 0 12px">' . nl2br(e($p)) . '</p>';
    }
    if ($url) {
        $teks .= "\n\n" . ($label ?: 'Buka') . ': ' . $url;
        $html .= '<p style="margin:18px 0"><a href="' . e($url) . '" style="background:#2563eb;color:#fff;text-decoration:none;padding:10px 18px;border-radius:8px;display:inline-block;font-weight:600">' . e($label ?: 'Buka') . '</a></p>';
    }
    $teks .= "\n\n--\nEmail otomatis dari SIPENKOS. Mohon tidak membalas email ini.";
    $html .= '<p style="margin:18px 0 0;font-size:12px;color:#6b7280">Email otomatis dari SIPENKOS. Mohon tidak membalas email ini.</p></div></div>';
    return [$teks, $html];
}

function _notif_ke(PDO $pdo, ?string $email, string $subjek, string $judul, array $paragraf, ?string $path, ?string $label): void
{
    if (!email_bisa_dikirim($email)) {      // tanpa email / alamat contoh (.local dst.): lewati
        return;
    }
    [$teks, $html] = email_susun($judul, $paragraf, $path ? email_url_dasar() . '/' . ltrim($path, '/') : null, $label);
    email_kirim($pdo, (string) $email, $subjek, $teks, $html);
}

/** Email ke satu penghuni. */
function notif_penghuni(PDO $pdo, int $idPenghuni, string $subjek, string $judul, array $paragraf, ?string $path = null, ?string $label = null): void
{
    try {
        $s = $pdo->prepare('SELECT email, nama_lengkap FROM penghuni WHERE id_penghuni = :id');
        $s->execute(['id' => $idPenghuni]);
        if ($g = $s->fetch()) {
            _notif_ke($pdo, $g['email'], $subjek, $judul, array_merge(['Halo ' . $g['nama_lengkap'] . ','], $paragraf), $path, $label);
        }
    } catch (Throwable $e) {
        error_log('SIPENKOS notif_penghuni: ' . $e->getMessage());
    }
}

/** Email ke semua pengelola yang punya email nyata. */
function notif_pengelola(PDO $pdo, string $subjek, string $judul, array $paragraf, ?string $path = null, ?string $label = null): void
{
    try {
        foreach ($pdo->query('SELECT email FROM pengelola WHERE email IS NOT NULL')->fetchAll(PDO::FETCH_COLUMN) as $email) {
            _notif_ke($pdo, $email, $subjek, $judul, array_merge(['Halo Pengelola,'], $paragraf), $path, $label);
        }
    } catch (Throwable $e) {
        error_log('SIPENKOS notif_pengelola: ' . $e->getMessage());
    }
}

/** Data ringkas satu pemesanan untuk isi email. */
function _notif_pesanan(PDO $pdo, int $id): ?array
{
    $s = $pdo->prepare(
        "SELECT p.id_pemesanan, p.id_penghuni, p.kode_booking, p.tgl_mulai, p.total_tagihan, g.nama_lengkap, k.nomor_kamar, c.nama_cabang,
                COALESCE((SELECT SUM(b.jml_bayar) FROM pembayaran b WHERE b.id_pemesanan = p.id_pemesanan AND b.status_bayar = 'diterima'), 0) AS terbayar
           FROM pemesanan p JOIN penghuni g ON g.id_penghuni = p.id_penghuni JOIN kamar k ON k.id_kamar = p.id_kamar JOIN cabang c ON c.id_cabang = k.id_cabang
          WHERE p.id_pemesanan = :id"
    );
    $s->execute(['id' => $id]);
    return $s->fetch() ?: null;
}

function _notif_pesanan_dari_bayar(PDO $pdo, int $idPembayaran): ?array
{
    $s = $pdo->prepare('SELECT id_pemesanan FROM pembayaran WHERE id_pembayaran = :id');
    $s->execute(['id' => $idPembayaran]);
    $id = $s->fetchColumn();
    return $id ? _notif_pesanan($pdo, (int) $id) : null;
}

function _notif_lokasi(array $p): string
{
    return 'Kos Bu Nining · ' . $p['nama_cabang'] . ', Kamar ' . $p['nomor_kamar'];
}

// ------------------------------- ke PENGHUNI -------------------------------

function notif_pemesanan_diterima(PDO $pdo, int $idPemesanan): void
{
    if (!($p = _notif_pesanan($pdo, $idPemesanan))) { return; }
    notif_penghuni($pdo, (int) $p['id_penghuni'], 'Pembayaran diterima, bukti booking ' . $p['kode_booking'], 'Pembayaran kamu sudah diverifikasi',
        ['Pemesanan ' . _notif_lokasi($p) . ' sudah diterima. Mulai masuk: ' . tgl_indo($p['tgl_mulai']) . '.',
         'Kode booking: ' . $p['kode_booking'] . '. Tunjukkan kode ini dan KTP asli kepada pemilik saat serah terima kunci.'],
        'calon-penghuni/bukti-booking.php?id=' . $idPemesanan, 'Lihat Bukti Booking');
}

function notif_pelunasan_diterima(PDO $pdo, int $idPembayaran): void
{
    if (!($p = _notif_pesanan_dari_bayar($pdo, $idPembayaran))) { return; }
    notif_penghuni($pdo, (int) $p['id_penghuni'], 'Pelunasan diterima (' . $p['kode_booking'] . ')', 'Pembayaran susulan kamu diterima',
        ['Pembayaran untuk ' . _notif_lokasi($p) . ' sudah diverifikasi. Sisa tagihan: ' . rupiah(max($p['total_tagihan'] - $p['terbayar'], 0)) . '.'],
        'calon-penghuni/bukti-booking.php?id=' . $p['id_pemesanan'], 'Lihat Bukti Booking');
}

function notif_bukti_ditolak(PDO $pdo, int $idPembayaran, string $alasan): void
{
    if (!($p = _notif_pesanan_dari_bayar($pdo, $idPembayaran))) { return; }
    notif_penghuni($pdo, (int) $p['id_penghuni'], 'Bukti pembayaran ditolak (' . $p['kode_booking'] . ')', 'Bukti pembayaran kamu ditolak',
        ['Alasan: ' . $alasan, 'Silakan unggah ulang bukti pembayaran yang benar untuk ' . _notif_lokasi($p) . '. Kamar masih kamu tahan untuk sementara waktu.'],
        'calon-penghuni/pembayaran.php?id=' . $p['id_pemesanan'], 'Unggah Ulang Bukti');
}

function notif_pemesanan_dibatalkan(PDO $pdo, int $idPemesanan, string $alasan): void
{
    if (!($p = _notif_pesanan($pdo, $idPemesanan))) { return; }
    notif_penghuni($pdo, (int) $p['id_penghuni'], 'Pemesanan dibatalkan (' . $p['kode_booking'] . ')', 'Pemesanan kamu dibatalkan pengelola',
        [$alasan !== '' ? 'Alasan: ' . $alasan : 'Pengelola membatalkan pemesanan ini.', 'Kamar ' . _notif_lokasi($p) . ' dilepas kembali. Kamu bisa memesan kamar lain kapan saja.'],
        'calon-penghuni/daftar-kamar.php', 'Lihat Kamar');
}

function notif_ktp(PDO $pdo, int $idPenghuni, bool $diterima, string $alasan = ''): void
{
    if ($diterima) {
        notif_penghuni($pdo, $idPenghuni, 'Data diri terverifikasi', 'Data diri kamu sudah diverifikasi', ['NIK dan foto KTP kamu sudah diperiksa pengelola. Tidak ada tindakan lagi yang diperlukan.'], 'penghuni/data-diri.php', 'Lihat Data Diri');
        return;
    }
    notif_penghuni($pdo, $idPenghuni, 'Data diri / KTP ditolak, mohon diperbaiki', 'Data diri kamu perlu diperbaiki',
        ['Alasan: ' . $alasan, 'Kamar kamu tetap aman dan kamu tetap bisa menempatinya. Mohon unggah ulang foto KTP yang jelas agar bisa didaftarkan ke pengurus RT/RW.'],
        'calon-penghuni/data-diri.php', 'Perbaiki Data Diri');
}

function notif_tagihan(PDO $pdo, int $idPemesanan): void
{
    if (!($p = _notif_pesanan($pdo, $idPemesanan))) { return; }
    notif_penghuni($pdo, (int) $p['id_penghuni'], 'Pengingat tagihan (' . $p['kode_booking'] . ')', 'Pengingat tagihan dari pengelola',
        ['Sisa tagihan untuk ' . _notif_lokasi($p) . ': ' . rupiah(max($p['total_tagihan'] - $p['terbayar'], 0)) . '. Mohon segera dilunasi.', 'Abaikan email ini bila kamu sudah membayar dan bukti sedang diverifikasi.'],
        'calon-penghuni/pembayaran.php?id=' . $idPemesanan, 'Bayar Sekarang');
}

function notif_kunci_diserahkan(PDO $pdo, int $idPemesanan): void
{
    if (!($p = _notif_pesanan($pdo, $idPemesanan))) { return; }
    notif_penghuni($pdo, (int) $p['id_penghuni'], 'Serah terima kunci tercatat (' . $p['kode_booking'] . ')', 'Kunci kamar sudah diserahkan',
        ['Pemilik mencatat bahwa kunci ' . _notif_lokasi($p) . ' sudah diserahkan kepada kamu. Selamat menempati kamar!']);
}

function notif_selamat_datang(PDO $pdo, string $email, string $nama): void
{
    try {
        _notif_ke($pdo, $email, 'Selamat datang di SIPENKOS', 'Akun kamu sudah dibuat',
            ['Halo ' . $nama . ',', 'Akun SIPENKOS kamu berhasil dibuat. Mulai dengan memilih lokasi kos dan tipe kamar yang kamu suka.'], 'calon-penghuni/beranda.php', 'Lihat Kamar');
    } catch (Throwable $e) {
        error_log('SIPENKOS notif_selamat_datang: ' . $e->getMessage());
    }
}

// ------------------------------- ke PENGELOLA -------------------------------

function notif_admin_bukti_baru(PDO $pdo, int $idPemesanan, string $jenis, float $jumlah): void
{
    if (!($p = _notif_pesanan($pdo, $idPemesanan))) { return; }
    notif_pengelola($pdo, 'Bukti pembayaran baru: ' . $p['nama_lengkap'] . ' (' . $p['kode_booking'] . ')', 'Ada bukti pembayaran yang perlu diverifikasi',
        [$p['nama_lengkap'] . ' mengirim ' . (JENIS_BAYAR[$jenis] ?? $jenis) . ' sebesar ' . rupiah($jumlah) . ' untuk ' . _notif_lokasi($p) . '.'],
        'admin/pemesanan/detail.php?id=' . $idPemesanan, 'Tinjau & Verifikasi');
}

function notif_admin_ktp_dikirim(PDO $pdo, int $idPenghuni): void
{
    try {
        $s = $pdo->prepare('SELECT MAX(id_pemesanan) AS id, MAX(g.nama_lengkap) AS nama FROM pemesanan p JOIN penghuni g ON g.id_penghuni = p.id_penghuni WHERE p.id_penghuni = :id');
        $s->execute(['id' => $idPenghuni]);
        $r = $s->fetch();
        notif_pengelola($pdo, 'Data diri menunggu verifikasi: ' . ($r['nama'] ?? ''), 'Data diri / KTP menunggu verifikasi',
            [($r['nama'] ?? 'Penghuni') . ' mengirim data diri / KTP baru untuk diperiksa.'], $r['id'] ? 'admin/pemesanan/detail.php?id=' . $r['id'] : 'admin/pemesanan/list.php?f=tindakan', 'Periksa Data Diri');
    } catch (Throwable $e) {
        error_log('SIPENKOS notif_admin_ktp: ' . $e->getMessage());
    }
}

function notif_admin_laporan_baru(PDO $pdo, int $idPenghuni, string $deskripsi): void
{
    try {
        $s = $pdo->prepare('SELECT nama_lengkap FROM penghuni WHERE id_penghuni = :id');
        $s->execute(['id' => $idPenghuni]);
        $nama = (string) $s->fetchColumn();
        notif_pengelola($pdo, 'Laporan kerusakan baru dari ' . $nama, 'Ada laporan kerusakan baru', [$nama . ' melaporkan: ' . mb_substr($deskripsi, 0, 200)], 'admin/laporan/list.php', 'Lihat Laporan');
    } catch (Throwable $e) {
        error_log('SIPENKOS notif_admin_laporan: ' . $e->getMessage());
    }
}
