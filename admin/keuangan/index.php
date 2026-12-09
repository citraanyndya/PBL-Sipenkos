<?php
require_once __DIR__ . '/../../includes/koneksi.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/admin_ui.php';
wajib_role('pengelola');
$judul_halaman = "Laporan Keuangan";

$cabangAktif = a_cabang_aktif();
$bulan = $_GET['bulan'] ?? date('Y-m');
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan)) {
    $bulan = date('Y-m');
}
$awal = $bulan . '-01';
$akhir = date('Y-m-d', strtotime($awal . ' +1 month'));
$periode = BULAN_INDO[(int) substr($bulan, 5, 2)] . ' ' . substr($bulan, 0, 4);

// Ambil pembayaran diterima pada periode ini beserta kamar agar bisa difilter skala multi-cabang.
$stmtBayar = $pdo->prepare(
    "SELECT b.jml_bayar, k.id_kamar, k.nomor_kamar, k.kelas_kamar
       FROM pembayaran b JOIN pemesanan p ON p.id_pemesanan = b.id_pemesanan JOIN kamar k ON k.id_kamar = p.id_kamar
      WHERE b.status_bayar = 'diterima' AND b.tgl_verifikasi >= :awal AND b.tgl_verifikasi < :akhir
      ORDER BY k.nomor_kamar"
);
$stmtBayar->execute(['awal' => $awal, 'akhir' => $akhir]);

$kotor = ['total' => 0, 'jumlah' => 0];
$grupKamar = [];
foreach ($stmtBayar->fetchAll() as $row) {
    $kdCab = a_cabang_kamar($row['nomor_kamar'], $row['id_cabang'] ?? null);
    if (!a_cocok_cabang($kdCab, $cabangAktif)) {
        continue;
    }
    $kotor['total'] += (float) $row['jml_bayar'];
    $kotor['jumlah']++;
    $idk = (int) $row['id_kamar'];
    if (!isset($grupKamar[$idk])) {
        $grupKamar[$idk] = [
            'nomor_kamar' => $row['nomor_kamar'],
            'kelas_kamar' => $row['kelas_kamar'],
            'cabang'      => $kdCab,
            'pendapatan'  => 0,
        ];
    }
    $grupKamar[$idk]['pendapatan'] += (float) $row['jml_bayar'];
}
$perKamar = array_values($grupKamar);

$stmtKeluar = $pdo->prepare(
    "SELECT * FROM pengeluaran_operasional WHERE tgl_pengeluaran >= :awal AND tgl_pengeluaran < :akhir ORDER BY tgl_pengeluaran"
);
$stmtKeluar->execute(['awal' => $awal, 'akhir' => $akhir]);
$keluar = ['total' => 0, 'jumlah' => 0];
$pengeluaran = [];
foreach ($stmtKeluar->fetchAll() as $row) {
    $kdCab = a_cabang_pengeluaran((int) $row['id_pengeluaran'], $row['id_cabang'] ?? null);
    if (!a_cocok_cabang($kdCab, $cabangAktif)) {
        continue;
    }
    $row['_cabang'] = $kdCab;
    $pengeluaran[] = $row;
    $keluar['total'] += (float) $row['jml_biaya'];
    $keluar['jumlah']++;
}

$bersih = $kotor['total'] - $keluar['total'];
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1 class="page-title">Laporan Keuangan</h1>
        <p class="page-subtitle">Pendapatan, pengeluaran operasional, dan laba bersih skala multi-cabang · <?= e($periode) ?></p>
    </div>
    <div class="page-header-filters">
        <?= a_filter_cabang($cabangAktif, 'index.php') ?>
        <a class="btn btn-primary btn-md" href="../pengeluaran/tambah.php<?= $cabangAktif !== '' ? '?cabang=' . urlencode($cabangAktif) : '' ?>">+ Catat Pengeluaran</a>
    </div>
