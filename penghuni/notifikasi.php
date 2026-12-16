<?php
$base = '../';
require_once __DIR__ . '/../includes/auth.php';
wajib_role('penghuni');
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/fe.php';

// Tandai semua dibaca
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tandai_semua'])) {
    csrf_verify();
    $_SESSION['notif_dibaca'] = time();
    set_flash('sukses', 'Semua notifikasi telah ditandai sebagai dibaca.');
    redirect('notifikasi.php');
}

$notifikasi = ambil_notifikasi($pdo, 'penghuni', (int) $_SESSION['user_id']);
$jumlahBaru = jumlah_notifikasi_baru($notifikasi);

$konfJenis = [
    'sukses'    => ['label' => 'Sukses',     'warna' => '#15803d', 'bg' => '#dcfce7', 'ikon' => '✅'],
    'ditolak'   => ['label' => 'Ditolak',    'warna' => '#b91c1c', 'bg' => '#fee2e2', 'ikon' => '❌'],
    'pengingat' => ['label' => 'Pengingat',  'warna' => '#b45309', 'bg' => '#fef3c7', 'ikon' => '⏰'],
    'tagihan'   => ['label' => 'Tagihan',    'warna' => '#b45309', 'bg' => '#fef3c7', 'ikon' => '💳'],
    'kerusakan' => ['label' => 'Kerusakan',  'warna' => '#1d4ed8', 'bg' => '#dbeafe', 'ikon' => '🔧'],
];

// Hitung per jenis
$hitung = ['semua' => count($notifikasi), 'baru' => $jumlahBaru];
foreach ($notifikasi as $n) {
    $hitung[$n['jenis']] = ($hitung[$n['jenis']] ?? 0) + 1;
}

fe_awal_penghuni($pdo, 'Notifikasi', ['dashboard'], 'notifikasi');
?>
<div class="page-header-blok">
    <div>
        <h1 class="page-judul">Notifikasi</h1>
        <p class="page-sub">Pembaruan reservasi, tagihan, laporan, dan pengingat penting</p>
    </div>
    <?php if ($jumlahBaru > 0): ?>
    <form method="post" action="notifikasi.php">
        <?= csrf_field() ?>
        <button type="submit" name="tandai_semua" value="1" class="btn-aksi-sekunder">
            ✓✓ Tandai Semua Dibaca
        </button>
    </form>
    <?php endif; ?>
</div>

<?php fe_flash(); ?>

<?php if ($jumlahBaru > 0): ?>
<div class="banner-notif-baru">
    🔔 <strong><?= (int) $jumlahBaru ?> notifikasi belum dibaca</strong>
</div>
<?php endif; ?>

<!-- Filter chip -->
<div class="chip-filter" id="chipFilter">
    <button type="button" class="chip aktif" data-filter="semua">Semua (<?= (int) $hitung['semua'] ?>)</button>
    <?php if ($jumlahBaru > 0): ?>
    <button type="button" class="chip" data-filter="baru">Belum Dibaca (<?= (int) $jumlahBaru ?>)</button>
    <?php endif; ?>
    <?php foreach ($konfJenis as $k => $j): if (($hitung[$k] ?? 0) === 0) continue; ?>
    <button type="button" class="chip" data-filter="<?= e($k) ?>"><?= e($j['label']) ?> (<?= (int) $hitung[$k] ?>)</button>
    <?php endforeach; ?>
</div>

<!-- Daftar notifikasi -->
<div class="notif-list-box" id="notifList">
    <?php if (empty($notifikasi)): ?>
    <div class="notif-kosong">
        <div class="notif-kosong-ikon">🔔</div>
        <p>Tidak ada notifikasi saat ini.</p>
    </div>
    <?php else: foreach ($notifikasi as $n):
        $j = $konfJenis[$n['jenis']] ?? ['label' => $n['jenis'], 'warna' => '#64748b', 'bg' => '#f1f5f9', 'ikon' => 'ℹ️'];
        $linkFull = '../' . ltrim($n['link'], '/');
    ?>
    <div class="notif-item<?= $n['baru'] ? ' notif-baru' : '' ?>"
         data-jenis="<?= e($n['jenis']) ?>"
         data-baru="<?= $n['baru'] ? '1' : '0' ?>">
        <div class="notif-ikon-box" style="background:<?= e($j['bg']) ?>;color:<?= e($j['warna']) ?>">
            <?= $j['ikon'] ?>
        </div>
        <div class="notif-isi">
            <p class="notif-judul"><?= e($n['judul']) ?></p>
            <?php if ($n['detail']): ?>
            <p class="notif-detail"><?= e($n['detail']) ?></p>
            <?php endif; ?>
            <p class="notif-waktu">🕐 <?= tgl_indo($n['waktu'], true) ?></p>
        </div>
        <div class="notif-kanan">
            <span class="notif-badge" style="background:<?= e($j['bg']) ?>;color:<?= e($j['warna']) ?>"><?= e($j['label']) ?></span>
            <?php if ($n['baru']): ?>
            <span class="notif-titik-merah" title="Belum dibaca"></span>
            <?php endif; ?>
            <a href="<?= e($linkFull) ?>" class="btn-lihat">Lihat</a>
        </div>
    </div>
    <?php endforeach; endif; ?>
    <div class="notif-kosong" id="notifFilterKosong" hidden>
        <div class="notif-kosong-ikon">🔍</div>
        <p>Tidak ada notifikasi pada kategori ini.</p>
    </div>
