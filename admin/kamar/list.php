<?php
require_once __DIR__ . '/../../includes/koneksi.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/admin_ui.php';
wajib_role('pengelola');
$judul_halaman = "Kelola Daftar Kamar";

$cabangAktif = a_cabang_aktif();
$kw = trim($_GET['q'] ?? '');
$semuaKamar = $pdo->query("SELECT * FROM kamar ORDER BY id_cabang, LENGTH(nomor_kamar), nomor_kamar")->fetchAll();
$daftar = [];
foreach ($semuaKamar as $r) {
    $kdCab = a_cabang_kamar($r['nomor_kamar'], $r['id_cabang'] ?? null);
    if (!a_cocok_cabang($kdCab, $cabangAktif)) {
        continue;
    }
    $noTampil = a_nomor_kamar_tampil($r['nomor_kamar'], $r['id_cabang'] ?? null);
    if ($kw !== '') {
        $hay = mb_strtolower('kamar ' . $noTampil . ' ' . $r['kelas_kamar']);
        if (mb_strpos($hay, mb_strtolower($kw)) === false) {
            continue;
        }
    }
    $r['_cabang'] = $kdCab;
    $r['_no_tampil'] = $noTampil;
    $daftar[] = $r;
}
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1 class="page-title">Data Kamar</h1>
        <p class="page-subtitle">Kelola status unit kamar di tiap lokasi cabang kos<?= $cabangAktif !== '' ? ' · ' . e(a_nama_cabang($cabangAktif)) : '' ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-primary btn-md" href="tambah.php">+ Tambah Kamar</a>
    </div>
</div>
<?= a_subnav([
    'monitor'   => ['Monitor Ketersediaan', 'monitor.php'],
    'kelola'    => ['Kelola Daftar Kamar', 'list.php'],
    'fasilitas' => ['Fasilitas Kos', '../fasilitas/list.php'],
], 'kelola') ?>
<form method="get" action="list.php" class="search-form">
    <label class="search"><?= a_ikon('search') ?><span class="sr-only">Cari kamar</span><input type="search" name="q" value="<?= e($kw) ?>" placeholder="Nomor atau tipe kamar..." autocomplete="off"></label>
    <button type="submit" class="btn btn-primary btn-md">Cari</button>
    <?php if ($kw !== ''): ?><a class="btn btn-secondary btn-md" href="list.php">Reset</a><?php endif; ?>
</form>
<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Nomor Kamar</th><th>Tipe Kamar</th><th>Harga / Bulan</th><th>Status Kamar</th></tr></thead>
            <tbody>
            <?php if (empty($daftar)): ?>
                <tr class="table-empty"><td colspan="4"><?= a_ikon('search') ?>Tidak ada kamar.</td></tr>
            <?php else: foreach ($daftar as $r):
                $statusAwal = in_array($r['status_kamar'], ['tersedia', 'renovasi', 'menunggak'], true) ? $r['status_kamar'] : 'tersedia';
            ?>
                <tr>
                    <td class="cell-wrap">
                        <span class="fw-600">Kamar <?= e($r['_no_tampil']) ?></span>
                        <span class="col-sub"><?= e(a_nama_cabang($r['_cabang'])) ?></span>
                    </td>
                    <td class="cell-wrap"><?= e($r['kelas_kamar']) ?></td>
                    <td class="nowrap"><?= rupiah($r['harga_sewa']) ?></td>
                    <td>
                        <select class="select select-status-kamar"
                                name="status_kamar"
                                aria-label="Status Kamar <?= e($r['_no_tampil']) ?>"
                                data-kamar-status-id="<?= (int) $r['id_kamar'] ?>"
                                data-kamar-label="Kamar <?= e($r['_no_tampil']) ?> (<?= e(a_nama_cabang($r['_cabang'])) ?>)"
                                data-tone="<?= e($statusAwal) ?>">
                            <option value="tersedia"<?= $statusAwal === 'tersedia' ? ' selected' : '' ?>>Tersedia</option>
                            <option value="renovasi"<?= $statusAwal === 'renovasi' ? ' selected' : '' ?>>Renovasi</option>
                            <option value="menunggak"<?= $statusAwal === 'menunggak' ? ' selected' : '' ?>>Menunggak</option>
                        </select>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
