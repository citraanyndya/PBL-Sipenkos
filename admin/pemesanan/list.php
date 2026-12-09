<?php
require_once __DIR__ . '/../../includes/auth.php';
wajib_role('pengelola');
require_once __DIR__ . '/../../includes/koneksi.php';
require_once __DIR__ . '/../../includes/admin_ui.php';
$judul_halaman = "Reservasi & Verifikasi";

$cabangAktif = a_cabang_aktif();
$filterStatus = input_str($_GET, 'status', 25);
$allowedFilter = ['', 'siap_verifikasi', 'menunggu_bayar', 'diterima', 'ditolak', 'kedaluwarsa', 'menunggu_verifikasi'];
if (!in_array($filterStatus, $allowedFilter, true)) {
    $filterStatus = '';
}
$jenis = input_str($_GET, 'jenis', 15);
if (!in_array($jenis, ['', 'baru', 'perpanjangan'], true)) {
    $jenis = '';
}
$kw = input_str($_GET, 'q', 60);

// Sesuai revisi dosen: gabungkan Data Reservasi dengan tabel pembayaran menggunakan LEFT JOIN.
// Bila hasil LEFT JOIN pembayaran masih NULL (belum unggah bukti bayar), tombol verifikasi tidak dimunculkan.
$stmt = $pdo->query(
    "SELECT p.id_pemesanan, p.id_penghuni, p.tgl_pemesanan, p.tgl_mulai, p.durasi_bulan, p.total_tagihan,
            p.status_pesanan, p.id_pemesanan_asal,
            g.nama_lengkap, g.no_hp, g.foto_ktp,
            k.nomor_kamar, k.kelas_kamar,
            ka.nomor_kamar AS nomor_kamar_asal,
            b_stat.id_pembayaran_terakhir, b_stat.jml_bukti, b_stat.jml_menunggu, b_stat.tgl_bayar_terakhir
       FROM pemesanan p
       JOIN penghuni g ON g.id_penghuni = p.id_penghuni
       JOIN kamar k ON k.id_kamar = p.id_kamar
       LEFT JOIN pemesanan pa ON pa.id_pemesanan = p.id_pemesanan_asal
       LEFT JOIN kamar ka ON ka.id_kamar = pa.id_kamar
       LEFT JOIN (
            SELECT id_pemesanan,
                   MAX(id_pembayaran) AS id_pembayaran_terakhir,
                   COUNT(id_pembayaran) AS jml_bukti,
                   COUNT(id_pembayaran) FILTER (WHERE status_bayar = 'menunggu') AS jml_menunggu,
                   MAX(tgl_bayar) AS tgl_bayar_terakhir
              FROM pembayaran
             GROUP BY id_pemesanan
       ) b_stat ON b_stat.id_pemesanan = p.id_pemesanan
      ORDER BY COALESCE(b_stat.jml_menunggu, 0) DESC, p.id_pemesanan DESC
      LIMIT 300"
);
$semuaBaris = $stmt->fetchAll();

$hitung = [
    'semua'           => 0,
    'siap_verifikasi' => 0,
    'menunggu_bayar'  => 0,
    'diterima'        => 0,
    'ditolak'         => 0,
    'kedaluwarsa'     => 0,
];
$daftar = [];

