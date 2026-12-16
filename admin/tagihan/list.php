<?php
require_once __DIR__ . '/../../includes/koneksi.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/admin_ui.php';
wajib_role('pengelola');
$judul_halaman = "Tagihan & Riwayat";

// Mengikuti cabang yang dipilih di Dashboard (tanpa dropdown cabang di halaman ini)
$cabangAktif = a_cabang_aktif();

// Revisi: hapus filter Ditolak dan Terverifikasi
$status = input_str($_GET, 'status', 20);
$allowed = ['', 'belum_lunas', 'menunggu'];
if (!in_array($status, $allowed, true)) {
    $status = '';
}
// Revisi: filter pencarian cukup berdasarkan nama saja
$kw = input_str($_GET, 'q', 60);

// 1) Tagihan pemesanan yang masih memiliki sisa tagihan -> dapat dikirimi pengingat "Tagih" (maks 1x/hari).
$sqlTagihan = "SELECT p.id_pemesanan, p.tgl_pemesanan, p.tgl_mulai, p.durasi_bulan, p.total_tagihan, p.status_pesanan,
                      g.nama_lengkap, k.nomor_kamar, k.kelas_kamar,
                      COALESCE(SUM(b.jml_bayar) FILTER (WHERE b.status_bayar = 'diterima'), 0) AS terbayar,
                      COUNT(b.id_pembayaran) FILTER (WHERE b.status_bayar = 'menunggu') AS jml_menunggu
                 FROM pemesanan p
                 JOIN penghuni g ON g.id_penghuni = p.id_penghuni
                 JOIN kamar k ON k.id_kamar = p.id_kamar
                 LEFT JOIN pembayaran b ON b.id_pemesanan = p.id_pemesanan
                WHERE p.status_pesanan IN ('diterima', 'menunggu_verifikasi')
                GROUP BY p.id_pemesanan, g.nama_lengkap, k.nomor_kamar, k.kelas_kamar
               HAVING COALESCE(SUM(b.jml_bayar) FILTER (WHERE b.status_bayar = 'diterima'), 0) < p.total_tagihan
                ORDER BY p.id_pemesanan DESC";
$tagihanBelumLunas = [];
foreach ($pdo->query($sqlTagihan)->fetchAll() as $t) {
    $kdCab = a_cabang_kamar($t['nomor_kamar'], $t['id_cabang'] ?? null);
    if (!a_cocok_cabang($kdCab, $cabangAktif)) {
        continue;
    }
    if ($kw !== '' && mb_strpos(mb_strtolower($t['nama_lengkap']), mb_strtolower($kw)) === false) {
        continue;
    }
    $t['_cabang'] = $kdCab;
    $t['_no_kamar'] = a_nomor_kamar_tampil($t['nomor_kamar'], $t['id_cabang'] ?? null);
    $t['_kode'] = a_kode_booking((int) $t['id_pemesanan'], $t['kode_booking'] ?? null);
    $t['_sisa'] = max((float) $t['total_tagihan'] - (float) $t['terbayar'], 0);
    $tagihanBelumLunas[] = $t;
}

// 2) Riwayat transaksi pembayaran
$sqlRiwayat = "SELECT b.*, p.id_pemesanan, p.total_tagihan, g.nama_lengkap, k.nomor_kamar, k.kelas_kamar,
                      (SELECT COALESCE(SUM(b2.jml_bayar), 0) FROM pembayaran b2 WHERE b2.id_pemesanan = p.id_pemesanan AND b2.status_bayar = 'diterima') AS total_terbayar
                 FROM pembayaran b
                 JOIN pemesanan p ON p.id_pemesanan = b.id_pemesanan
                 JOIN penghuni g ON g.id_penghuni = p.id_penghuni
                 JOIN kamar k ON k.id_kamar = p.id_kamar
                ORDER BY b.id_pembayaran DESC";
