<?php
require_once __DIR__ . '/../includes/auth.php';
wajib_role('pengelola');
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/admin_ui.php';
$judul_halaman = "Dasbor Admin";

$cabangAktif = a_cabang_aktif();
$daftarCabang = a_daftar_cabang();

// Ambil seluruh kamar lalu kelompokkan per cabang (agar ringkasan kamar kosong terpisah per cabang sesuai revisi dosen).
$semuaKamar = $pdo->query("SELECT id_cabang, nomor_kamar, kelas_kamar, harga_sewa, status_kamar FROM kamar ORDER BY id_cabang, nomor_kamar")->fetchAll();
$rekapCabang = [];
foreach ($daftarCabang as $kode => $info) {
    $rekapCabang[$kode] = ['info' => $info, 'total' => 0, 'terisi' => 0, 'ditahan' => 0, 'kosong' => 0];
}
$k = ['total' => 0, 'terisi' => 0, 'ditahan' => 0, 'kosong' => 0];
$mapTipe = [];

foreach ($semuaKamar as $km) {
    $kdCab = a_cabang_kamar($km['nomor_kamar'], $km['id_cabang'] ?? null);
    if (isset($rekapCabang[$kdCab])) {
        $rekapCabang[$kdCab]['total']++;
        if ($km['status_kamar'] === 'terisi') {
            $rekapCabang[$kdCab]['terisi']++;
        } elseif ($km['status_kamar'] === 'ditahan') {
            $rekapCabang[$kdCab]['ditahan']++;
        } else {
            $rekapCabang[$kdCab]['kosong']++;
        }
    }
    if (!a_cocok_cabang($kdCab, $cabangAktif)) {
        continue;
    }
    $k['total']++;
    if ($km['status_kamar'] === 'terisi') {
        $k['terisi']++;
    } elseif ($km['status_kamar'] === 'ditahan') {
        $k['ditahan']++;
    } else {
        $k['kosong']++;
    }
    $kl = $km['kelas_kamar'];
    if (!isset($mapTipe[$kl])) {
        $mapTipe[$kl] = ['kelas_kamar' => $kl, 'harga' => (float) $km['harga_sewa'], 'total' => 0, 'terisi' => 0];
    }
    $mapTipe[$kl]['total']++;
    if ($km['status_kamar'] === 'terisi') {
        $mapTipe[$kl]['terisi']++;
    }
}
usort($mapTipe, fn($a, $b) => $a['harga'] <=> $b['harga']);
$okupansi = array_values($mapTipe);

// "Perlu ditindaklanjuti": item terbaru dari tiga antrean kerja admin (disesuaikan dengan cabang aktif).
$tugas = [];
$reservasiBaruCount = 0;
foreach ($pdo->query(
    "SELECT p.id_pemesanan, p.tgl_pemesanan, g.nama_lengkap, k.id_cabang, k.nomor_kamar, k.kelas_kamar FROM pemesanan p
       JOIN penghuni g ON g.id_penghuni = p.id_penghuni JOIN kamar k ON k.id_kamar = p.id_kamar
      WHERE p.status_pesanan = 'menunggu_verifikasi' AND NOT EXISTS (SELECT 1 FROM pembayaran b WHERE b.id_pemesanan = p.id_pemesanan AND b.status_bayar = 'menunggu')
      ORDER BY p.tgl_pemesanan DESC"
) as $r) {
    $kdCab = a_cabang_kamar($r['nomor_kamar'], $r['id_cabang'] ?? null);
    if (!a_cocok_cabang($kdCab, $cabangAktif)) {
        continue;
    }
    $reservasiBaruCount++;
    if (count($tugas) < 12) {
        $noTampil = a_nomor_kamar_tampil($r['nomor_kamar'], $r['id_cabang'] ?? null);
        $tugas[] = ['ikon' => 'kalender-cek', 'warna' => '', 'judul' => 'Reservasi baru · ' . $r['nama_lengkap'],
                    'sub' => a_nama_cabang($kdCab) . ' · Kamar ' . $noTampil . ' · ' . tgl_indo($r['tgl_pemesanan']),
                    'aksi' => 'Detail', 'link' => 'pemesanan/detail.php?id=' . $r['id_pemesanan'], 'waktu' => $r['tgl_pemesanan']];
    }
}

