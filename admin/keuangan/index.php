<?php
require_once __DIR__ . '/../../includes/koneksi.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/admin_ui.php';
wajib_role('pengelola');
$judul_halaman = "Laporan Keuangan";

$cabangAktif = a_cabang_aktif();
$tab = ($_GET['tab'] ?? 'ringkasan') === 'kamar' ? 'kamar' : 'ringkasan';
$bulan = $_GET['bulan'] ?? date('Y-m');
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan)) {
    $bulan = date('Y-m');
}
$awal = $bulan . '-01';
$akhir = date('Y-m-d', strtotime($awal . ' +1 month'));
$periode = BULAN_INDO[(int) substr($bulan, 5, 2)] . ' ' . substr($bulan, 0, 4);

// Ambil pembayaran diterima pada periode ini beserta kamar agar menyesuaikan cabang aktif dari Dashboard.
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
            'nomor_kamar' => a_nomor_kamar_tampil($row['nomor_kamar'], $row['id_cabang'] ?? null),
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
foreach ($stmtKeluar->fetchAll() as $row) {
    $kdCab = a_cabang_pengeluaran((int) $row['id_pengeluaran'], $row['id_cabang'] ?? null);
    if (!a_cocok_cabang($kdCab, $cabangAktif)) {
        continue;
    }
    $keluar['total'] += (float) $row['jml_biaya'];
    $keluar['jumlah']++;
}

$bersih = $kotor['total'] - $keluar['total'];
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1 class="page-title">Laporan Keuangan</h1>
        <p class="page-subtitle">Ringkasan keuangan kos · <?= e($periode) ?><?= $cabangAktif !== '' ? ' · ' . e(a_nama_cabang($cabangAktif)) : '' ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-primary btn-md" href="../pengeluaran/tambah.php">+ Tambah Pengeluaran</a>
    </div>
</div>
<?= a_subnav([
    'ringkasan'   => ['Ringkasan Laba Rugi', 'index.php?tab=ringkasan&bulan=' . urlencode($bulan)],
    'pengeluaran' => ['Kelola Pengeluaran Operasional', '../pengeluaran/list.php?bulan=' . urlencode($bulan)],
    'kamar'       => ['Pendapatan Kotor per Kamar', 'index.php?tab=kamar&bulan=' . urlencode($bulan)],
], $tab) ?>
<form method="get" action="index.php" class="search-form">
    <input type="hidden" name="tab" value="<?= e($tab) ?>">
    <div class="field"><label class="field-label" for="bulan">Periode Bulan</label><input class="input" type="month" id="bulan" name="bulan" value="<?= e($bulan) ?>"></div>
    <button type="submit" class="btn btn-primary btn-md">Tampilkan</button>
</form>

<?php if ($tab === 'ringkasan'): ?>
<!-- Tab 1: Ringkasan Laba Rugi (Hanya menampilkan kartu Pendapatan Kotor, Total Pengeluaran, dan Pendapatan Bersih) -->
<section class="stats stats-3" aria-label="Ringkasan laba rugi">
    <div class="card stat stat-money"><div class="stat-top"><span class="icon-box icon-box-sm tone-green"><?= a_ikon('trending-up') ?></span><p class="stat-label">Pendapatan Kotor</p></div>
        <p class="stat-value"><?= rupiah($kotor['total']) ?></p><p class="stat-note"><?= (int) $kotor['jumlah'] ?> pembayaran diterima<?= $cabangAktif !== '' ? ' · ' . e(a_nama_cabang($cabangAktif)) : '' ?></p></div>
    <div class="card stat stat-money"><div class="stat-top"><span class="icon-box icon-box-sm tone-red"><?= a_ikon('trending-down') ?></span><p class="stat-label">Total Pengeluaran</p></div>
        <p class="stat-value"><?= rupiah($keluar['total']) ?></p><p class="stat-note"><?= (int) $keluar['jumlah'] ?> transaksi operasional</p></div>
    <div class="card stat stat-money"><div class="stat-top"><span class="icon-box icon-box-sm tone-blue"><?= a_ikon('wallet') ?></span><p class="stat-label">Pendapatan Bersih</p></div>
        <p class="stat-value <?= $bersih < 0 ? 'text-negative' : 'stat-value-primary' ?>"><?= rupiah($bersih) ?></p><p class="stat-note">Pendapatan kotor &minus; pengeluaran</p></div>
</section>
<?php else: ?>
<!-- Tab 3: Pendapatan Kotor per Kamar -->
<div class="card">
    <div class="card-head card-head-bar">
        <h2 class="card-title">Pendapatan Kotor per Kamar · <?= e($periode) ?></h2>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Kamar &amp; Cabang</th><th>Tipe Kamar</th><th>Pendapatan</th></tr></thead>
            <tbody>
            <?php if (empty($perKamar)): ?>
                <tr class="table-empty"><td colspan="3">Belum ada pendapatan kamar pada periode ini.</td></tr>
            <?php else: foreach ($perKamar as $r): ?>
                <tr>
                    <td class="cell-wrap"><span class="fw-600">Kamar <?= e($r['nomor_kamar']) ?></span><span class="col-sub"><?= e(a_nama_cabang($r['cabang'])) ?></span></td>
                    <td class="cell-wrap"><?= e($r['kelas_kamar']) ?></td>
                    <td class="nowrap fw-600"><?= rupiah($r['pendapatan']) ?></td>
                </tr>
            <?php endforeach; ?>
                <tr class="row-total"><th colspan="2">Total Pendapatan Kotor</th><th><?= rupiah($kotor['total']) ?></th></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
