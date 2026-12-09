<?php
require_once __DIR__ . '/../../includes/koneksi.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/admin_ui.php';
wajib_role('pengelola');
$judul_halaman = "Kelola Daftar Kamar";

$cabangAktif = a_cabang_aktif();
$kw = trim($_GET['q'] ?? '');
$stmt = $pdo->prepare(
    "SELECT * FROM kamar WHERE nomor_kamar ILIKE :kw OR kelas_kamar ILIKE :kw ORDER BY nomor_kamar"
);
$stmt->execute(['kw' => '%' . $kw . '%']);
$daftar = array_values(array_filter($stmt->fetchAll(), function ($r) use ($cabangAktif) {
    return a_cocok_cabang(a_cabang_kamar($r['nomor_kamar'], $r['id_cabang'] ?? null), $cabangAktif);
}));
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1 class="page-title">Data Kamar</h1>
        <p class="page-subtitle">Tambah, ubah, dan hapus data unit kamar di tiap lokasi cabang kos</p>
    </div>
    <div class="page-header-filters">
        <?= a_filter_cabang($cabangAktif, 'list.php') ?>
        <a class="btn btn-primary btn-md" href="tambah.php">+ Tambah Kamar</a>
    </div>
</div>
<?= a_subnav([
    'monitor'   => ['Monitor Ketersediaan', 'monitor.php'],
    'kelola'    => ['Kelola Daftar Kamar', 'list.php'],
    'fasilitas' => ['Fasilitas Kos', '../fasilitas/list.php'],
], 'kelola') ?>
<form method="get" action="list.php" class="search-form">
    <?php if ($cabangAktif !== ''): ?><input type="hidden" name="cabang" value="<?= e($cabangAktif) ?>"><?php endif; ?>
    <label class="search"><?= a_ikon('search') ?><span class="sr-only">Cari kamar</span><input type="search" name="q" value="<?= e($kw) ?>" placeholder="Nomor atau tipe kamar..." autocomplete="off"></label>
    <button type="submit" class="btn btn-primary btn-md">Cari</button>
    <?php if ($kw !== ''): ?><a class="btn btn-secondary btn-md" href="list.php<?= $cabangAktif !== '' ? '?cabang=' . urlencode($cabangAktif) : '' ?>">Reset</a><?php endif; ?>
</form>
<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Kamar &amp; Cabang</th><th>Tipe Kamar</th><th>Harga / Bulan</th><th>Status</th><th class="ta-right">Aksi</th></tr></thead>
            <tbody>
            <?php if (empty($daftar)): ?>
                <tr class="table-empty"><td colspan="5"><?= a_ikon('search') ?>Tidak ada kamar.</td></tr>
            <?php else: foreach ($daftar as $r): $kdCab = a_cabang_kamar($r['nomor_kamar'], $r['id_cabang'] ?? null); ?>
                <tr>
                    <td class="cell-wrap"><span class="fw-600">Kamar <?= e($r['nomor_kamar']) ?></span><span class="col-sub"><?= e(a_nama_cabang($kdCab)) ?></span></td>
                    <td class="cell-wrap"><?= e($r['kelas_kamar']) ?></td>
                    <td class="nowrap"><?= rupiah($r['harga_sewa']) ?></td>
                    <td><?= a_badge($r['status_kamar']) ?></td>
                    <td><div class="row-actions">
                        <a href="edit.php?id=<?= (int) $r['id_kamar'] ?>" class="btn btn-secondary btn-sm">Edit</a>
                        <form class="form-hapus" method="post" action="hapus.php">
                            <input type="hidden" name="id" value="<?= (int) $r['id_kamar'] ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-danger-outline btn-sm">Hapus</button>
                        </form>
                    </div></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
