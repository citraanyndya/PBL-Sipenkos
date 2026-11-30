<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/notifikasi.php';

// Penghuni memakai halaman notifikasi bertema penghuni; halaman ini khusus admin.
if (($_SESSION['role'] ?? '') === 'penghuni') {
    require_once __DIR__ . '/../includes/fe.php';
    redirect(fe_penghuni_aktif($pdo) ? '../penghuni/notifikasi.php' : '../calon-penghuni/notifikasi.php');
}
wajib_role('pengelola');
$judul_halaman = "Notifikasi";

$daftar = ambil_notifikasi($pdo, 'pengelola', (int) $_SESSION['user_id']);
// [label badge, warna badge, warna ikon, ikon]
$jenis = [
    'reservasi' => ['Reservasi', 'info', 'blue', 'calendar-check'],
    'pembayaran' => ['Pembayaran', 'warning', 'amber', 'credit-card'],
    'kerusakan' => ['Kerusakan', 'danger', 'red', 'wrench'],
];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1 class="page-title">Notifikasi</h1>
        <p class="page-subtitle">Riwayat pemberitahuan aktivitas dan pengajuan terbaru dari penghuni</p>
    </div>
    <?php if (jumlah_notifikasi_baru($daftar) > 0): ?>
    <div class="page-actions">
        <form method="post" action="proses_baca.php"><?= csrf_field() ?><button type="submit" class="btn btn-secondary btn-sm">Tandai Semua Dibaca</button></form>
    </div>
    <?php endif; ?>
</div>
<div class="card notif-list">
    <?php if (empty($daftar)): ?><div class="notif-empty">Belum ada notifikasi.</div><?php endif; ?>
    <?php foreach ($daftar as $n): $j = $jenis[$n['jenis']] ?? ['Info', 'neutral', 'gray', 'bell']; ?>
    <a class="notif-item notif-link<?= $n['baru'] ? ' is-unread' : '' ?>" href="<?= e($base . $n['link']) ?>">
        <span class="icon-box tone-<?= $j[2] ?>"><?= a_ikon($j[3]) ?></span>
        <div class="notif-body">
            <p class="notif-text"><?= e($n['judul']) ?><?= $n['detail'] !== '' ? ' — ' . e($n['detail']) : '' ?></p>
            <p class="notif-time"><?= a_ikon('clock') ?><?= tgl_indo($n['waktu'], true) ?></p>
        </div>
        <span class="badge badge-<?= $j[1] ?>"><span class="badge-dot"></span><span class="badge-label"><?= e($j[0]) ?></span></span>
        <span class="notif-unread-dot" aria-label="<?= $n['baru'] ? 'Belum dibaca' : 'Sudah dibaca' ?>"></span>
    </a>
    <?php endforeach; ?>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
