<?php
require_once __DIR__ . '/../../includes/koneksi.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/admin_ui.php';
wajib_role('pengelola');
$judul_halaman = "Data Penghuni";

$cabangAktif = a_cabang_aktif();
$kw = input_str($_GET, 'q', 60);

$stmt = $pdo->query(
    "SELECT g.id_penghuni, g.nik, g.nama_lengkap, g.no_hp, g.kontak_darurat, g.nama_kontak_darurat,
            g.hubungan_kontak_darurat, g.foto_ktp, g.status_ktp,
            a.id_pemesanan, a.kode_booking, a.id_cabang, a.nomor_kamar, a.kelas_kamar, a.tgl_mulai, a.tgl_selesai
       FROM penghuni g
       JOIN LATERAL (
            SELECT p.id_pemesanan, p.kode_booking, k.id_cabang, k.nomor_kamar, k.kelas_kamar,
                   (SELECT MIN(q.tgl_mulai) FROM pemesanan q
                     WHERE q.id_penghuni = p.id_penghuni AND q.id_kamar = p.id_kamar
                       AND q.status_pesanan = 'diterima'
                       AND " . sql_selesai('q') . " >= CURRENT_DATE) AS tgl_mulai,
                   " . sql_selesai('p') . " AS tgl_selesai
              FROM pemesanan p JOIN kamar k ON k.id_kamar = p.id_kamar
             WHERE p.id_penghuni = g.id_penghuni AND p.status_pesanan = 'diterima' AND " . sql_selesai('p') . " >= CURRENT_DATE
             ORDER BY " . sql_selesai('p') . " DESC LIMIT 1
       ) a ON TRUE
      ORDER BY g.nama_lengkap"
);

$daftar = [];
foreach ($stmt->fetchAll() as $r) {
    $kdCab = a_cabang_kamar($r['nomor_kamar'], $r['id_cabang'] ?? null);
    if (!a_cocok_cabang($kdCab, $cabangAktif)) {
        continue;
    }
    if ($kw !== '' && mb_strpos(mb_strtolower($r['nama_lengkap']), mb_strtolower($kw)) === false) {
        continue;
    }
    $r['_cabang'] = $kdCab;
    $r['_no_kamar'] = a_nomor_kamar_tampil($r['nomor_kamar'], $r['id_cabang'] ?? null);
    $r['_kode'] = a_kode_booking((int) $r['id_pemesanan'], $r['kode_booking'] ?? null);
    $daftar[] = $r;
}
$fallbackKtp = a_fallback_berkas('ktp');

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1 class="page-title">Data Penghuni</h1>
        <p class="page-subtitle">Daftar penghuni kos aktif<?= $cabangAktif !== '' ? ' · ' . e(a_nama_cabang($cabangAktif)) : '' ?></p>
    </div>
    <form method="get" action="list.php" class="toolbar-right">
        <label class="search"><?= a_ikon('search') ?><span class="sr-only">Cari nama</span><input type="search" name="q" value="<?= e($kw) ?>" placeholder="Cari nama..." autocomplete="off"></label>
        <button type="submit" class="btn btn-primary btn-md">Cari</button>
    </form>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table table-penghuni-rapi">
            <thead>
                <tr>
                    <th class="col-penghuni-nama">Nama Penghuni</th>
                    <th class="col-penghuni-kamar">Cabang &amp; Kamar</th>
                    <th class="col-penghuni-masa">Masa Sewa</th>
                    <th class="col-penghuni-status">Status</th>
                    <th class="ta-right col-penghuni-aksi">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($daftar)): ?>
                <tr class="table-empty"><td colspan="5"><?= a_ikon('search') ?>Tidak ada penghuni aktif.</td></tr>
            <?php else: foreach ($daftar as $r):
                $stKtp = $r['status_ktp'] ?? 'diterima';
            ?>
                <tr>
                    <td class="cell-wrap">
                        <?= a_orang($r['nama_lengkap']) ?>
                    </td>
                    <td class="cell-wrap">
                        <span class="fw-600">Kamar <?= e($r['_no_kamar']) ?></span>
                        <span class="col-sub"><?= e(a_nama_cabang($r['_cabang'])) ?> &middot; <?= e($r['kelas_kamar']) ?></span>
                    </td>
                    <td class="cell-wrap">
                        <div class="fw-500"><?= tgl_indo($r['tgl_mulai']) ?> &ndash; <?= tgl_indo($r['tgl_selesai']) ?></div>
                        <span class="booking-code-inline"><?= e($r['_kode']) ?></span>
                    </td>
                    <td class="cell-wrap">
                        <div class="badge-stack">
                            <?= a_badge('aktif') ?>
                            <?php if ($stKtp === 'ditolak'): ?>
                                <?= a_badge('ktp_ditolak', 'KTP Ditolak') ?>
                            <?php elseif (empty($r['foto_ktp'])): ?>
                                <?= a_badge('neutral', 'KTP Belum Ada') ?>
                            <?php else: ?>
                                <?= a_badge('ktp_valid', 'KTP Valid') ?>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="ta-right">
                        <div class="row-actions">
                            <button type="button" class="btn btn-secondary btn-sm" data-modal-open="modal-penghuni-<?= (int) $r['id_penghuni'] ?>">Detail</button>
                        </div>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php foreach ($daftar as $r):
    $modalId = 'modal-penghuni-' . (int) $r['id_penghuni'];
    $urlKtpModal = !empty($r['foto_ktp']) ? a_url_berkas('ktp', $r['foto_ktp']) : null;
