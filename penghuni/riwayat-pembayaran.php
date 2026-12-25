<?php
$base = '../';
require_once __DIR__ . '/../includes/auth.php';
wajib_role('penghuni');
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/fe.php';
fe_wajib_aktif($pdo);

$u = (int) $_SESSION['user_id'];

// ── Filter bulan (opsional) ───────────────────────────────────────────────
$filterBulan = input_str($_GET, 'bulan', 7); // format: YYYY-MM

// ── Query riwayat pembayaran ──────────────────────────────────────────────
// Semua pembayaran milik penghuni ini (semua status), terbaru di atas.
$sql = "
    SELECT
        b.id_pembayaran,
        b.tgl_bayar,
        b.jml_bayar,
        b.metode_bayar,
        b.jenis_bayar,
        b.status_bayar,
        b.alasan_penolakan,
        b.bukti_transfer,
        p.id_pemesanan,
        p.id_pemesanan_asal,
        p.durasi_bulan,
        p.tgl_mulai,
        " . sql_selesai('p') . " AS tgl_selesai,
        k.nomor_kamar,
        k.kelas_kamar
    FROM pembayaran b
    JOIN pemesanan  p ON p.id_pemesanan = b.id_pemesanan
    JOIN kamar      k ON k.id_kamar     = p.id_kamar
    WHERE p.id_penghuni = :u
";
$params = ['u' => $u];

if ($filterBulan !== '' && preg_match('/^\d{4}-\d{2}$/', $filterBulan)) {
    $sql   .= " AND to_char(b.tgl_bayar, 'YYYY-MM') = :bln";
    $params['bln'] = $filterBulan;
}
$sql .= " ORDER BY b.tgl_bayar DESC, b.id_pembayaran DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$riwayat = $stmt->fetchAll();