$buktiMenungguCount = 0;
$buktiNamaTerakhir = '';
foreach ($pdo->query(
    "SELECT p.id_pemesanan, b.tgl_bayar, b.jml_bayar, g.nama_lengkap, k.id_cabang, k.nomor_kamar FROM pembayaran b
       JOIN pemesanan p ON p.id_pemesanan = b.id_pemesanan JOIN penghuni g ON g.id_penghuni = p.id_penghuni
       JOIN kamar k ON k.id_kamar = p.id_kamar
      WHERE b.status_bayar = 'menunggu' ORDER BY b.tgl_bayar DESC"
) as $r) {
    $kdCab = a_cabang_kamar($r['nomor_kamar'], $r['id_cabang'] ?? null);
    if (!a_cocok_cabang($kdCab, $cabangAktif)) {
        continue;
    }
    if ($buktiNamaTerakhir === '') {
        $buktiNamaTerakhir = $r['nama_lengkap'];
    }
    $buktiMenungguCount++;
    $tugas[] = ['ikon' => 'kartu', 'warna' => 'kuning', 'judul' => 'Verifikasi bukti bayar · ' . $r['nama_lengkap'],
                'sub' => a_nama_cabang($kdCab) . ' · ' . rupiah($r['jml_bayar']) . ' · ' . tgl_indo($r['tgl_bayar']),
                'aksi' => 'Verifikasi', 'link' => 'pemesanan/detail.php?id=' . $r['id_pemesanan'], 'waktu' => $r['tgl_bayar']];
}

$laporanBaruCount = 0;
foreach ($pdo->query(
    "SELECT l.id_laporan, l.tgl_laporan, l.deskripsi_laporan, k.id_cabang, k.nomor_kamar FROM laporan_kerusakan l
       JOIN kamar k ON k.id_kamar = l.id_kamar WHERE l.status_laporan = 'baru' ORDER BY l.tgl_laporan DESC"
) as $r) {
    $kdCab = a_cabang_kamar($r['nomor_kamar'], $r['id_cabang'] ?? null);
    if (!a_cocok_cabang($kdCab, $cabangAktif)) {
        continue;
    }
    $laporanBaruCount++;
    $noTampilLap = a_nomor_kamar_tampil($r['nomor_kamar'], $r['id_cabang'] ?? null);
    $tugas[] = ['ikon' => 'kunci', 'warna' => 'merah', 'judul' => 'Laporan kerusakan Kamar ' . $noTampilLap,
                'sub' => a_nama_cabang($kdCab) . ' · ' . mb_strimwidth($r['deskripsi_laporan'], 0, 36, '...') . ' · ' . tgl_indo($r['tgl_laporan']),
                'aksi' => 'Detail', 'link' => 'laporan/detail.php?id=' . $r['id_laporan'], 'waktu' => $r['tgl_laporan']];
}
usort($tugas, fn($a, $b) => strtotime($b['waktu']) <=> strtotime($a['waktu']));
$c = [
    'reservasi_baru' => $reservasiBaruCount,
    'bukti_menunggu' => $buktiMenungguCount,
    'laporan_baru'   => $laporanBaruCount,
];
$bukti = $buktiNamaTerakhir;

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1 class="page-title">Selamat datang, <?= a_adalah_super_admin() ? 'Super Admin' : 'Admin Cabang' ?></h1>
        <p class="page-subtitle">Ringkasan operasional <?= $cabangAktif !== '' ? e($daftarCabang[$cabangAktif]['lengkap']) : 'seluruh cabang kos' ?> &middot; Pilihan cabang di sini berlaku otomatis untuk seluruh menu</p>
    </div>
    <div class="page-header-filters">
        <?= a_filter_cabang($cabangAktif, 'index.php') ?>
    </div>
</div>
<?php if ($c['bukti_menunggu'] > 0): ?>
<div class="banner banner-warning">
    <div class="banner-body">
        <?= a_ikon('triangle-alert') ?>
        <span><?= (int) $c['bukti_menunggu'] ?> bukti pembayaran<?= $c['bukti_menunggu'] == 1 ? ' dari ' . e($bukti) : '' ?> siap diverifikasi</span>
    </div>
    <a href="pemesanan/list.php" class="btn btn-primary btn-md">Verifikasi di Data Reservasi</a>
</div>
<?php endif; ?>

