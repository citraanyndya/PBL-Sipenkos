<?php
$base = '../';
require_once __DIR__ . '/../includes/auth.php';
wajib_role('penghuni');
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/fe.php';
require_once __DIR__ . '/../includes/pemesanan.php';
require_once __DIR__ . '/../includes/fe_bayar.php';
$app = require __DIR__ . '/../includes/config.php';

$id = input_int($_GET, 'id') ?? 0;
$st = $pdo->prepare("SELECT p.*, k.nomor_kamar, k.kelas_kamar FROM pemesanan p JOIN kamar k ON k.id_kamar = p.id_kamar WHERE p.id_pemesanan = :id AND p.id_penghuni = :u");
$st->execute(['id' => $id, 'u' => $_SESSION['user_id']]);
$p = $st->fetch();
if (!$p) { set_flash('error', 'Reservasi tidak ditemukan.'); redirect('beranda.php'); }
$terbayar = total_terbayar($pdo, $id);
$sisa = max($p['total_tagihan'] - $terbayar, 0);
$pelunasan = $p['status_pesanan'] === 'diterima';
if (!in_array($p['status_pesanan'], ['menunggu_verifikasi', 'diterima'], true) || ($pelunasan && $sisa <= 0)) {
    set_flash($pelunasan ? 'sukses' : 'error', $pelunasan ? 'Tagihan ini sudah lunas.' : 'Reservasi ini tidak lagi menerima pembayaran.');
    redirect($pelunasan ? '../penghuni/tagihan.php' : 'status-reservasi.php?id=' . $id);
}
$c = $pdo->prepare("SELECT 1 FROM pembayaran WHERE id_pemesanan = :id AND status_bayar = 'menunggu'");
$c->execute(['id' => $id]);
if ($c->fetch()) { set_flash('info', 'Pembayaran sebelumnya masih menunggu verifikasi pemilik.'); redirect($pelunasan ? '../penghuni/tagihan.php' : 'status-reservasi.php?id=' . $id); }
$d = $pdo->prepare("SELECT alasan_penolakan FROM pembayaran WHERE id_pemesanan = :id AND status_bayar = 'ditolak' ORDER BY id_pembayaran DESC LIMIT 1");
$d->execute(['id' => $id]);
$alasan = $d->fetchColumn();
fe_awal_calon($pdo, 'Pembayaran', ['pembayaran'], 'kamar');
?>
<main class="section-halaman">
  <div class="container">
    <?php fe_flash(); ?>
    <a href="<?= $pelunasan ? '../penghuni/tagihan.php' : 'status-reservasi.php?id=' . $id ?>" class="back-link">← Kembali</a>
    <div class="section-header">
      <h1 class="judul-section">Pembayaran Sewa Kamar</h1>
      <p class="deskripsi">Selesaikan pembayaran untuk melanjutkan proses reservasi kamar.</p>
    </div>
    <div class="alur-card">
      <div class="alur-sewa completed"><span class="nomor">✓</span><span class="alur-label">Formulir Reservasi</span></div><span class="step-arrow">→</span>
      <div class="alur-sewa active"><span class="nomor">2</span><span class="alur-label">Pembayaran</span></div><span class="step-arrow">→</span>
      <div class="alur-sewa"><span class="nomor">3</span><span class="alur-label">Menunggu Verifikasi</span></div>
    </div>
    <?php if ($alasan): ?><div class="flash flash-error"><strong>Bukti sebelumnya ditolak:</strong> <?= e($alasan) ?> Silakan kirim ulang.</div><?php endif; ?>
    <?php if ($p['batas_hold'] && !$pelunasan): ?><div class="flash flash-info">⏳ Kamar <?= e($p['nomor_kamar']) ?> ditahan sampai <strong><?= e(tgl_indo($p['batas_hold'], true)) ?></strong>. Lewat batas itu, reservasi dibatalkan otomatis.</div><?php endif; ?>
    <section class="grid-shell" aria-label="Rincian dan formulir pembayaran">
      <div class="grid-dua-kolom grid-dua-kolom--kanan-sempit">
        <div class="card-box rincian-pembayaran-box">
          <h2 class="judul-box">Rincian Pembayaran</h2>
          <div class="rincian-list" id="paymentSummary">
            <div class="rincian-item"><span>Tipe kamar</span><span><?= e($p['kelas_kamar']) ?></span></div>
            <div class="rincian-item"><span>Nomor kamar</span><span><?= e($p['nomor_kamar']) ?></span></div>
            <div class="rincian-item"><span>Tanggal mulai</span><span><?= e(tgl_indo($p['tgl_mulai'])) ?></span></div>
            <div class="rincian-item"><span>Durasi sewa</span><span><?= (int) $p['durasi_bulan'] ?> bulan</span></div>
            <div class="rincian-item bold-item"><span>Total harga sewa</span><span><?= e(rupiah($p['total_tagihan'])) ?></span></div>
            <?php if ($terbayar > 0): ?>
            <div class="rincian-item"><span>Sudah dibayar (terverifikasi)</span><span><?= e(rupiah($terbayar)) ?></span></div>
            <div class="rincian-item bold-item"><span>Sisa tagihan</span><span><?= e(rupiah($sisa)) ?></span></div>
            <?php endif; ?>
          </div>
        </div>
        <div class="card-box upload-pembayaran-box">
          <h2 class="judul-box"><?= $pelunasan ? 'Pelunasan Tagihan' : 'Bayar &amp; Unggah Bukti' ?></h2>
          <?php fe_form_bayar($p, $terbayar, $pelunasan ? 'tagihan' : 'reservasi', $app); ?>
        </div>
      </div>
    </section>
  </div>
</main>
<?php fe_akhir_calon(['bayar']); ?>