?>
<div class="modal" id="<?= e($modalId) ?>" role="dialog" aria-modal="true" aria-labelledby="judul-<?= e($modalId) ?>" hidden>
    <div class="modal-dialog modal-detail-dialog">
        <div class="modal-detail-head">
            <div>
                <h2 class="card-title" id="judul-<?= e($modalId) ?>"><?= e($r['nama_lengkap']) ?></h2>
                <p class="table-note"><?= e(a_nama_cabang($r['_cabang']) . ' · Kamar ' . $r['_no_kamar'] . ' (' . $r['kelas_kamar'] . ')') ?></p>
            </div>
            <button type="button" class="icon-btn" data-modal-close aria-label="Tutup"><?= a_ikon('x') ?></button>
        </div>
        <div class="detail-list">
            <div class="detail-row"><span class="detail-label">NIK</span><span class="detail-value"><?= e($r['nik'] ?: 'Belum diisi') ?></span></div>
            <div class="detail-row"><span class="detail-label">No. Telepon / WA</span><span class="detail-value"><?= e($r['no_hp'] ?: '-') ?></span></div>
            <div class="detail-row"><span class="detail-label">Kontak Darurat</span><span class="detail-value"><?= $r['kontak_darurat'] ? e(($r['nama_kontak_darurat'] ?: 'Kontak') . ' (' . ($r['hubungan_kontak_darurat'] ?: '-') . ') · ' . $r['kontak_darurat']) : 'Belum diisi' ?></span></div>
            <div class="detail-row"><span class="detail-label">Kode Booking</span><span class="detail-value"><span class="booking-code-inline"><?= e($r['_kode']) ?></span></span></div>
            <div class="detail-row"><span class="detail-label">Masa Menghuni</span><span class="detail-value"><?= tgl_indo($r['tgl_mulai']) ?> &ndash; <?= tgl_indo($r['tgl_selesai']) ?></span></div>
        </div>
        <?php if ($urlKtpModal): ?>
        <div class="doc-preview-box" style="min-height:160px">
            <img class="doc-preview-img" src="<?= e($urlKtpModal) ?>" data-fallback-src="<?= e($fallbackKtp) ?>" alt="KTP <?= e($r['nama_lengkap']) ?>" data-zoom="<?= e($urlKtpModal) ?>" data-zoom-alt="Foto KTP · <?= e($r['nama_lengkap']) ?>">
            <span class="table-note">Klik foto KTP untuk memperbesar</span>
        </div>
        <?php endif; ?>
        <div class="modal-actions" style="margin-top:16px;justify-content:flex-end">
            <a class="btn btn-primary btn-md" href="../pemesanan/detail.php?id=<?= (int) $r['id_pemesanan'] ?>">Buka Detail Reservasi</a>
        </div>
    </div>
</div>
<?php endforeach; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