</div>
<?= a_subnav([
    'ringkasan'   => ['Ringkasan Laba Rugi', 'index.php?bulan=' . urlencode($bulan)],
    'pengeluaran' => ['Kelola Pengeluaran Operasional', '../pengeluaran/list.php?bulan=' . urlencode($bulan)],
], 'ringkasan') ?>
<form method="get" action="index.php" class="search-form">
    <?php if ($cabangAktif !== ''): ?><input type="hidden" name="cabang" value="<?= e($cabangAktif) ?>"><?php endif; ?>
    <div class="field"><label class="field-label" for="bulan">Periode Bulan</label><input class="input" type="month" id="bulan" name="bulan" value="<?= e($bulan) ?>"></div>
    <button type="submit" class="btn btn-primary btn-md">Tampilkan</button>
</form>
<section class="stats stats-3" aria-label="Ringkasan keuangan">
    <div class="card stat stat-money"><div class="stat-top"><span class="icon-box icon-box-sm tone-green"><?= a_ikon('trending-up') ?></span><p class="stat-label">Pendapatan Kotor</p></div>
        <p class="stat-value"><?= rupiah($kotor['total']) ?></p><p class="stat-note"><?= (int) $kotor['jumlah'] ?> pembayaran diterima<?= $cabangAktif !== '' ? ' · ' . e(a_nama_cabang($cabangAktif)) : '' ?></p></div>
    <div class="card stat stat-money"><div class="stat-top"><span class="icon-box icon-box-sm tone-red"><?= a_ikon('trending-down') ?></span><p class="stat-label">Total Pengeluaran</p></div>
        <p class="stat-value"><?= rupiah($keluar['total']) ?></p><p class="stat-note"><?= (int) $keluar['jumlah'] ?> transaksi operasional</p></div>
    <div class="card stat stat-money"><div class="stat-top"><span class="icon-box icon-box-sm tone-blue"><?= a_ikon('wallet') ?></span><p class="stat-label">Pendapatan Bersih</p></div>
        <p class="stat-value <?= $bersih < 0 ? 'text-negative' : 'stat-value-primary' ?>"><?= rupiah($bersih) ?></p><p class="stat-note">Pendapatan kotor &minus; pengeluaran</p></div>
</section>
<div class="card">
    <div class="card-head card-head-bar"><h2 class="card-title">Pendapatan Kotor per Kamar</h2></div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Kamar &amp; Cabang</th><th>Tipe Kamar</th><th>Pendapatan</th></tr></thead>
            <tbody>
            <?php if (empty($perKamar)): ?>
                <tr class="table-empty"><td colspan="3">Belum ada pendapatan pada periode dan cabang ini.</td></tr>
            <?php else: foreach ($perKamar as $r): ?>
                <tr>
                    <td class="cell-wrap"><span class="fw-600">Kamar <?= e($r['nomor_kamar']) ?></span><span class="col-sub"><?= e(a_nama_cabang($r['cabang'])) ?></span></td>
                    <td class="cell-wrap"><?= e($r['kelas_kamar']) ?></td>
                    <td class="nowrap fw-600"><?= rupiah($r['pendapatan']) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="card">
    <div class="card-head card-head-bar"><h2 class="card-title">Pengeluaran Operasional</h2><a class="link" href="../pengeluaran/list.php<?= $cabangAktif !== '' ? '?cabang=' . urlencode($cabangAktif) : '' ?>">Kelola Pengeluaran &rarr;</a></div>
    <div class="table-wrap">
        <table class="table table-keuangan">
            <thead><tr><th>Tanggal</th><th>Cabang &amp; Kategori</th><th>Keterangan</th><th>Nominal</th></tr></thead>
            <tbody>
            <?php if (empty($pengeluaran)): ?>
                <tr class="table-empty"><td colspan="4">Belum ada pengeluaran pada periode dan cabang ini.</td></tr>
            <?php else: foreach ($pengeluaran as $r): ?>
                <tr><td class="nowrap"><?= tgl_indo($r['tgl_pengeluaran']) ?></td>
                    <td class="cell-wrap"><span class="fw-600"><?= e($r['kategori']) ?></span><span class="col-sub"><?= e(a_nama_cabang($r['_cabang'])) ?></span></td>
                    <td class="cell-wrap"><?= e($r['deskripsi_pengeluaran']) ?></td><td class="nowrap"><?= rupiah($r['jml_biaya']) ?></td></tr>
            <?php endforeach; ?>
                <tr class="row-total"><th colspan="3">Total Pengeluaran</th><th><?= rupiah($keluar['total']) ?></th></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