$riwayat = [];
$jmlMenunggu = 0;
$jmlSemuaRiwayat = 0;
foreach ($pdo->query($sqlRiwayat)->fetchAll() as $b) {
    $kdCab = a_cabang_kamar($b['nomor_kamar'], $b['id_cabang'] ?? null);
    if (!a_cocok_cabang($kdCab, $cabangAktif)) {
        continue;
    }
    if ($kw !== '' && mb_strpos(mb_strtolower($b['nama_lengkap']), mb_strtolower($kw)) === false) {
        continue;
    }
    $jmlSemuaRiwayat++;
    if ($b['status_bayar'] === 'menunggu') {
        $jmlMenunggu++;
    }
    if ($status === 'menunggu' && $b['status_bayar'] !== 'menunggu') {
        continue;
    }
    $b['_cabang'] = $kdCab;
    $b['_no_kamar'] = a_nomor_kamar_tampil($b['nomor_kamar'], $b['id_cabang'] ?? null);
    $b['_kode'] = a_kode_booking((int) $b['id_pemesanan'], $b['kode_booking'] ?? null);
    $b['_sisa'] = max((float) $b['total_tagihan'] - (float) $b['total_terbayar'], 0);
    $riwayat[] = $b;
}

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1 class="page-title">Tagihan &amp; Riwayat</h1>
        <p class="page-subtitle">Pantau sisa tagihan sewa/DP, kirim pengingat tagih (maks. 1x sehari), dan cek riwayat pembayaran<?= $cabangAktif !== '' ? ' · ' . e(a_nama_cabang($cabangAktif)) : '' ?></p>
    </div>
</div>

<div class="toolbar">
    <?= a_chips([
        ''            => 'Semua (' . (count($tagihanBelumLunas) + $jmlSemuaRiwayat) . ')',
        'belum_lunas' => 'Perlu Ditagih (' . count($tagihanBelumLunas) . ')',
        'menunggu'    => 'Menunggu Verifikasi (' . $jmlMenunggu . ')',
    ], $status) ?>

    <form method="get" action="list.php" class="toolbar-right">
        <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
        <label class="search"><?= a_ikon('search') ?><span class="sr-only">Cari nama</span><input type="search" name="q" value="<?= e($kw) ?>" placeholder="Cari nama..." autocomplete="off"></label>
        <button type="submit" class="btn btn-primary btn-md">Cari</button>
    </form>
</div>

<?php if ($status === '' || $status === 'belum_lunas'): ?>
<div class="card" style="margin-top:16px">
    <div class="card-head card-head-bar">
        <h2 class="card-title">Tagihan Aktif / Belum Lunas</h2>
        <span class="table-note">Tombol <strong>Tagih</strong> dibatasi 1 kali klik per hari untuk mencegah spam notifikasi</span>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Mulai Sewa &amp; Kode</th>
                    <th>Penghuni &amp; Kamar</th>
                    <th>Sisa Tagihan</th>
                    <th>Status</th>
                    <th class="ta-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($tagihanBelumLunas)): ?>
                <tr class="table-empty"><td colspan="5"><?= a_ikon('circle-check') ?>Tidak ada tagihan tertunggak atau sisa pelunasan DP saat ini.</td></tr>
            <?php else: foreach ($tagihanBelumLunas as $t):
                $sudahDitagihServer = (!empty($t['tgl_tagih_terakhir']) && substr((string) $t['tgl_tagih_terakhir'], 0, 10) === date('Y-m-d')) ? '1' : '0';
            ?>
                <tr>
                    <td class="nowrap">
                        <div><?= tgl_indo($t['tgl_mulai']) ?></div>
                        <span class="booking-code-inline"><?= e($t['_kode']) ?></span>
                    </td>
                    <td class="cell-wrap">
                        <?= a_orang($t['nama_lengkap'], 'Kamar ' . $t['_no_kamar'] . ' · ' . a_nama_cabang($t['_cabang'])) ?>
                    </td>
                    <td class="cell-wrap">
                        <span class="fw-600"><?= rupiah($t['_sisa']) ?></span>
                        <span class="col-sub">Dari total <?= rupiah($t['total_tagihan']) ?></span>
                    </td>
                    <td>
                        <?= (int) $t['jml_menunggu'] > 0 ? a_badge('siap_verifikasi') : a_badge('belum_lunas') ?>
                    </td>
                    <td>
                        <div class="row-actions">
                            <?php if ((int) $t['jml_menunggu'] === 0): ?>
                            <button type="button"
                                    class="btn btn-primary btn-sm btn-tagih"
                                    data-tagih-btn
                                    data-tagih-id="pemesanan-<?= (int) $t['id_pemesanan'] ?>"
                                    data-tagih-nama="<?= e($t['nama_lengkap']) ?>"
                                    data-tagih-nominal="<?= e(rupiah($t['_sisa'])) ?>"
                                    data-sudah-ditagih="<?= $sudahDitagihServer ?>">
                                Tagih
                            </button>
                            <?php endif; ?>
                            <a class="btn btn-secondary btn-sm" href="../pemesanan/detail.php?id=<?= (int) $t['id_pemesanan'] ?>">Detail</a>
                        </div>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php if ($status !== 'belum_lunas'): ?>
