<?php
require_once __DIR__ . '/../../includes/koneksi.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/admin_ui.php';
wajib_role('pengelola');
$judul_halaman = "Data Kamar";

$cabangAktif = a_cabang_aktif();
$semuaKamar = $pdo->query("SELECT nomor_kamar, kelas_kamar, harga_sewa, status_kamar FROM kamar ORDER BY nomor_kamar")->fetchAll();
$grup = [];
foreach ($semuaKamar as $km) {
    $kdCab = a_cabang_kamar($km['nomor_kamar'], $km['id_cabang'] ?? null);
    if (!a_cocok_cabang($kdCab, $cabangAktif)) {
        continue;
    }
    $kl = $km['kelas_kamar'];
    if (!isset($grup[$kl])) {
        $grup[$kl] = ['kelas_kamar' => $kl, 'harga' => (float) $km['harga_sewa'], 'total' => 0, 'terisi' => 0, 'ditahan' => 0, 'kosong' => 0];
    }
    $grup[$kl]['harga'] = min($grup[$kl]['harga'], (float) $km['harga_sewa']);
    $grup[$kl]['total']++;
    if ($km['status_kamar'] === 'terisi') {
        $grup[$kl]['terisi']++;
    } elseif ($km['status_kamar'] === 'ditahan') {
        $grup[$kl]['ditahan']++;
    } else {
        $grup[$kl]['kosong']++;
    }
}
usort($grup, fn($a, $b) => $a['harga'] <=> $b['harga']);
$tipe = array_values($grup);

$total = array_sum(array_column($tipe, 'total'));
$terisi = array_sum(array_column($tipe, 'terisi'));
$kosong = array_sum(array_column($tipe, 'kosong'));
$ditahan = array_sum(array_column($tipe, 'ditahan'));
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1 class="page-title">Data Kamar</h1>
        <p class="page-subtitle">Pantau ketersediaan kamar, kelola daftar unit, dan atur fasilitas kos per cabang</p>
    </div>
    <div class="page-header-filters">
        <?= a_filter_cabang($cabangAktif, 'monitor.php') ?>
        <a class="btn btn-primary btn-md" href="tambah.php">+ Tambah Kamar</a>
    </div>
</div>
<?= a_subnav([
    'monitor'   => ['Monitor Ketersediaan', 'monitor.php'],
    'kelola'    => ['Kelola Daftar Kamar', 'list.php'],
    'fasilitas' => ['Fasilitas Kos', '../fasilitas/list.php'],
], 'monitor') ?>
<section class="stats stats-4" aria-label="Ringkasan kamar">
    <div class="card stat stat-row"><span class="icon-box icon-box-lg tone-blue"><?= a_ikon('bed-double') ?></span><div><p class="stat-label">Total Kamar</p><p class="stat-value"><?= $total ?></p></div></div>
    <div class="card stat stat-row"><span class="icon-box icon-box-lg tone-green"><?= a_ikon('users') ?></span><div><p class="stat-label">Kamar Terisi</p><p class="stat-value"><?= $terisi ?></p></div></div>
    <div class="card stat stat-row"><span class="icon-box icon-box-lg tone-gray"><?= a_ikon('clock') ?></span><div><p class="stat-label">Kamar Ditahan</p><p class="stat-value"><?= $ditahan ?></p></div></div>
    <div class="card stat stat-row"><span class="icon-box icon-box-lg tone-amber"><?= a_ikon('door-open') ?></span><div><p class="stat-label">Kamar Kosong</p><p class="stat-value"><?= $kosong ?></p></div></div>
</section>
<div class="card">
    <div class="card-head card-head-bar">
        <h2 class="card-title">Ketersediaan per Tipe Kamar<?= $cabangAktif !== '' ? ' · ' . e(a_nama_cabang($cabangAktif)) : '' ?></h2>
        <a class="btn btn-secondary btn-sm" href="list.php<?= $cabangAktif !== '' ? '?cabang=' . urlencode($cabangAktif) : '' ?>">Kelola Unit Kamar</a>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Tipe Kamar</th><th>Harga / Bulan</th><th>Rincian Unit</th><th>Status Ketersediaan</th><th class="ta-right">Aksi</th></tr></thead>
            <tbody>
            <?php if (empty($tipe)): ?>
                <tr class="table-empty"><td colspan="5"><?= a_ikon('search') ?>Tidak ada kamar pada cabang ini.</td></tr>
            <?php else: foreach ($tipe as $t): ?>
                <tr>
                    <td class="cell-wrap fw-600"><?= e($t['kelas_kamar']) ?></td>
                    <td class="nowrap"><?= rupiah($t['harga']) ?></td>
                    <td class="cell-wrap">
                        <strong><?= (int) $t['total'] ?> unit</strong>
                        <span class="col-sub"><?= (int) $t['terisi'] ?> terisi · <?= (int) $t['ditahan'] ?> ditahan · <?= (int) $t['kosong'] ?> kosong</span>
                    </td>
                    <td><?= $t['kosong'] > 0 ? a_badge('tersedia', 'Tersedia · sisa ' . (int) $t['kosong']) : a_badge('ditolak', 'Penuh') ?></td>
                    <td><div class="row-actions"><a class="btn btn-secondary btn-sm" href="list.php?q=<?= urlencode($t['kelas_kamar']) ?><?= $cabangAktif !== '' ? '&cabang=' . urlencode($cabangAktif) : '' ?>">Lihat Unit</a></div></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
