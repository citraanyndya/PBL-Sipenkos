<?php
// Logika keputusan pemilik atas pemesanan/pembayaran. Setiap fungsi berjalan dalam
// satu transaksi (FOR UPDATE) dan melempar Exception bila aturan tidak terpenuhi.
require_once __DIR__ . '/helpers.php';

function _transaksi(PDO $pdo, callable $fn)
{
    $pdo->beginTransaction();
    try {
        $fn();
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function _kunci_pemesanan(PDO $pdo, $id)
{
    $stmt = $pdo->prepare("SELECT * FROM pemesanan WHERE id_pemesanan = :id FOR UPDATE");
    $stmt->execute(['id' => $id]);
    $p = $stmt->fetch();
    if (!$p) {
        throw new Exception('Pemesanan tidak ditemukan.');
    }
    if ($p['status_pesanan'] !== 'menunggu_verifikasi') {
        throw new Exception('Pemesanan sudah berstatus "' . $p['status_pesanan'] . '".');
    }
    return $p;
}

// Pemilik menerima: bukti terbaru diterima, pemesanan diterima, kamar menjadi terisi.
function pemesanan_terima(PDO $pdo, $idPemesanan, $idPengelola)
{
    _transaksi($pdo, function () use ($pdo, $idPemesanan, $idPengelola) {
        $p = _kunci_pemesanan($pdo, $idPemesanan);

        $pg = $pdo->prepare("SELECT nik, foto_ktp FROM penghuni WHERE id_penghuni = :id");
        $pg->execute(['id' => $p['id_penghuni']]);
        $dataPg = $pg->fetch();
        if (!$dataPg || !$dataPg['nik'] || !$dataPg['foto_ktp']) {
            throw new Exception('Data NIK/foto KTP penghuni belum lengkap, pemesanan tidak dapat diterima.');
        }

        $cari = $pdo->prepare(
            "SELECT id_pembayaran FROM pembayaran
              WHERE id_pemesanan = :id AND status_bayar = 'menunggu' ORDER BY id_pembayaran DESC LIMIT 1"
        );
        $cari->execute(['id' => $idPemesanan]);
        $idPembayaran = $cari->fetchColumn();
        if (!$idPembayaran) {
            throw new Exception('Belum ada bukti pembayaran yang menunggu verifikasi.');
        }

        $pdo->prepare("UPDATE pembayaran SET tgl_verifikasi = NOW(), status_bayar = 'diterima', id_pengelola_verifikator = :adm WHERE id_pembayaran = :id")
            ->execute(['adm' => $idPengelola, 'id' => $idPembayaran]);
        $pdo->prepare("UPDATE pemesanan SET status_pesanan = 'diterima', id_pengelola_verifikator = :adm WHERE id_pemesanan = :id")
            ->execute(['adm' => $idPengelola, 'id' => $idPemesanan]);
        $pdo->prepare("UPDATE kamar SET status_kamar = 'terisi' WHERE id_kamar = :k")
            ->execute(['k' => $p['id_kamar']]);
    });
}

// Pemilik menolak seluruh pemesanan: kamar dilepas kembali jika sedang ditahan.
function pemesanan_tolak(PDO $pdo, $idPemesanan, $idPengelola, $alasan)
{
    _transaksi($pdo, function () use ($pdo, $idPemesanan, $idPengelola, $alasan) {
        $p = _kunci_pemesanan($pdo, $idPemesanan);
        $pdo->prepare(
            "UPDATE pembayaran SET tgl_verifikasi = NOW(), status_bayar = 'ditolak', alasan_penolakan = :alasan, id_pengelola_verifikator = :adm
              WHERE id_pemesanan = :id AND status_bayar = 'menunggu'"
        )->execute(['alasan' => $alasan !== '' ? $alasan : 'Pemesanan ditolak pemilik.', 'adm' => $idPengelola, 'id' => $idPemesanan]);
        $pdo->prepare("UPDATE pemesanan SET status_pesanan = 'ditolak', id_pengelola_verifikator = :adm WHERE id_pemesanan = :id")
            ->execute(['adm' => $idPengelola, 'id' => $idPemesanan]);
        $pdo->prepare("UPDATE kamar SET status_kamar = 'tersedia' WHERE id_kamar = :k AND status_kamar = 'ditahan'")
            ->execute(['k' => $p['id_kamar']]);
    });
}

// Pemilik menolak satu bukti transfer. Pemesanan tetap hidup: penghuni mengunggah ulang
// sebagai BARIS pembayaran baru pada pemesanan yang sama, dan hold diperpanjang.
function pembayaran_tolak(PDO $pdo, $idPembayaran, $idPengelola, $alasan, $holdJam)
{
    _transaksi($pdo, function () use ($pdo, $idPembayaran, $idPengelola, $alasan, $holdJam) {
        $stmt = $pdo->prepare("SELECT * FROM pembayaran WHERE id_pembayaran = :id FOR UPDATE");
        $stmt->execute(['id' => $idPembayaran]);
        $pb = $stmt->fetch();
        if (!$pb) {
            throw new Exception('Pembayaran tidak ditemukan.');
        }
        if ($pb['status_bayar'] !== 'menunggu') {
            throw new Exception('Pembayaran sudah berstatus "' . $pb['status_bayar'] . '".');
        }
        $st = $pdo->prepare("SELECT status_pesanan FROM pemesanan WHERE id_pemesanan = :id");
        $st->execute(['id' => $pb['id_pemesanan']]);
        if ($st->fetchColumn() === 'diterima') {   // bukti pelunasan: cukup tandai ditolak
            $pdo->prepare("UPDATE pembayaran SET tgl_verifikasi = NOW(), status_bayar = 'ditolak', alasan_penolakan = :alasan, id_pengelola_verifikator = :adm WHERE id_pembayaran = :id")
                ->execute(['alasan' => $alasan, 'adm' => $idPengelola, 'id' => $idPembayaran]);
            return;
        }
        $p = _kunci_pemesanan($pdo, $pb['id_pemesanan']);

        $pdo->prepare(
            "UPDATE pembayaran SET tgl_verifikasi = NOW(), status_bayar = 'ditolak', alasan_penolakan = :alasan, id_pengelola_verifikator = :adm
              WHERE id_pembayaran = :id"
        )->execute(['alasan' => $alasan, 'adm' => $idPengelola, 'id' => $idPembayaran]);

        if ($p['batas_hold'] !== null) {
            $pdo->prepare("UPDATE pemesanan SET batas_hold = NOW() + (:jam * INTERVAL '1 hour') WHERE id_pemesanan = :id")
                ->execute(['jam' => (int) $holdJam, 'id' => $p['id_pemesanan']]);
        }
    });
}

// ---------------------------------------------------------------------------------------------
// DP / PELUNASAN / TUNAI
// ---------------------------------------------------------------------------------------------

/** Jumlah yang SUDAH diverifikasi pemilik pada satu pemesanan. */
function total_terbayar(PDO $pdo, $idPemesanan): float
{
    $s = $pdo->prepare("SELECT COALESCE(SUM(jml_bayar), 0) FROM pembayaran WHERE id_pemesanan = :id AND status_bayar = 'diterima'");
    $s->execute(['id' => $idPemesanan]);
    return (float) $s->fetchColumn();
}

/**
 * Nominal yang HARUS dibayar untuk jenis tertentu (dihitung server; angka dari browser tidak dipercaya).
 *  - penuh     : seluruh tagihan (hanya bila belum ada pembayaran diterima)
 *  - dp        : PERSEN_DP % dari total (hanya sebagai pembayaran pertama)
 *  - pelunasan : sisa tagihan setelah pembayaran diterima
 * @throws Exception bila jenis tidak boleh dipilih pada keadaan pemesanan ini.
 */
function hitung_nominal_bayar(array $pemesanan, float $terbayar, string $jenis): float
{
    $total = (float) $pemesanan['total_tagihan'];
    $sisa = max($total - $terbayar, 0);
    if ($sisa <= 0) {
        throw new Exception('Tagihan ini sudah lunas.');
    }
    if ($jenis === 'pelunasan') {
        if ($terbayar <= 0) {
            throw new Exception('Pelunasan hanya untuk tagihan yang sudah dibayar sebagian (DP).');
        }
        return $sisa;
    }
    if ($terbayar > 0) {
        throw new Exception('Sudah ada pembayaran terverifikasi. Gunakan pilihan Pelunasan untuk membayar sisa.');
    }
    if ($jenis === 'penuh') {
        return $total;
    }
    if ($jenis === 'dp') {
        return round($total * PERSEN_DP / 100);
    }
    throw new Exception('Jenis pembayaran tidak valid.');
}

// Pemilik menerima pembayaran SUSULAN (pelunasan) pada pemesanan yang sudah diterima.
function pembayaran_terima_susulan(PDO $pdo, $idPembayaran, $idPengelola)
{
    _transaksi($pdo, function () use ($pdo, $idPembayaran, $idPengelola) {
        $s = $pdo->prepare("SELECT b.*, p.status_pesanan FROM pembayaran b JOIN pemesanan p ON p.id_pemesanan = b.id_pemesanan WHERE b.id_pembayaran = :id FOR UPDATE OF b");
        $s->execute(['id' => $idPembayaran]);
        $b = $s->fetch();
        if (!$b) {
            throw new Exception('Pembayaran tidak ditemukan.');
        }
        if ($b['status_bayar'] !== 'menunggu') {
            throw new Exception('Pembayaran sudah berstatus "' . $b['status_bayar'] . '".');
        }
        if ($b['status_pesanan'] !== 'diterima') {
            throw new Exception('Gunakan "Terima Pemesanan" untuk pembayaran pertama.');
        }
        $pdo->prepare("UPDATE pembayaran SET tgl_verifikasi = NOW(), status_bayar = 'diterima', id_pengelola_verifikator = :adm WHERE id_pembayaran = :id")
            ->execute(['adm' => $idPengelola, 'id' => $idPembayaran]);
    });
}

/** Tolak bukti susulan (pemesanan sudah diterima): hanya menandai baris pembayaran. */
function pembayaran_tolak_susulan(PDO $pdo, $idPembayaran, $idPengelola, $alasan)
{
    _transaksi($pdo, function () use ($pdo, $idPembayaran, $idPengelola, $alasan) {
        $s = $pdo->prepare("SELECT status_bayar FROM pembayaran WHERE id_pembayaran = :id FOR UPDATE");
        $s->execute(['id' => $idPembayaran]);
        $st = $s->fetchColumn();
        if ($st !== 'menunggu') {
            throw new Exception('Pembayaran sudah berstatus "' . ($st ?: 'tidak ada') . '".');
        }
        $pdo->prepare("UPDATE pembayaran SET tgl_verifikasi = NOW(), status_bayar = 'ditolak', alasan_penolakan = :a, id_pengelola_verifikator = :adm WHERE id_pembayaran = :id")
            ->execute(['a' => $alasan, 'adm' => $idPengelola, 'id' => $idPembayaran]);
    });
}
