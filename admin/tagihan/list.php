<?php
require_once __DIR__ . '/../../includes/koneksi.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/admin_ui.php';
wajib_role('pengelola');
$judul_halaman = "Tagihan";

$cabangAktif = a_cabang_aktif();
$status = input_str($_GET, 'status', 20);
$allowed = ['', 'belum_lunas', 'menunggu'];
if (!in_array($status, $allowed, true)) {
    $status = '';
}
$kw = input_str($_GET, 'q', 60);

// Daftar tagihan pemesanan yang masih memiliki sisa tagihan (tabel Riwayat Pembayaran Masuk dihapus sesuai revisi).
$sqlTagihan = "SELECT p.id_pemesanan, p.kode_booking, p.tgl_pemesanan, p.tgl_mulai, p.durasi_bulan, p.total_tagihan, p.status_pesanan,
                      g.nama_lengkap, k.id_cabang, k.nomor_kamar, k.kelas_kamar,
                      COALESCE(SUM(b.jml_bayar) FILTER (WHERE b.status_bayar = 'diterima'), 0) AS terbayar,
                      COUNT(b.id_pembayaran) FILTER (WHERE b.status_bayar = 'menunggu') AS jml_menunggu,
                      (SELECT MAX(t.tgl_tagih) FROM penagihan t WHERE t.id_pemesanan = p.id_pemesanan) AS tgl_tagih_terakhir
                 FROM pemesanan p
                 JOIN penghuni g ON g.id_penghuni = p.id_penghuni
                 JOIN kamar k ON k.id_kamar = p.id_kamar
                 LEFT JOIN pembayaran b ON b.id_pemesanan = p.id_pemesanan
                WHERE p.status_pesanan IN ('diterima', 'menunggu_verifikasi')
                GROUP BY p.id_pemesanan, p.kode_booking, g.nama_lengkap, k.id_cabang, k.nomor_kamar, k.kelas_kamar
               HAVING COALESCE(SUM(b.jml_bayar) FILTER (WHERE b.status_bayar = 'diterima'), 0) < p.total_tagihan
                ORDER BY p.id_pemesanan DESC";

$semuaTagihan = [];
$jmlPerluDitagih = 0;
$jmlMenunggu = 0;
foreach ($pdo->query($sqlTagihan)->fetchAll() as $t) {
    $kdCab = a_cabang_kamar($t['nomor_kamar'], $t['id_cabang'] ?? null);
    if (!a_cocok_cabang($kdCab, $cabangAktif)) {
        continue;
    }
    if ($kw !== '' && mb_strpos(mb_strtolower($t['nama_lengkap']), mb_strtolower($kw)) === false) {
        continue;
    }
    $adaMenunggu = (int) $t['jml_menunggu'] > 0;
    if ($adaMenunggu) {
        $jmlMenunggu++;
    } else {
        $jmlPerluDitagih++;
    }
    if ($status === 'belum_lunas' && $adaMenunggu) {
        continue;
    }
    if ($status === 'menunggu' && !$adaMenunggu) {
        continue;
    }
    $t['_cabang'] = $kdCab;
    $t['_no_kamar'] = a_nomor_kamar_tampil($t['nomor_kamar'], $t['id_cabang'] ?? null);
    $t['_kode'] = a_kode_booking((int) $t['id_pemesanan'], $t['kode_booking'] ?? null);
    $t['_sisa'] = max((float) $t['total_tagihan'] - (float) $t['terbayar'], 0);
    $semuaTagihan[] = $t;
}

// Ambil bukti bayar terbaru per id_pemesanan untuk ditampilkan pada pop-up Bukti Bayar
$buktiPerPesanan = [];
if (!empty($semuaTagihan)) {
    $ids = array_map(fn($x) => (int) $x['id_pemesanan'], $semuaTagihan);
    $inClause = implode(',', $ids);
    foreach ($pdo->query("SELECT * FROM pembayaran WHERE id_pemesanan IN ($inClause) ORDER BY id_pembayaran DESC") as $b) {
        $idp = (int) $b['id_pemesanan'];
        $buktiPerPesanan[$idp][] = $b;
    }
}
$fallbackBukti = a_fallback_berkas('bukti');

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1 class="page-title">Tagihan</h1>
        <p class="page-subtitle">Pantau sisa tagihan sewa/DP dan kirim pengingat tagih (maks. 1x sehari)<?= $cabangAktif !== '' ? ' · ' . e(a_nama_cabang($cabangAktif)) : '' ?></p>
    </div>
</div>

<div class="toolbar">
    <?= a_chips([
        ''            => 'Semua (' . ($jmlPerluDitagih + $jmlMenunggu) . ')',
        'belum_lunas' => 'Perlu Ditagih (' . $jmlPerluDitagih . ')',
        'menunggu'    => 'Menunggu Verifikasi (' . $jmlMenunggu . ')',
    ], $status) ?>

    <form method="get" action="list.php" class="toolbar-right">
        <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
        <label class="search"><?= a_ikon('search') ?><span class="sr-only">Cari nama</span><input type="search" name="q" value="<?= e($kw) ?>" placeholder="Cari nama..." autocomplete="off"></label>
        <button type="submit" class="btn btn-primary btn-md">Cari</button>
    </form>
