<?php
// Fitur 09 - Laporan Kerusakan: daftar laporan dari semua penghuni (sisi pengelola, mendukung filter multi-cabang).
require_once __DIR__ . '/../../includes/auth.php';
wajib_role('pengelola');
require_once __DIR__ . '/../../includes/koneksi.php';
require_once __DIR__ . '/../../includes/fe.php';   // fe_pecah_laporan(): pemecah "[Kategori] Judul\nIsi"
require_once __DIR__ . '/../../includes/admin_ui.php';
$judul_halaman = "Laporan Kerusakan";

$cabangAktif = a_cabang_aktif();
$status = input_str($_GET, 'status', 20);
if (!in_array($status, STATUS_LAPORAN, true)) {
    $status = '';
}
$kw = input_str($_GET, 'q', 60);

$where = [];
$params = [];
if ($kw !== '') {
    $where[] = "(g.nama_lengkap ILIKE :kw OR l.deskripsi_laporan ILIKE :kw OR k.nomor_kamar ILIKE :kw)";
    $params['kw'] = '%' . $kw . '%';
}
$stmt = $pdo->prepare(
    "SELECT l.id_laporan, l.tgl_laporan, l.deskripsi_laporan, l.foto_kerusakan, l.status_laporan,
            g.nama_lengkap, g.no_hp, k.nomor_kamar, k.kelas_kamar
       FROM laporan_kerusakan l
       JOIN penghuni g ON g.id_penghuni = l.id_penghuni
       JOIN kamar k ON k.id_kamar = l.id_kamar
      " . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . " ORDER BY l.id_laporan DESC LIMIT 200"
);
$stmt->execute($params);
$semuaBaris = $stmt->fetchAll();

$hitung = ['baru' => 0, 'diproses' => 0, 'selesai' => 0];
$daftar = [];
foreach ($semuaBaris as $r) {
    $kdCab = a_cabang_kamar($r['nomor_kamar'], $r['id_cabang'] ?? null);
    if (!a_cocok_cabang($kdCab, $cabangAktif)) {
        continue;
    }
    $hitung[$r['status_laporan']] = ($hitung[$r['status_laporan']] ?? 0) + 1;
    if ($status === '' || $r['status_laporan'] === $status) {
        $r['_cabang'] = $kdCab;
        $daftar[] = $r;
    }
}
$semua = array_sum($hitung);

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1 class="page-title">Laporan Kerusakan</h1>
        <p class="page-subtitle">Laporan kerusakan fasilitas yang dikirim penghuni per cabang kos</p>
    </div>
    <div class="page-header-filters">
        <?= a_filter_cabang($cabangAktif, 'list.php') ?>
    </div>
</div>
<div class="list-section">
    <div class="toolbar">
        <?= a_chips([
            '' => "Semua ($semua)",
            'baru' => 'Belum Dikerjakan (' . ($hitung['baru'] ?? 0) . ')',
            'diproses' => 'Diproses (' . ($hitung['diproses'] ?? 0) . ')',
            'selesai' => 'Selesai (' . ($hitung['selesai'] ?? 0) . ')',
        ], $status) ?>
        <form method="get" action="list.php" class="toolbar-right">
            <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
            <?php if ($cabangAktif !== ''): ?><input type="hidden" name="cabang" value="<?= e($cabangAktif) ?>"><?php endif; ?>
            <label class="search"><?= a_ikon('search') ?><span class="sr-only">Cari penghuni / kamar / isi laporan</span><input type="search" name="q" value="<?= e($kw) ?>" placeholder="Cari penghuni atau kamar..." autocomplete="off"></label>
            <button type="submit" class="btn btn-primary btn-md">Cari</button>
        </form>
    </div>
    <div class="card" style="margin-top:16px">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Tanggal</th><th>Penghuni &amp; Kamar</th><th>Rincian Kerusakan</th><th>Status</th><th class="ta-right">Aksi</th></tr></thead>
                <tbody>
                <?php if (empty($daftar)): ?>
                    <tr class="table-empty"><td colspan="5"><?= a_ikon('search') ?>Belum ada laporan kerusakan.</td></tr>
                <?php else: foreach ($daftar as $r): ?>
                    <?php [$kategori, $judul, ] = fe_pecah_laporan($r['deskripsi_laporan']); ?>
                    <tr>
                        <td class="nowrap"><?= tgl_indo($r['tgl_laporan']) ?></td>
                        <td class="cell-wrap"><?= a_orang($r['nama_lengkap'], 'Kamar ' . $r['nomor_kamar'] . ' · ' . a_nama_cabang($r['_cabang'])) ?></td>
                        <td class="cell-wrap"><span class="fw-600"><?= e($judul) ?></span><span class="col-sub"><?= e($kategori) ?><?= $r['foto_kerusakan'] ? ' &middot; ada foto' : '' ?></span></td>
                        <td><?= a_badge($r['status_laporan']) ?></td>
                        <td><div class="row-actions">
                            <?php if ($r['status_laporan'] !== 'selesai'): ?>
                            <form method="post" action="proses_status.php" class="form-konfirmasi" data-konfirmasi="<?= $r['status_laporan'] === 'baru' ? 'Mulai proses' : 'Tandai selesai' ?> laporan dari <?= e($r['nama_lengkap']) ?>?" data-ok="Ya, Lanjut">
                                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id_laporan'] ?>">
                                <input type="hidden" name="status" value="<?= $r['status_laporan'] === 'baru' ? 'diproses' : 'selesai' ?>">
                                <input type="hidden" name="kembali" value="list">
                                <button type="submit" class="btn btn-primary btn-sm"><?= $r['status_laporan'] === 'baru' ? 'Proses' : 'Selesaikan' ?></button></form>
                            <?php endif; ?>
                            <a class="btn btn-secondary btn-sm" href="detail.php?id=<?= (int) $r['id_laporan'] ?>">Detail</a>
                        </div></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <p class="table-note" style="margin-top:12px">Status berjalan satu arah: Belum Dikerjakan &rarr; Diproses &rarr; Selesai. Buka Detail untuk melihat foto dan keterangan lengkap dari penghuni.</p>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