foreach ($semuaBaris as $r) {
    $kdCab = a_cabang_kamar($r['nomor_kamar'], $r['id_cabang'] ?? null);
    if (!a_cocok_cabang($kdCab, $cabangAktif)) {
        continue;
    }
    $kodeBooking = a_kode_booking((int) $r['id_pemesanan'], $r['kode_booking'] ?? null);
    $isPerpanjangan = !empty($r['id_pemesanan_asal']);

    if ($jenis === 'baru' && $isPerpanjangan) {
        continue;
    }
    if ($jenis === 'perpanjangan' && !$isPerpanjangan) {
        continue;
    }
    if ($kw !== '') {
        $haystack = mb_strtolower($r['nama_lengkap'] . ' ' . $r['no_hp'] . ' ' . $kodeBooking . ' kamar ' . $r['nomor_kamar']);
        if (mb_strpos($haystack, mb_strtolower($kw)) === false) {
            continue;
        }
    }

    // Kategori status gabungan (Reservasi + LEFT JOIN Pembayaran)
    $adaBukti = !empty($r['id_pembayaran_terakhir']); // NULL bila belum ada baris di tabel pembayaran
    $adaMenunggu = (int) ($r['jml_menunggu'] ?? 0) > 0;

    if ($adaMenunggu) {
        $kategoriBaris = 'siap_verifikasi';
    } elseif ($r['status_pesanan'] === 'menunggu_verifikasi' && !$adaBukti) {
        $kategoriBaris = 'menunggu_bayar';
    } else {
        $kategoriBaris = $r['status_pesanan'];
    }

    $hitung['semua']++;
    if (isset($hitung[$kategoriBaris])) {
        $hitung[$kategoriBaris]++;
    }

    if ($filterStatus !== '') {
        if ($filterStatus === 'menunggu_verifikasi') {
            if (!in_array($kategoriBaris, ['siap_verifikasi', 'menunggu_bayar', 'menunggu_verifikasi'], true)) {
                continue;
            }
        } elseif ($kategoriBaris !== $filterStatus) {
            continue;
        }
    }

    $r['_cabang'] = $kdCab;
    $r['_kode_booking'] = $kodeBooking;
    $r['_ada_bukti'] = $adaBukti;
    $r['_ada_menunggu'] = $adaMenunggu;
    $r['_kategori'] = $kategoriBaris;
    $daftar[] = $r;
}

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1 class="page-title">Reservasi &amp; Verifikasi</h1>
        <p class="page-subtitle">Pusat pengajuan penghuni baru, perpanjangan sewa, serta verifikasi bukti bayar &amp; KTP</p>
    </div>
    <div class="page-header-filters">
        <?= a_filter_cabang($cabangAktif, 'list.php') ?>
    </div>
</div>