</div>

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
            <?php if (empty($semuaTagihan)): ?>
                <tr class="table-empty"><td colspan="5"><?= a_ikon('circle-check') ?>Tidak ada tagihan tertunggak atau sisa pelunasan DP saat ini.</td></tr>
            <?php else: foreach ($semuaTagihan as $t):
                $sudahDitagihServer = (!empty($t['tgl_tagih_terakhir']) && substr((string) $t['tgl_tagih_terakhir'], 0, 10) === date('Y-m-d')) ? '1' : '0';
                $idp = (int) $t['id_pemesanan'];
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
                            <form method="post" action="proses_tagih.php" data-backend-tagih="1">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $idp ?>">
                                <button type="button"
                                        class="btn btn-primary btn-sm btn-tagih"
                                        data-tagih-btn
                                        data-tagih-id="pemesanan-<?= $idp ?>"
                                        data-tagih-nama="<?= e($t['nama_lengkap']) ?>"
                                        data-tagih-nominal="<?= e(rupiah($t['_sisa'])) ?>"
                                        data-sudah-ditagih="<?= $sudahDitagihServer ?>">
                                    Tagih
                                </button>
                            </form>
                            <?php endif; ?>
                            <button type="button" class="btn btn-secondary btn-sm" data-modal-open="modal-bukti-<?= $idp ?>">Bukti Bayar</button>
                        </div>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php foreach ($semuaTagihan as $t):
    $idp = (int) $t['id_pemesanan'];
    $modalId = 'modal-bukti-' . $idp;
    $listBukti = $buktiPerPesanan[$idp] ?? [];
    $buktiTampil = $listBukti[0] ?? null;
    $urlBukti = $buktiTampil && !empty($buktiTampil['bukti_transfer']) ? a_url_berkas('bukti', $buktiTampil['bukti_transfer']) : null;
?>
<div class="modal" id="<?= e($modalId) ?>" role="dialog" aria-modal="true" aria-labelledby="judul-<?= e($modalId) ?>" hidden>
    <div class="modal-dialog modal-detail-dialog">
        <div class="modal-detail-head">
            <div>
                <h2 class="card-title" id="judul-<?= e($modalId) ?>">Bukti Pembayaran · <?= e($t['nama_lengkap']) ?></h2>
                <p class="table-note"><?= e(a_nama_cabang($t['_cabang']) . ' · Kamar ' . $t['_no_kamar'] . ' · ' . $t['_kode']) ?></p>
            </div>
            <button type="button" class="icon-btn" data-modal-close aria-label="Tutup"><?= a_ikon('x') ?></button>
        </div>

        <?php if ($buktiTampil): ?>
            <div class="detail-list">
                <div class="detail-row"><span class="detail-label">Tanggal Unggah</span><span class="detail-value"><?= tgl_indo($buktiTampil['tgl_bayar'], true) ?></span></div>
                <div class="detail-row"><span class="detail-label">Jenis &amp; Metode</span><span class="detail-value"><?= e(JENIS_BAYAR[$buktiTampil['jenis_bayar']] ?? $buktiTampil['jenis_bayar']) ?> (<?= $buktiTampil['metode_bayar'] === 'tunai' ? 'Tunai' : 'Transfer Bank' ?>)</span></div>
                <div class="detail-row"><span class="detail-label">Nominal Bukti</span><span class="detail-value fw-600"><?= rupiah($buktiTampil['jml_bayar']) ?></span></div>
                <div class="detail-row"><span class="detail-label">Sisa Tagihan</span><span class="detail-value"><?= rupiah($t['_sisa']) ?></span></div>
                <div class="detail-row"><span class="detail-label">Status Bukti</span><span class="detail-value"><?= a_badge($buktiTampil['status_bayar']) ?></span></div>
            </div>
            <?php if ($urlBukti): ?>
            <div class="doc-preview-box" style="min-height:180px">
                <img class="doc-preview-img"
                     src="<?= e($urlBukti) ?>"
                     data-fallback-src="<?= e($fallbackBukti) ?>"
                     alt="Bukti bayar <?= e($t['nama_lengkap']) ?>"
                     data-zoom="<?= e($urlBukti) ?>"
                     data-zoom-alt="Bukti Pembayaran · <?= e($t['nama_lengkap']) ?>">
                <span class="table-note">Klik gambar bukti bayar untuk memperbesar</span>
            </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="doc-preview-box" style="min-height:140px">
                <div class="doc-empty-state">
                    <?= a_ikon('credit-card') ?>
                    <div style="margin-top:6px">Penghuni belum mengunggah bukti pembayaran untuk tagihan ini.</div>
                </div>
            </div>
        <?php endif; ?>

        <div class="modal-actions" style="margin-top:16px;justify-content:flex-end">
            <?php if ((int) $t['jml_menunggu'] > 0): ?>
                <a class="btn btn-primary btn-md" href="../pemesanan/detail.php?id=<?= $idp ?>">Verifikasi Pembayaran</a>
            <?php endif; ?>
            <button type="button" class="btn btn-secondary btn-md" data-modal-close>Tutup</button>
        </div>
    </div>
</div>
<?php endforeach; ?>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
