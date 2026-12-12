<?php
$base = '../';
require_once __DIR__ . '/../includes/auth.php';
wajib_role('penghuni');
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/fe.php';

$u = (int) $_SESSION['user_id'];
$id = input_int($_GET, 'id');
$sql = "SELECT p.*, k.nomor_kamar, k.kelas_kamar, k.foto_kamar, c.nama_cabang, c.alamat AS alamat_cabang, " . sql_selesai('p') . " AS tgl_selesai FROM pemesanan p JOIN kamar k ON k.id_kamar = p.id_kamar JOIN cabang c ON c.id_cabang = k.id_cabang WHERE p.id_penghuni = :u";
if ($id) {
    $st = $pdo->prepare($sql . ' AND p.id_pemesanan = :id');
    $st->execute(['u' => $u, 'id' => $id]);
} else {
    $st = $pdo->prepare($sql . ' ORDER BY p.id_pemesanan DESC LIMIT 1');
    $st->execute(['u' => $u]);
}
$p = $st->fetch();
fe_awal_calon($pdo, 'Status Reservasi', ['status-reservasi'], 'kamar');
if (!$p): ?>
<main class="section-halaman"><div class="container">
  <?php fe_flash(); ?>
  <div class="section-header"><h1 class="judul-section">Status Reservasi &amp; Pembayaran</h1><p class="deskripsi">Kamu belum memiliki reservasi.</p></div>
  <a href="daftar-kamar.php" class="btn btn-primary">Lihat Daftar Kamar</a>
</div></main>
<?php fe_akhir_calon(); exit; endif;

$pb = $pdo->prepare("SELECT * FROM pembayaran WHERE id_pemesanan = :id ORDER BY id_pembayaran");
$pb->execute(['id' => $p['id_pemesanan']]);
$bayar = $pb->fetchAll();
$terakhir = $bayar ? end($bayar) : null;
$menunggu = $terakhir && $terakhir['status_bayar'] === 'menunggu';
$st = $p['status_pesanan'];
$aktifSewa = fe_penghuni_aktif($pdo);
$alertKtp = fe_alert_ktp($pdo, 'data-diri.php');   // data diri diverifikasi terpisah & tidak menahan pemesanan

