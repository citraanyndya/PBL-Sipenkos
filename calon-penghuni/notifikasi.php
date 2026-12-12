<?php
$base = '../';
require_once __DIR__ . '/../includes/auth.php';
wajib_role('penghuni');
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/fe.php';
$notif = ambil_notifikasi($pdo, 'penghuni', (int) $_SESSION['user_id']);
fe_awal_calon($pdo, 'Notifikasi', ['notifikasi']);
?>
<main class="container notifikasi-page">
  <?php fe_flash(); ?>
  <div class="notifikasi-heading">
    <div><p class="eyebrow">PEMBERITAHUAN</p><h1>Notifikasi</h1></div>
    <form action="../notifikasi/proses_baca.php" method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="kembali" value="calon"><button class="btn btn-outline btn-sm" type="submit">Tandai semua dibaca</button></form>
  </div>
  <div class="daftar-notifikasi" id="daftarNotifikasi" aria-live="polite">
    <?php foreach ($notif as $n): $ditolak = in_array($n['jenis'], ['ditolak'], true); ?>
      <div class="notif-item notif-item--halaman <?= $ditolak ? 'ditolak' : 'diterima' ?><?= $n['baru'] ? ' belum-dibaca' : '' ?>">
        <span class="notif-ikon"><?= $ditolak ? '✕' : '✓' ?></span>
        <div class="notif-isi"><strong><?= e($n['judul']) ?></strong><p><?= e($n['detail']) ?></p><small class="catatan"><?= e(tgl_indo($n['waktu'], true)) ?></small></div>
        <?php if (!empty($n['link'])): ?><a class="btn btn-outline btn-sm" href="../<?= e($n['link']) ?>">Lihat</a><?php endif; ?>
      </div>
    <?php endforeach; ?>
    <?php if (!$notif): ?><p class="pesan-memuat">Belum ada notifikasi.</p><?php endif; ?>
  </div>
</main>
<?php fe_akhir_calon(); ?>
