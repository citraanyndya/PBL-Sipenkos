<?php
// Fitur 09 - Laporan Kerusakan: detail satu laporan + ubah status (sisi pengelola).
require_once __DIR__ . '/../../includes/auth.php';
wajib_role('pengelola');
require_once __DIR__ . '/../../includes/koneksi.php';
require_once __DIR__ . '/../../includes/fe.php';   // fe_pecah_laporan()
$judul_halaman = "Detail Laporan Kerusakan";

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    "SELECT l.id_laporan, l.tgl_laporan, l.deskripsi_laporan, l.foto_kerusakan, l.status_laporan,
            g.nama_lengkap, g.no_hp, k.nomor_kamar, k.kelas_kamar, p.nama_pengelola
       FROM laporan_kerusakan l
       JOIN penghuni g ON g.id_penghuni = l.id_penghuni
       JOIN kamar k ON k.id_kamar = l.id_kamar
       LEFT JOIN pengelola p ON p.id_pengelola = l.id_pengelola
      WHERE l.id_laporan = :i"
);
$stmt->execute(['i' => $id]);
$lap = $stmt->fetch();

require_once __DIR__ . '/../../includes/header.php';

if (!$lap): ?>
<div class="page-header">
    <div>
        <a class="back-link" href="list.php">&larr; Laporan Kerusakan</a>
        <h1 class="page-title">Laporan tidak ditemukan</h1>
    </div>
</div>
<div class="card card-pad">
    <p class="table-note">Laporan dengan nomor tersebut tidak ada. Mungkin sudah dihapus.</p>
</div>
<?php else:
    [$kategori, $judul, $isi] = fe_pecah_laporan($lap['deskripsi_laporan']);
    $berikut = ['baru' => ['diproses', 'Mulai Proses'], 'diproses' => ['selesai', 'Tandai Selesai']][$lap['status_laporan']] ?? null;
?>
<div class="page-header">
    <div>
        <a class="back-link" href="list.php">&larr; Laporan Kerusakan</a>
        <h1 class="page-title">Laporan #<?= (int) $lap['id_laporan'] ?> &middot; <?= e($judul) ?></h1>
        <p class="page-subtitle"><?= e($lap['nama_lengkap']) ?> &middot; Kamar <?= e($lap['nomor_kamar']) ?> (<?= e($lap['kelas_kamar']) ?>)</p>
    </div>
    <div class="page-actions"><?= a_badge($lap['status_laporan']) ?></div>
</div>

<div class="card detail-card">
    <div class="detail-list">
        <div class="detail-row"><span class="detail-label">Kategori</span><span class="detail-value"><?= e($kategori) ?></span></div>
        <div class="detail-row"><span class="detail-label">Penghuni</span><span class="detail-value"><?= e($lap['nama_lengkap']) ?> (<?= e($lap['no_hp']) ?>)</span></div>
        <div class="detail-row"><span class="detail-label">Kamar</span><span class="detail-value"><?= e($lap['kelas_kamar']) ?> (Kamar <?= e($lap['nomor_kamar']) ?>)</span></div>
        <div class="detail-row"><span class="detail-label">Tanggal lapor</span><span class="detail-value"><?= tgl_indo($lap['tgl_laporan'], true) ?></span></div>
        <div class="detail-row"><span class="detail-label">Ditangani oleh</span><span class="detail-value"><?= $lap['nama_pengelola'] ? e($lap['nama_pengelola']) : '- (belum ada yang menangani)' ?></span></div>
        <div class="detail-row"><span class="detail-label">Keterangan penghuni</span><span class="detail-value"><?= nl2br(e($isi)) ?></span></div>
        <div class="detail-row"><span class="detail-label">Foto kerusakan</span><span class="detail-value">
            <?php if ($lap['foto_kerusakan']):
                $urlFotoLap = a_url_berkas('kerusakan', $lap['foto_kerusakan']);
            ?>
                <img class="doc-preview-img"
                     data-zoom="<?= e($urlFotoLap) ?>"
                     data-zoom-alt="Foto kerusakan dari <?= e($lap['nama_lengkap']) ?>"
                     data-fallback-src="<?= e(a_fallback_berkas('kerusakan')) ?>"
                     src="<?= e($urlFotoLap) ?>"
                     alt="Foto kerusakan dari <?= e($lap['nama_lengkap']) ?>"
                     style="display:block;max-width:360px;margin-top:10px;border-radius:8px">
            <?php else: ?>
                - (penghuni tidak melampirkan foto)
            <?php endif; ?>
        </span></div>
    </div>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