</div>
<p class="notif-catatan">Notifikasi muncul otomatis dari aktivitas terbaru akun kamu.</p>

<style>
.page-header-blok {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}
.page-judul {
    font-size: 22px;
    font-weight: 700;
    color: var(--text-dark);
    letter-spacing: -0.5px;
}
.page-sub {
    margin-top: 2px;
    font-size: 13px;
    color: var(--text-muted);
}
.btn-aksi-sekunder {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 16px;
    font-size: 13px;
    font-weight: 500;
    color: var(--primary-blue);
    background: #e8f1ff;
    border: 1px solid #bfdbfe;
    border-radius: 8px;
    cursor: pointer;
    white-space: nowrap;
}
.btn-aksi-sekunder:hover { background: #dbeafe; }
.banner-notif-baru {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 12px 16px;
    margin-bottom: 16px;
    font-size: 14px;
    background: #fef3c7;
    border: 1px solid #fcd34d;
    border-radius: 10px;
    color: #92400e;
}
.chip-filter {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 16px;
}
.chip {
    padding: 6px 14px;
    font-size: 13px;
    font-weight: 500;
    color: var(--text-muted);
    background: var(--bg-white);
    border: 1px solid var(--border-color);
    border-radius: 20px;
    cursor: pointer;
    transition: .15s;
}
.chip:hover { background: #f1f5fb; }
.chip.aktif {
    color: var(--primary-blue);
    background: #e8f1ff;
    border-color: #bfdbfe;
    font-weight: 600;
}
.notif-list-box {
    background: var(--bg-white);
    border: 1px solid var(--border-color);
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 1px 3px #15233b08;
}
.notif-item {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 16px 18px;
    border-bottom: 1px solid var(--border-color);
    transition: background .15s;
}
.notif-item:last-child { border-bottom: none; }
.notif-item:hover { background: #f8fafc; }
.notif-item.notif-baru { background: #f0f6ff; }
.notif-item.notif-baru:hover { background: #e8f2fd; }
.notif-ikon-box {
    flex-shrink: 0;
    display: grid;
    place-items: center;
    width: 42px;
    height: 42px;
    font-size: 18px;
    border-radius: 10px;
}
.notif-isi {
    flex: 1;
    min-width: 0;
}
.notif-judul {
    font-size: 14px;
    font-weight: 600;
    color: var(--text-dark);
    margin: 0;
}
.notif-item:not(.notif-baru) .notif-judul { font-weight: 500; }
.notif-detail {
    margin: 2px 0 0;
    font-size: 13px;
    color: var(--text-muted);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.notif-waktu {
    margin: 4px 0 0;
    font-size: 12px;
    color: #94a3b8;
}
.notif-kanan {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 6px;
    flex-shrink: 0;
}
.notif-badge {
    padding: 3px 10px;
    font-size: 11px;
    font-weight: 600;
    border-radius: 20px;
    white-space: nowrap;
}
.notif-titik-merah {
    width: 8px;
    height: 8px;
    background: #dc2626;
    border-radius: 50%;
    border: 1.5px solid #fff;
}
.btn-lihat {
    padding: 5px 12px;
    font-size: 12px;
    font-weight: 500;
    color: var(--primary-blue);
    background: #e8f1ff;
    border: 1px solid #bfdbfe;
    border-radius: 6px;
    white-space: nowrap;
}
.btn-lihat:hover { background: #dbeafe; }
.notif-kosong {
    padding: 48px 20px;
    text-align: center;
    color: var(--text-muted);
    font-size: 14px;
}
.notif-kosong-ikon { font-size: 36px; margin-bottom: 10px; }
.notif-catatan {
    margin-top: 10px;
    font-size: 12px;
    color: #94a3b8;
    text-align: center;
}
@media (max-width: 680px) {
    .notif-item { flex-wrap: wrap; gap: 10px; padding: 14px; }
    .notif-kanan { flex-direction: row; align-items: center; width: 100%; justify-content: space-between; }
    .notif-detail { white-space: normal; }
}
</style>

<script>
(function () {
    const filter = document.getElementById('chipFilter');
    const list   = document.getElementById('notifList');
    const kosong = document.getElementById('notifFilterKosong');
    const items  = Array.from(list.querySelectorAll('.notif-item'));
    filter.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-filter]');
        if (!btn) return;
        filter.querySelectorAll('.chip').forEach(c => c.classList.remove('aktif'));
        btn.classList.add('aktif');
        const val = btn.dataset.filter;
        let n = 0;
        items.forEach(function (item) {
            const tampil = val === 'semua' || (val === 'baru' && item.dataset.baru === '1') || item.dataset.jenis === val;
            item.style.display = tampil ? '' : 'none';
            if (tampil) n++;
        });
        kosong.hidden = n > 0;
    });
})();
</script>

<?php fe_akhir_penghuni(); ?>