// Banner & langkah sesuai keadaan (alur sama dengan desain tim: menunggu / diterima / ditolak)
if ($st === 'diterima') {
    $b = ['diterima', '✓', 'Diterima', 'Pembayaran kamu sudah diverifikasi. Kamar ' . $p['nomor_kamar'] . ' siap ditempati mulai ' . tgl_indo($p['tgl_mulai']) . '. Tunjukkan bukti booking saat serah terima kunci.',
          $aktifSewa ? ['Masuk ke Dashboard Penghuni', '../penghuni/dashboard.php'] : null];
    $langkah = ['completed', '✓', 'Verifikasi Selesai'];
} elseif ($st === 'ditolak' || $st === 'kedaluwarsa') {
    $alasan = $terakhir['alasan_penolakan'] ?? '';
    $b = ['ditolak', '✕', $st === 'ditolak' ? 'Ditolak' : 'Kedaluwarsa',
          $st === 'ditolak' ? ('Reservasi ditolak' . ($alasan ? ': ' . $alasan : '.')) : 'Batas waktu pembayaran terlewat sehingga kamar dilepas. Silakan reservasi ulang.', ['Reservasi Ulang', 'daftar-kamar.php']];
    $langkah = ['gagal', '✕', $st === 'ditolak' ? 'Verifikasi Ditolak' : 'Kedaluwarsa'];
} elseif ($menunggu) {
    $b = ['menunggu', '◷', 'Menunggu Verifikasi', 'Pemilik kos sedang memeriksa bukti pembayaran kamu. Hasilnya dikirim lewat notifikasi.', ['Lihat Bukti Pembayaran', '#bukti']];
    $langkah = ['active', '3', 'Menunggu Verifikasi'];
} elseif ($terakhir && $terakhir['status_bayar'] === 'ditolak') {
    $b = ['ditolak', '✕', 'Pembayaran Ditolak', 'Bukti pembayaran ditolak: ' . ($terakhir['alasan_penolakan'] ?: 'tidak dapat diverifikasi') . '. Kamar masih ditahan sampai ' . tgl_indo($p['batas_hold'], true) . ', unggah ulang bukti.', ['Unggah Ulang Bukti', 'pembayaran.php?id=' . $p['id_pemesanan']]];
    $langkah = ['active', '3', 'Menunggu Bukti Baru'];
} else {
    $b = ['menunggu', '◷', 'Menunggu Pembayaran', 'Kamar ditahan sampai ' . tgl_indo($p['batas_hold'], true) . '. Selesaikan pembayaran agar reservasi diproses.', ['Bayar Sekarang', 'pembayaran.php?id=' . $p['id_pemesanan']]];
    $langkah = ['', '3', 'Menunggu Verifikasi'];
}
$stepBayar = $bayar || $st === 'diterima' ? 'completed' : 'active';
$stepBayarNo = $stepBayar === 'completed' ? '✓' : '2';
?>
<main class="section-halaman">
  <div class="container">
    <?php fe_flash(); ?>
    <a href="beranda.php" class="back-link">← Kembali ke Beranda</a>
    <div class="section-header">
      <h1 class="judul-section">Status Reservasi &amp; Pembayaran</h1>
      <p class="deskripsi">Pantau proses reservasi dan pembayaran kamu</p>
    </div>
    <div class="alur-card" aria-label="Tahapan reservasi">
      <div class="alur-sewa completed"><span class="nomor">✓</span><span class="alur-label">Formulir Reservasi</span></div><span class="step-arrow">→</span>
      <div class="alur-sewa <?= $stepBayar ?>"><span class="nomor"><?= $stepBayarNo ?></span><span class="alur-label">Pembayaran</span></div><span class="step-arrow">→</span>
      <div class="alur-sewa <?= $langkah[0] ?>"><span class="nomor"><?= e($langkah[1]) ?></span><span class="alur-label"><?= e($langkah[2]) ?></span></div>
    </div>
    <?php if ($alertKtp): ?><div class="alert-ktp alert-ktp--<?= e($alertKtp[0]) ?>" role="status"><strong><?= e($alertKtp[1]) ?>.</strong> <?= e($alertKtp[2]) ?> <a href="<?= e($alertKtp[3]) ?>"><?= e($alertKtp[4]) ?></a></div><?php endif; ?>
    <section class="status-banner status-banner--<?= $b[0] === 'ditolak' ? 'ditolak' : $b[0] ?>" aria-live="polite">
      <span class="status-ikon" aria-hidden="true"><?= $b[1] ?></span>
      <div class="status-isi"><span class="status-pill"><?= e($b[2]) ?></span><p><?= e($b[3]) ?></p></div>
      <?php if ($b[4]): ?>
        <?php if ($b[4][1] === '#bukti'): ?><button type="button" class="btn btn-outline" id="btnLihatBukti"><?= e($b[4][0]) ?></button>
        <?php else: ?><a href="<?= e($b[4][1]) ?>" class="btn btn-outline"><?= e($b[4][0]) ?></a><?php endif; ?>
      <?php endif; ?>
    </section>
    <?php if (!in_array($st, ['ditolak', 'kedaluwarsa'], true)): ?>
    <div class="status-bukti-booking"><a href="bukti-booking.php?id=<?= (int) $p['id_pemesanan'] ?>" class="btn btn-primary">Lihat Bukti Booking · <?= e($p['kode_booking']) ?></a></div>
    <?php endif; ?>
    <div class="grid-dua-kolom grid-dua-kolom--sama">
      <section class="card-box">
        <h2 class="judul-box">Ringkasan Reservasi</h2>
        <div class="foto-kamar"><img src="<?= e(fe_foto_kamar($p['foto_kamar'], $p['kelas_kamar'])) ?>" alt="Foto kamar"></div>
        <div class="rincian-list">
          <div class="rincian-item"><span>Lokasi</span><span><?= e(nama_kos($p['nama_cabang'])) ?></span></div>
          <div class="rincian-item"><span>Kamar</span><span><?= e($p['kelas_kamar']) ?> · No. <?= e($p['nomor_kamar']) ?></span></div>
          <div class="rincian-item"><span>Durasi</span><span><?= (int) $p['durasi_bulan'] ?> bulan</span></div>
          <div class="rincian-item"><span>Mulai</span><span><?= e(tgl_indo($p['tgl_mulai'])) ?></span></div>
          <div class="rincian-item"><span>Berakhir</span><span><?= e(tgl_indo($p['tgl_selesai'])) ?></span></div>
        </div>
        <div class="total-box"><span><?= $st === 'diterima' ? 'Dibayar' : 'Total Tagihan' ?></span><strong><?= e(rupiah($p['total_tagihan'])) ?></strong></div>
      </section>
      <section class="card-box">
        <h2 class="judul-box">Alur Reservasi</h2>
        <ol class="timeline">
          <li class="timeline-item selesai"><span class="timeline-marker">✓</span><div class="timeline-konten"><strong>Reservasi dikirim</strong><p><?= e(tgl_indo($p['tgl_pemesanan'], true)) ?></p></div></li>
          <?php if (!$bayar): ?>
            <li class="timeline-item <?= in_array($st, ['ditolak', 'kedaluwarsa'], true) ? 'ditolak' : 'aktif' ?>"><span class="timeline-marker">◷</span><div class="timeline-konten"><strong>Menunggu bukti pembayaran</strong><p><?= $p['batas_hold'] ? 'Batas ' . e(tgl_indo($p['batas_hold'], true)) : '-' ?></p></div></li>
          <?php endif; ?>
          <?php foreach ($bayar as $x): $ok = $x['status_bayar']; ?>
            <li class="timeline-item <?= $ok === 'ditolak' ? 'ditolak' : 'selesai' ?>"><span class="timeline-marker"><?= $ok === 'ditolak' ? '✕' : '✓' ?></span><div class="timeline-konten"><strong>Bukti pembayaran diunggah</strong><p><?= e(tgl_indo($x['tgl_bayar'], true)) ?><?= $ok === 'ditolak' ? ' · ditolak' : ($ok === 'diterima' ? ' · terverifikasi' : '') ?></p><?php if ($ok === 'ditolak' && $x['alasan_penolakan']): ?><p class="timeline-catatan"><?= e($x['alasan_penolakan']) ?></p><?php endif; ?></div></li>
          <?php endforeach; ?>
          <li class="timeline-item <?= $menunggu ? 'aktif' : ($st === 'diterima' ? 'selesai' : 'menunggu') ?>"><span class="timeline-marker"><?= $st === 'diterima' ? '✓' : ($menunggu ? '◷' : '●') ?></span><div class="timeline-konten"><strong>Verifikasi pembayaran oleh pemilik</strong><p><?= $menunggu ? 'Sedang diproses' : ($st === 'diterima' ? 'Selesai' : 'Menunggu langkah sebelumnya') ?></p></div></li>
          <li class="timeline-item <?= $st === 'diterima' ? 'selesai' : (in_array($st, ['ditolak', 'kedaluwarsa'], true) ? 'ditolak' : 'menunggu') ?>"><span class="timeline-marker"><?= $st === 'diterima' ? '✓' : (in_array($st, ['ditolak', 'kedaluwarsa'], true) ? '✕' : '●') ?></span><div class="timeline-konten"><strong><?= $st === 'ditolak' ? 'Reservasi ditolak' : ($st === 'kedaluwarsa' ? 'Reservasi kedaluwarsa' : 'Reservasi diterima') ?></strong><p><?= $st === 'diterima' ? 'Kamar siap ditempati sesuai tanggal mulai sewa' : 'Menunggu langkah sebelumnya' ?></p></div></li>
        </ol>
      </section>
    </div>
  </div>
</main>
<?php if ($terakhir): ?>
<dialog class="dialog-bukti" id="dialogBukti">
  <h2 class="judul-box">Bukti Pembayaran</h2>
  <img class="dialog-bukti-gambar" src="<?= e(url_berkas('bukti', $terakhir['bukti_transfer'])) ?>" alt="Bukti pembayaran">
  <p class="pesan-memuat">Diunggah <?= e(tgl_indo($terakhir['tgl_bayar'], true)) ?></p>
  <button type="button" class="btn btn-outline btn-full" id="tutupBukti">Tutup</button>
</dialog>
<?php endif; ?>
<?php fe_akhir_calon(['calon-penghuni/status-reservasi']); ?>