<?php if ($cabangAktif === ''): ?>
<section aria-label="Ringkasan kamar kosong terpisah per cabang">
    <div class="card-head" style="margin-bottom:12px">
        <h2 class="section-title">Ketersediaan Kamar per Cabang Kos (Terpisah per Lokasi)</h2>
        <a href="kamar/monitor.php" class="link">Monitor Detail Kamar &rarr;</a>
    </div>
    <div class="branch-summary-grid">
        <?php foreach ($rekapCabang as $kode => $rc): ?>
        <div class="card branch-summary-card">
            <div class="branch-summary-head">
                <div>
                    <h3 class="branch-summary-title"><?= e($rc['info']['lengkap']) ?></h3>
                    <p class="branch-summary-addr"><?= e($rc['info']['alamat']) ?></p>
                </div>
                <?= $rc['kosong'] > 0 ? a_badge('tersedia', $rc['kosong'] . ' Kosong') : a_badge('ditolak', 'Penuh') ?>
            </div>
            <div class="branch-metrics">
                <div><div class="branch-metric-val"><?= (int) $rc['total'] ?></div><div class="branch-metric-lbl">Total Kamar</div></div>
                <div><div class="branch-metric-val is-filled-room"><?= (int) $rc['terisi'] ?></div><div class="branch-metric-lbl">Terisi</div></div>
                <div><div class="branch-metric-val is-empty-room"><?= (int) $rc['kosong'] ?></div><div class="branch-metric-lbl">Kamar Kosong</div></div>
            </div>
            <div class="branch-summary-foot">
                <span class="table-note"><?= (int) $rc['ditahan'] ?> kamar sedang ditahan</span>
                <a class="btn btn-secondary btn-sm" href="index.php?cabang=<?= urlencode($kode) ?>">Fokus Cabang Ini</a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>
<?php else: ?>
<section class="stats stats-4" aria-label="Statistik kamar cabang terpilih">
    <div class="card stat">
        <span class="icon-box tone-blue"><?= a_ikon('bed-double') ?></span>
        <div><p class="stat-label">Total Kamar Cabang</p><p class="stat-value"><?= (int) $k['total'] ?></p></div>
    </div>
    <div class="card stat">
        <span class="icon-box tone-green"><?= a_ikon('users') ?></span>
        <div><p class="stat-label">Kamar Terisi</p><p class="stat-value"><?= (int) $k['terisi'] ?></p></div>
    </div>
    <div class="card stat">
        <span class="icon-box tone-amber"><?= a_ikon('door-open') ?></span>
        <div><p class="stat-label">Kamar Kosong</p><p class="stat-value"><?= (int) $k['kosong'] ?></p></div>
    </div>
    <div class="card stat">
        <span class="icon-box tone-blue"><?= a_ikon('calendar-check') ?></span>
        <div><p class="stat-label">Antrean Verifikasi</p><p class="stat-value"><?= (int) ($c['reservasi_baru'] + $c['bukti_menunggu']) ?></p></div>
    </div>
</section>
<?php endif; ?>

<section class="grid-2">
    <div class="card dashboard-card-pad">
        <div class="card-head">
            <h2 class="card-title">Perlu Ditindaklanjuti</h2>
            <?php $jml = $c['reservasi_baru'] + $c['bukti_menunggu'] + $c['laporan_baru']; ?>
            <?php if ($jml > 0): ?><span class="badge badge-danger"><span class="badge-dot"></span><span class="badge-label"><?= (int) $jml ?> tugas</span></span><?php endif; ?>
        </div>
        <div class="task-list">
            <?php if (empty($tugas)): ?><p class="task-empty">Tidak ada tugas tertunda pada lokasi ini.</p><?php endif; ?>
            <?php
            $tone = ['' => ['blue', 'calendar-check'], 'kuning' => ['amber', 'credit-card'], 'merah' => ['red', 'wrench']];
            foreach (array_slice($tugas, 0, 6) as $t): [$tn, $ik] = $tone[$t['warna']] ?? $tone['']; ?>
            <div class="task-item">
                <span class="icon-box icon-box-sm tone-<?= $tn ?>"><?= a_ikon($ik) ?></span>
                <div class="task-body"><p class="task-title"><?= e($t['judul']) ?></p><p class="task-sub"><?= e($t['sub']) ?></p></div>
                <a class="btn btn-secondary btn-sm" href="<?= e($t['link']) ?>"><?= e($t['aksi']) ?></a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="card dashboard-card-pad occupancy-card">
        <div class="card-head">
            <h2 class="card-title">Okupansi per Tipe Kamar<?= $cabangAktif !== '' ? ' (' . e(a_nama_cabang($cabangAktif)) . ')' : '' ?></h2>
            <a href="kamar/monitor.php<?= $cabangAktif !== '' ? '?cabang=' . urlencode($cabangAktif) : '' ?>" class="link">Lihat Semua</a>
        </div>
        <div class="occupancy">
            <?php foreach ($okupansi as $o): $persen = $o['total'] ? round($o['terisi'] / $o['total'] * 100) : 0; ?>
            <div class="occ-item">
                <div class="occ-head"><span class="occ-name"><?= e($o['kelas_kamar']) ?></span><span class="occ-count"><?= (int) $o['terisi'] ?>/<?= (int) $o['total'] ?> terisi</span></div>
                <div class="progress"><div class="progress-fill<?= $persen >= 100 ? ' is-full' : '' ?>" style="width: <?= $persen ?>%"></div></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