<div class="card" style="margin-top:16px">
    <div class="card-head card-head-bar">
        <h2 class="card-title">Riwayat Pembayaran Masuk</h2>
    </div>
    <div class="table-wrap">
        <table class="table table-verifikasi">
            <thead>
                <tr>
                    <th>Tanggal Kirim</th>
                    <th>Penghuni &amp; Kamar</th>
                    <th>Jenis &amp; Nominal</th>
                    <th>Status</th>
                    <th class="ta-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($riwayat)): ?>
                <tr class="table-empty"><td colspan="5"><?= a_ikon('search') ?>Tidak ada riwayat pembayaran pada filter ini.</td></tr>
            <?php else: foreach ($riwayat as $b): ?>
                <tr>
                    <td class="nowrap">
                        <div><?= tgl_indo($b['tgl_bayar']) ?></div>
                        <span class="booking-code-inline"><?= e($b['_kode']) ?></span>
                    </td>
                    <td class="cell-wrap">
                        <?= a_orang($b['nama_lengkap'], 'Kamar ' . $b['_no_kamar'] . ' · ' . a_nama_cabang($b['_cabang'])) ?>
                    </td>
                    <td class="cell-wrap">
                        <span class="fw-600"><?= rupiah($b['jml_bayar']) ?></span>
                        <span class="col-sub"><?= e(JENIS_BAYAR[$b['jenis_bayar']] ?? $b['jenis_bayar']) ?> &middot; <?= $b['metode_bayar'] === 'tunai' ? 'Tunai' : 'Transfer' ?></span>
                    </td>
                    <td><?= a_badge($b['status_bayar'], $b['status_bayar'] === 'diterima' ? 'Terverifikasi' : null) ?></td>
                    <td>
                        <div class="row-actions">
                            <?php if ($b['_sisa'] > 0 && $b['status_bayar'] !== 'menunggu'): ?>
                            <button type="button"
                                    class="btn btn-secondary btn-sm btn-tagih"
                                    data-tagih-btn
                                    data-tagih-id="pemesanan-<?= (int) $b['id_pemesanan'] ?>"
                                    data-tagih-nama="<?= e($b['nama_lengkap']) ?>"
                                    data-tagih-nominal="<?= e(rupiah($b['_sisa'])) ?>">
                                Tagih Sisa
                            </button>
                            <?php endif; ?>
                            <a class="btn <?= $b['status_bayar'] === 'menunggu' ? 'btn-primary' : 'btn-secondary' ?> btn-sm" href="../pemesanan/detail.php?id=<?= (int) $b['id_pemesanan'] ?>">
                                <?= $b['status_bayar'] === 'menunggu' ? 'Verifikasi' : 'Detail' ?>
                            </a>
                        </div>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