<div class="list-section">
    <div class="toolbar">
        <?= a_chips([
            ''                => 'Semua (' . $hitung['semua'] . ')',
            'siap_verifikasi' => 'Siap Verifikasi (' . $hitung['siap_verifikasi'] . ')',
            'menunggu_bayar'  => 'Belum Bayar (' . $hitung['menunggu_bayar'] . ')',
            'diterima'        => 'Disetujui (' . $hitung['diterima'] . ')',
            'ditolak'         => 'Ditolak (' . $hitung['ditolak'] . ')',
            'kedaluwarsa'     => 'Kedaluwarsa (' . $hitung['kedaluwarsa'] . ')',
        ], $filterStatus) ?>

        <form method="get" action="list.php" class="toolbar-right">
            <?php if ($filterStatus !== ''): ?><input type="hidden" name="status" value="<?= e($filterStatus) ?>"><?php endif; ?>
            <?php if ($cabangAktif !== ''): ?><input type="hidden" name="cabang" value="<?= e($cabangAktif) ?>"><?php endif; ?>
            <select name="jenis" class="select" data-auto-submit aria-label="Filter jenis pengajuan" style="height:40px;width:auto">
                <option value=""<?= $jenis === '' ? ' selected' : '' ?>>Semua Jenis</option>
                <option value="baru"<?= $jenis === 'baru' ? ' selected' : '' ?>>Penghuni Baru</option>
                <option value="perpanjangan"<?= $jenis === 'perpanjangan' ? ' selected' : '' ?>>Perpanjangan Sewa</option>
            </select>
            <label class="search">
                <?= a_ikon('search') ?>
                <span class="sr-only">Cari nama, HP, atau kode booking</span>
                <input type="search" name="q" value="<?= e($kw) ?>" placeholder="Nama, HP, atau kode INV-BN..." autocomplete="off">
            </label>
            <button type="submit" class="btn btn-primary btn-md">Cari</button>
        </form>
    </div>

    <div class="card" style="margin-top:16px">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Tanggal &amp; Kode</th>
                        <th>Penghuni &amp; Jenis</th>
                        <th>Cabang &amp; Kamar</th>
                        <th>Status Bayar &amp; Data</th>
                        <th class="ta-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($daftar)): ?>
                    <tr class="table-empty"><td colspan="5"><?= a_ikon('search') ?>Tidak ada data reservasi atau verifikasi pada filter ini.</td></tr>
                <?php else: foreach ($daftar as $r):
                    $isPerpanjangan = !empty($r['id_pemesanan_asal']);
                    $isPindahKamar = $isPerpanjangan && !empty($r['nomor_kamar_asal']) && $r['nomor_kamar_asal'] !== $r['nomor_kamar'];
                ?>
                    <tr>
                        <td class="nowrap">
                            <div><?= tgl_indo($r['tgl_pemesanan']) ?></div>
                            <span class="booking-code-inline"><?= e($r['_kode_booking']) ?></span>
                        </td>
                        <td class="cell-wrap">
                            <?= a_orang($r['nama_lengkap'], $r['no_hp']) ?>
                            <div class="person-meta-badges">
                                <?php if ($isPindahKamar): ?>
                                    <?= a_badge('pindah_kamar', 'Perpanjangan · Pindah Kamar') ?>
                                <?php elseif ($isPerpanjangan): ?>
                                    <?= a_badge('perpanjangan', 'Perpanjangan Sewa') ?>
                                <?php else: ?>
                                    <?= a_badge('penghuni_baru', 'Penghuni Baru') ?>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="cell-wrap">
                            <span class="fw-600">Kamar <?= e($r['nomor_kamar']) ?></span> · <?= (int) $r['durasi_bulan'] ?> bln
                            <span class="col-sub"><?= e(a_nama_cabang($r['_cabang'])) ?> &middot; <?= e($r['kelas_kamar']) ?></span>
                        </td>
                        <td class="cell-wrap">
                            <div class="badge-stack">
                                <?php if ($r['_ada_menunggu']): ?>
                                    <?= a_badge('siap_verifikasi') ?>
                                <?php elseif (!$r['_ada_bukti'] && $r['status_pesanan'] === 'menunggu_verifikasi'): ?>
                                    <?= a_badge('menunggu_bayar') ?>
                                <?php else: ?>
                                    <?= a_badge($r['status_pesanan']) ?>
                                <?php endif; ?>
                                <span data-ktp-slot="<?= (int) $r['id_penghuni'] ?>">
                                    <?= $r['foto_ktp'] ? a_badge('ktp_menunggu', 'KTP Terlampir') : a_badge('neutral', 'KTP Menyusul') ?>
                                </span>
                            </div>
                            <span class="col-sub">Total: <?= rupiah($r['total_tagihan']) ?></span>
                        </td>
                        <td>
                            <div class="row-actions">
                                <?php if ($r['_ada_menunggu']): ?>
                                    <a class="btn btn-primary btn-sm" href="detail.php?id=<?= (int) $r['id_pemesanan'] ?>">Verifikasi</a>
                                <?php elseif (!$r['_ada_bukti'] && $r['status_pesanan'] === 'menunggu_verifikasi'): ?>
                                    <a class="btn btn-secondary btn-sm" href="detail.php?id=<?= (int) $r['id_pemesanan'] ?>">Rincian</a>
                                <?php else: ?>
                                    <a class="btn btn-secondary btn-sm" href="detail.php?id=<?= (int) $r['id_pemesanan'] ?>">Detail</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <p class="table-note" style="margin-top:12px">Tombol <strong>Verifikasi</strong> hanya muncul setelah penghuni mengunggah bukti pembayaran. Pemeriksaan bukti transfer dan foto KTP beserta kolom alasan penolakan dilakukan langsung di layar Detail.</p>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
