<?php
$base = '../';
require_once __DIR__ . '/../includes/auth.php';
wajib_role('penghuni');
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/fe.php';
fe_wajib_aktif($pdo);
$st = $pdo->prepare("SELECT p.id_pemesanan, p.tgl_mulai, p.total_tagihan,
        " . sql_selesai('p') . " AS tgl_selesai,
        COALESCE(SUM(b.jml_bayar) FILTER (WHERE b.status_bayar = 'diterima'), 0) AS terbayar,
        COUNT(b.id_pembayaran) FILTER (WHERE b.status_bayar = 'menunggu') AS menunggu
    FROM pemesanan p LEFT JOIN pembayaran b ON b.id_pemesanan = p.id_pemesanan
    WHERE p.id_penghuni = :u AND p.status_pesanan IN ('diterima', 'menunggu_verifikasi')
    GROUP BY p.id_pemesanan ORDER BY p.tgl_mulai DESC");
$st->execute(['u' => (int) $_SESSION['user_id']]);
$tagihan = array_values(array_filter($st->fetchAll(), static function (array $t): bool {
    return (float) $t['terbayar'] < (float) $t['total_tagihan'];
}));
fe_awal_penghuni($pdo, 'Tagihan', ['tagihan'], 'tagihan');
?>
<div class="tagihan-heading">
    <h1>Tagihan</h1>
    <p>Daftar tagihan sewa kamar kamu</p>
</div>

<div class="tagihan-table-wrapper">
    <table class="tagihan-table">
        <thead>
            <tr>
                <th>Periode</th>
                <th>Total</th>
                <th>Terbayar</th>
                <th>Sisa</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody id="tagihanList">
            <?php if (!$tagihan): ?>
            <tr>
                <td colspan="6" class="tagihan-kosong">Belum ada tagihan. Tagihan yang sudah lunas bisa dilihat di Riwayat Pembayaran.</td>
            </tr>
            <?php endif; ?>
            <?php foreach ($tagihan as $t):
                $sisa = max($t['total_tagihan'] - $t['terbayar'], 0);
                $status = 'Belum lunas';
            ?>
            <tr>
                <td><?= e(tgl_indo($t['tgl_mulai'])) ?> – <?= e(tgl_indo($t['tgl_selesai'])) ?></td>
                <td><?= e(rupiah($t['total_tagihan'])) ?></td>
                <td><?= e(rupiah($t['terbayar'])) ?></td>
                <td><?= e(rupiah($sisa)) ?></td>
                <td><span class="status-tagihan status-belum"><?= e($status) ?></span></td>
                <td><?php if ($t['menunggu'] > 0): ?>
                    <span class="aksi-menunggu">Bukti sedang diverifikasi</span>
                <?php else: ?>
                    <a class="btn-bayar" href="../calon-penghuni/pembayaran.php?id=<?= (int) $t['id_pemesanan'] ?>">Bayar</a>
                <?php endif; ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php fe_akhir_penghuni(); ?>
