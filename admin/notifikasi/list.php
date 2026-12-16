<?php
require_once __DIR__ . '/../../includes/auth.php';
wajib_role('pengelola');
require_once __DIR__ . '/../../includes/koneksi.php';
require_once __DIR__ . '/../../includes/admin_ui.php';
$judul_halaman = "Notifikasi";

// Tandai semua dibaca jika diminta
if (isset($_POST['tandai_semua'])) {
    csrf_verify();
    $_SESSION['notif_dibaca'] = time();
    set_flash('success', 'Semua notifikasi telah ditandai sebagai dibaca.');
    header('Location: list.php');
    exit;
}

$cabangAktif = a_cabang_aktif();
$dibaca = (int) ($_SESSION['notif_dibaca'] ?? 0);
$notifikasi = [];

// 1) Reservasi baru (menunggu_verifikasi, belum ada bukti bayar)
foreach ($pdo->query(
    "SELECT p.id_pemesanan, p.tgl_pemesanan AS waktu, p.id_pemesanan_asal,
            g.nama_lengkap, k.nomor_kamar, k.kelas_kamar
       FROM pemesanan p
       JOIN penghuni g ON g.id_penghuni = p.id_penghuni
       JOIN kamar    k ON k.id_kamar    = p.id_kamar
      WHERE p.status_pesanan = 'menunggu_verifikasi'
        AND NOT EXISTS (
            SELECT 1 FROM pembayaran b
             WHERE b.id_pemesanan = p.id_pemesanan AND b.status_bayar = 'menunggu'
        )
      ORDER BY p.tgl_pemesanan DESC LIMIT 30"
) as $r) {
    $kdCab = a_cabang_kamar($r['nomor_kamar'], $r['id_cabang'] ?? null);
    if (!a_cocok_cabang($kdCab, $cabangAktif)) {
        continue;
    }
    $isPerpanjangan = !empty($r['id_pemesanan_asal']);
    $noKamar = a_nomor_kamar_tampil($r['nomor_kamar'], $r['id_cabang'] ?? null);
    $notifikasi[] = [
        'waktu'  => $r['waktu'],
        'judul'  => $r['nama_lengkap'] . ($isPerpanjangan ? ' mengajukan perpanjangan sewa' : ' mengajukan reservasi baru'),
        'detail' => ($isPerpanjangan ? 'Perpanjangan' : 'Reservasi') . ' · Kamar ' . $noKamar . ' · ' . e(a_nama_cabang($kdCab)),
        'jenis'  => $isPerpanjangan ? 'perpanjangan' : 'reservasi',
        'link'   => '../pemesanan/detail.php?id=' . $r['id_pemesanan'],
        'baru'   => strtotime($r['waktu']) > $dibaca,
    ];
}

// 2) Bukti pembayaran menunggu verifikasi
foreach ($pdo->query(
    "SELECT p.id_pemesanan, b.tgl_bayar AS waktu, b.jml_bayar, b.jenis_bayar,
            g.nama_lengkap, k.nomor_kamar
       FROM pembayaran b
       JOIN pemesanan p ON p.id_pemesanan = b.id_pemesanan
       JOIN penghuni  g ON g.id_penghuni  = p.id_penghuni
       JOIN kamar     k ON k.id_kamar     = p.id_kamar
      WHERE b.status_bayar = 'menunggu'
      ORDER BY b.tgl_bayar DESC LIMIT 30"
) as $r) {
    $kdCab = a_cabang_kamar($r['nomor_kamar'], $r['id_cabang'] ?? null);
    if (!a_cocok_cabang($kdCab, $cabangAktif)) {
        continue;
    }
    $noKamar = a_nomor_kamar_tampil($r['nomor_kamar'], $r['id_cabang'] ?? null);
    $labelJenis = JENIS_BAYAR[$r['jenis_bayar']] ?? $r['jenis_bayar'];
    $notifikasi[] = [
        'waktu'  => $r['waktu'],
        'judul'  => $r['nama_lengkap'] . ' mengunggah bukti pembayaran',
        'detail' => $labelJenis . ' · ' . rupiah($r['jml_bayar']) . ' · Kamar ' . $noKamar . ' · ' . e(a_nama_cabang($kdCab)),
        'jenis'  => 'pembayaran',
        'link'   => '../pemesanan/detail.php?id=' . $r['id_pemesanan'],
        'baru'   => strtotime($r['waktu']) > $dibaca,
    ];
}