// ── Daftar bulan untuk filter dropdown ───────────────────────────────────
$bulanStmt = $pdo->prepare("
    SELECT DISTINCT to_char(b.tgl_bayar, 'YYYY-MM') AS bln
    FROM pembayaran b
    JOIN pemesanan p ON p.id_pemesanan = b.id_pemesanan
    WHERE p.id_penghuni = :u
    ORDER BY 1 DESC
");
$bulanStmt->execute(['u' => $u]);
$daftarBulan = $bulanStmt->fetchAll(PDO::FETCH_COLUMN);

// ── Label tampilan ────────────────────────────────────────────────────────
$labelJenis = [
    'penuh'      => 'Bayar Penuh',
    'dp'         => 'DP (Uang Muka)',
    'pelunasan'  => 'Pelunasan',
];
$labelMetode = [
    'transfer' => 'Transfer Bank',
    'tunai'    => 'Tunai',
];
$labelStatus = [
    'menunggu' => ['Menunggu',   'status-menunggu'],
    'diterima' => ['Diterima',   'status-diterima'],
    'ditolak'  => ['Ditolak',    'status-ditolak'],
];

$fmtTglLengkap = static function (?string $tgl): string {
    if (!$tgl) {
        return '-';
    }
    $t = strtotime($tgl);
    if ($t === false) {
        return $tgl;
    }
    return (int) date('j', $t) . ' ' . (BULAN_INDO[(int) date('n', $t)] ?? date('M', $t)) . ' ' . date('Y', $t);
};

fe_awal_penghuni($pdo, 'Riwayat Pembayaran', ['riwayat-pembayaran'], 'riwayat');
?>

<div class="riwayat-heading">
    <h1>Riwayat Pembayaran</h1>
    <p>Semua transaksi pembayaran sewa kamar kamu</p>
</div>

<!-- Filter Bulan -->
<form method="get" action="riwayat-pembayaran.php" id="formFilter" class="riwayat-filter">
    <label for="filterBulan">Bulan</label>
    <select id="filterBulan" name="bulan" class="filter-bulan">
        <option value="">Semua bulan</option>
        <?php foreach ($daftarBulan as $bln):
            $parts   = explode('-', $bln);
            $label   = (BULAN_INDO[(int)$parts[1]] ?? $parts[1]) . ' ' . $parts[0];
        ?>
        <option value="<?= e($bln) ?>"<?= $filterBulan === $bln ? ' selected' : '' ?>>
            <?= e($label) ?>
        </option>
        <?php endforeach; ?>
    </select>
    <?php if ($filterBulan !== ''): ?>
    <a href="riwayat-pembayaran.php" class="btn-reset-filter">Reset</a>
    <?php endif; ?>
</form>

<!-- Tabel riwayat -->
<div class="riwayat-card">
    <div class="table-responsive">
        <table class="tabel-riwayat">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Kamar</th>
                    <th>Keterangan Pembayaran</th>
                    <th>Jumlah</th>
                    <th>Metode</th>
                    <th>Status</th>
                    <th>Bukti</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($riwayat)): ?>
                <tr>
                    <td colspan="7" class="riwayat-kosong">
                        <?= $filterBulan !== '' ? 'Tidak ada pembayaran pada bulan ini.' : 'Belum ada riwayat pembayaran.' ?>
                    </td>
                </tr>
            <?php else: foreach ($riwayat as $r):
                [$statusLabel, $statusClass] = $labelStatus[$r['status_bayar']] ?? ['—', ''];
                $jenisLabel   = $labelJenis[$r['jenis_bayar']]   ?? $r['jenis_bayar'];
                $metodeLabel  = $labelMetode[$r['metode_bayar']] ?? $r['metode_bayar'];
                $isPerpanjang = !empty($r['id_pemesanan_asal']);
                $urlBukti     = $r['bukti_transfer'] ? e(url_berkas('bukti', $r['bukti_transfer'])) : '';
            ?>
                <tr>
                    <td>
                        <div><?= e(tgl_indo($r['tgl_bayar'])) ?></div>
                        <span class="keterangan-bayar">
                            <?= date('H:i', strtotime($r['tgl_bayar'])) ?> WIB
                        </span>
                    </td>
                    <td>
                        <div class="periode-text">
                            <strong>No. <?= e($r['nomor_kamar']) ?></strong><br>
                            <?= e($r['kelas_kamar']) ?>
                            <?php if ($isPerpanjang): ?>
                            <br><span class="badge-perpanjang">Perpanjangan</span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td>
                        <div class="ket-bayar-utama">
                            <strong><?= e($jenisLabel) ?></strong>
                            <span class="ket-durasi-sewa">untuk <?= (int) $r['durasi_bulan'] ?> bulan</span>
                        </div>
                        <span class="ket-rentang-sewa">
                            <?= e($fmtTglLengkap($r['tgl_mulai'])) ?> &ndash; <?= e($fmtTglLengkap($r['tgl_selesai'])) ?>
                        </span>
                    </td>
                    <td class="jumlah-pembayaran"><?= e(rupiah($r['jml_bayar'])) ?></td>
                    <td><?= e($metodeLabel) ?></td>
                    <td>
                        <span class="status-badge <?= $statusClass ?>">
                            <?= e($statusLabel) ?>
                        </span>
                        <?php if ($r['status_bayar'] === 'ditolak' && $r['alasan_penolakan']): ?>
                        <span class="alasan-tolak"><?= e($r['alasan_penolakan']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($urlBukti): ?>
                        <button type="button" class="btn-lihat-bukti"
                                data-bukti="<?= $urlBukti ?>"
                                data-tgl="<?= e(tgl_indo($r['tgl_bayar'])) ?>">
                            Lihat
                        </button>
                        <?php else: ?>
                        <span class="keterangan-bayar">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<p class="riwayat-catatan">
    Riwayat menampilkan semua transaksi: reservasi baru, pelunasan DP, dan perpanjangan sewa.
</p>

<!-- Dialog bukti -->
<dialog id="dialogBukti" class="dialog-bukti">
    <div class="dialog-header">
        <div>
            <h2>Bukti Pembayaran</h2>
            <p id="dialogTgl" style="margin:2px 0 0;font-size:13px;color:#64748b"></p>
        </div>
        <button type="button" id="tutupBukti" class="btn-tutup" aria-label="Tutup">✕</button>
    </div>
    <div id="isiBukti" class="isi-bukti">
        <img id="gambarBukti" src="" alt="Bukti pembayaran" style="width:100%;border-radius:8px">
    </div>
</dialog>

<style>
.riwayat-catatan {
    margin-top: 10px;
    font-size: 12px;
    color: var(--ph-muted, #64748b);
    text-align: center;
}
.badge-perpanjang {
    display: inline-block;
    margin-top: 3px;
    padding: 2px 8px;
    font-size: 11px;
    font-weight: 600;
    color: #1d4ed8;
    background: #dbeafe;
    border-radius: 20px;
}
</style>

<?php fe_akhir_penghuni(['penghuni/riwayat-pembayaran']); ?>