// 3) Perpanjangan sewa yang sudah ada bukti bayar (menunggu_verifikasi + ada pembayaran menunggu + is perpanjangan)
foreach ($pdo->query(
    "SELECT p.id_pemesanan, p.tgl_pemesanan AS waktu,
            g.nama_lengkap, k.nomor_kamar, k.kelas_kamar
       FROM pemesanan p
       JOIN penghuni g ON g.id_penghuni = p.id_penghuni
       JOIN kamar    k ON k.id_kamar    = p.id_kamar
      WHERE p.status_pesanan = 'menunggu_verifikasi'
        AND p.id_pemesanan_asal IS NOT NULL
        AND EXISTS (
            SELECT 1 FROM pembayaran b
             WHERE b.id_pemesanan = p.id_pemesanan AND b.status_bayar = 'menunggu'
        )
      ORDER BY p.tgl_pemesanan DESC LIMIT 30"
) as $r) {
    $kdCab = a_cabang_kamar($r['nomor_kamar'], $r['id_cabang'] ?? null);
    if (!a_cocok_cabang($kdCab, $cabangAktif)) {
        continue;
    }
    $noKamar = a_nomor_kamar_tampil($r['nomor_kamar'], $r['id_cabang'] ?? null);
    $notifikasi[] = [
        'waktu'  => $r['waktu'],
        'judul'  => $r['nama_lengkap'] . ' mengajukan perpanjangan sewa beserta bukti bayar',
        'detail' => 'Perpanjangan · Kamar ' . $noKamar . ' · ' . e(a_nama_cabang($kdCab)) . ' · menunggu verifikasi',
        'jenis'  => 'perpanjangan',
        'link'   => '../pemesanan/detail.php?id=' . $r['id_pemesanan'],
        'baru'   => strtotime($r['waktu']) > $dibaca,
    ];
}

// 4) Laporan kerusakan baru
foreach ($pdo->query(
    "SELECT l.id_laporan, l.tgl_laporan AS waktu, l.deskripsi_laporan,
            g.nama_lengkap, k.nomor_kamar
       FROM laporan_kerusakan l
       JOIN penghuni g ON g.id_penghuni = l.id_penghuni
       JOIN kamar    k ON k.id_kamar    = l.id_kamar
      WHERE l.status_laporan = 'baru'
      ORDER BY l.tgl_laporan DESC LIMIT 30"
) as $r) {
    $kdCab = a_cabang_kamar($r['nomor_kamar'], $r['id_cabang'] ?? null);
    if (!a_cocok_cabang($kdCab, $cabangAktif)) {
        continue;
    }
    $noKamar = a_nomor_kamar_tampil($r['nomor_kamar'], $r['id_cabang'] ?? null);
    $notifikasi[] = [
        'waktu'  => $r['waktu'],
        'judul'  => $r['nama_lengkap'] . ' melaporkan kerusakan (Kamar ' . $noKamar . ')',
        'detail' => mb_strimwidth($r['deskripsi_laporan'], 0, 80, '...') . ' · ' . e(a_nama_cabang($kdCab)),
        'jenis'  => 'kerusakan',
        'link'   => '../laporan/detail.php?id=' . $r['id_laporan'],
        'baru'   => strtotime($r['waktu']) > $dibaca,
    ];
}

// Urutkan: terbaru di atas
usort($notifikasi, fn($a, $b) => strtotime($b['waktu']) <=> strtotime($a['waktu']));

// Hitung per jenis untuk chip filter
$hitung = ['semua' => count($notifikasi), 'reservasi' => 0, 'pembayaran' => 0, 'perpanjangan' => 0, 'kerusakan' => 0, 'baru' => 0];
foreach ($notifikasi as $n) {
    $hitung[$n['jenis']] = ($hitung[$n['jenis']] ?? 0) + 1;
    if ($n['baru']) {
        $hitung['baru']++;
    }
}

// Konfigurasi tampilan per jenis
$konfJenis = [
    'reservasi'    => ['label' => 'Reservasi',    'tone' => 'blue',  'ikon' => 'calendar-check'],
    'pembayaran'   => ['label' => 'Pembayaran',   'tone' => 'amber', 'ikon' => 'credit-card'],
    'perpanjangan' => ['label' => 'Perpanjangan', 'tone' => 'green', 'ikon' => 'refresh-cw'],
    'kerusakan'    => ['label' => 'Kerusakan',    'tone' => 'red',   'ikon' => 'wrench'],
];

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Notifikasi</h1>
        <p class="page-subtitle">
            Aktivitas terbaru: reservasi, pembayaran, perpanjangan sewa, dan laporan kerusakan
            <?= $cabangAktif !== '' ? ' · ' . e(a_nama_cabang($cabangAktif)) : '' ?>
        </p>
    </div>
    <?php if ($hitung['baru'] > 0): ?>
    <div class="page-actions">
        <form method="post" action="list.php">
            <?= csrf_field() ?>
            <button type="submit" name="tandai_semua" value="1" class="btn btn-secondary btn-md">
                <?= a_ikon('check-check') ?> Tandai Semua Dibaca
            </button>
        </form>
    </div>
    <?php endif; ?>
</div>

<?php if ($hitung['baru'] > 0): ?>
<div class="banner banner-warning">
    <div class="banner-body">
        <?= a_ikon('bell') ?>
        <span><?= (int) $hitung['baru'] ?> notifikasi belum dibaca</span>
    </div>
</div>
<?php endif; ?>

<div class="list-section">
    <!-- Filter chip -->
    <div class="toolbar">
        <div class="chips" role="group" aria-label="Filter notifikasi" id="notif-filter">
            <?php
            $chips = [
                'semua'        => 'Semua (' . $hitung['semua'] . ')',
                'baru'         => 'Belum Dibaca (' . $hitung['baru'] . ')',
                'reservasi'    => 'Reservasi (' . $hitung['reservasi'] . ')',
                'pembayaran'   => 'Pembayaran (' . $hitung['pembayaran'] . ')',
                'perpanjangan' => 'Perpanjangan (' . $hitung['perpanjangan'] . ')',
                'kerusakan'    => 'Kerusakan (' . $hitung['kerusakan'] . ')',
            ];
            foreach ($chips as $key => $label): ?>
            <button type="button"
                    class="chip<?= $key === 'semua' ? ' is-active' : '' ?>"
                    data-filter="<?= e($key) ?>">
                <?= e($label) ?>
            </button>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Daftar notifikasi -->
    <div class="card notif-list" style="margin-top:16px" id="notif-list">
        <?php if (empty($notifikasi)): ?>
        <div class="notif-empty" style="padding:40px;text-align:center;color:var(--clr-muted)">
            <?= a_ikon('bell-off') ?>
            <p style="margin-top:8px">Tidak ada notifikasi saat ini.</p>
        </div>
        <?php else: foreach ($notifikasi as $n):
            $j = $konfJenis[$n['jenis']] ?? ['label' => $n['jenis'], 'tone' => 'blue', 'ikon' => 'bell'];
        ?>
        <div class="notif-item<?= $n['baru'] ? ' is-unread' : '' ?>"
             data-jenis="<?= e($n['jenis']) ?>"
             data-baru="<?= $n['baru'] ? '1' : '0' ?>">
            <span class="icon-box tone-<?= $j['tone'] ?>">
                <?= a_ikon($j['ikon']) ?>
            </span>
            <div class="notif-body">
                <p class="notif-text"><?= e($n['judul']) ?></p>
                <p class="notif-detail"><?= e($n['detail']) ?></p>
                <p class="notif-time">
                    <?= a_ikon('clock') ?>
                    <?= tgl_indo($n['waktu'], true) ?>
                </p>
            </div>
            <div class="notif-meta">
                <span class="badge badge-<?= $j['tone'] === 'amber' ? 'warning' : ($j['tone'] === 'red' ? 'danger' : ($j['tone'] === 'green' ? 'success' : 'info')) ?>">
                    <span class="badge-dot"></span>
                    <span class="badge-label"><?= e($j['label']) ?></span>
                </span>
                <?php if ($n['baru']): ?>
                <span class="notif-unread-dot" aria-label="Belum dibaca"></span>
                <?php endif; ?>
            </div>
            <a href="<?= e($n['link']) ?>" class="btn btn-secondary btn-sm notif-aksi">Lihat</a>
        </div>
        <?php endforeach; endif; ?>

        <div class="notif-empty" id="notif-kosong" hidden style="padding:32px;text-align:center;color:var(--clr-muted)">
            <?= a_ikon('search') ?>
            <p style="margin-top:8px">Tidak ada notifikasi pada kategori ini.</p>
        </div>
    </div>
    <p class="table-note" style="margin-top:12px">
        Notifikasi muncul otomatis dari data terbaru. Klik <strong>Lihat</strong> untuk membuka detail.
    </p>
</div>

<script>
(function () {
    const filter  = document.getElementById('notif-filter');
    const list    = document.getElementById('notif-list');
    const kosong  = document.getElementById('notif-kosong');
    const items   = Array.from(list.querySelectorAll('.notif-item'));

    filter.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-filter]');
        if (!btn) return;

        filter.querySelectorAll('.chip').forEach(c => c.classList.remove('is-active'));
        btn.classList.add('is-active');

        const val = btn.dataset.filter;
        let tampil = 0;
        items.forEach(function (item) {
            const cocok = val === 'semua'
                || (val === 'baru' && item.dataset.baru === '1')
                || item.dataset.jenis === val;
            item.style.display = cocok ? '' : 'none';
            if (cocok) tampil++;
        });
        kosong.hidden = tampil > 0;
    });
})();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
