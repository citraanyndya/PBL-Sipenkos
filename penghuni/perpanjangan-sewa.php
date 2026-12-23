<?php
$base = '../';
require_once __DIR__ . '/../includes/auth.php';
wajib_role('penghuni');
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/fe.php';
$sewa = fe_wajib_aktif($pdo);
$berjalan = fe_pemesanan_berjalan($pdo);
$tglBukaPerpanjang = (new DateTimeImmutable($sewa['selesai']))->modify('-1 month')->format('Y-m-d');
$sudahBulanTerakhir = date('Y-m-d') >= $tglBukaPerpanjang;
$fmtTglLengkap = static function (string $tgl): string {
    $t = strtotime($tgl);
    if ($t === false) {
        return $tgl;
    }
    return (int) date('j', $t) . ' ' . (BULAN_INDO[(int) date('n', $t)] ?? date('M', $t)) . ' ' . date('Y', $t);
};
fe_awal_penghuni($pdo, 'Perpanjangan Sewa', ['perpanjangan-sewa'], 'perpanjangan');
?>
  <div class="perpanjangan-heading"><h1>Perpanjangan Sewa</h1><p>Pilih durasi untuk memperpanjang masa sewa kamu</p></div>
  <?php if ($berjalan): ?>
    <div class="info-pengajuan info-pengajuan--menunggu_verifikasi" role="status">
      <p>Kamu masih memiliki pengajuan yang belum selesai (<?= $berjalan['menunggu'] > 0 ? 'sedang diverifikasi' : 'menunggu bukti pembayaran' ?>).</p>
      <a href="status-perpanjangan-sewa.php?id=<?= (int) $berjalan['id_pemesanan'] ?>" class="btn-outline">Lihat Status Pengajuan</a>
    </div>
  <?php elseif (!$sudahBulanTerakhir): ?>
    <div class="card-box form-perpanjangan notice-bulan-terakhir" role="status">
      <div class="info-sewa">
        <p class="label-kecil">Informasi Kamar &amp; Sewa Saat Ini</p>
        <h2><?= e($sewa['kelas_kamar']) ?> · No. <?= e($sewa['nomor_kamar']) ?></h2>
        <p class="info-periode">Masa sewa aktif: <strong><?= e($fmtTglLengkap($sewa['mulai'])) ?> &ndash; <?= e($fmtTglLengkap($sewa['selesai'])) ?></strong></p>
      </div>
      <div class="notice-bulan-body">
        <span class="notice-bulan-badge">Belum Memasuki Bulan Terakhir</span>
        <h3>Perpanjangan sewa dibuka mulai <?= e($fmtTglLengkap($tglBukaPerpanjang)) ?></h3>
        <p>Fitur pengajuan perpanjangan sewa baru dapat diakses ketika masa sewa kamu sudah memasuki bulan terakhir (1 bulan sebelum tanggal berakhir).</p>
        <div class="notice-bulan-actions">
          <a href="dashboard.php" class="btn-outline">Kembali ke Dashboard</a>
        </div>
      </div>
    </div>
  <?php else: ?>
  <form class="card-box form-perpanjangan" id="formPerpanjangan" action="../reservasi/proses_perpanjang.php" method="post" data-mulai="<?= e($sewa['selesai']) ?>" data-harga="<?= (int) $sewa['harga_sewa'] ?>" data-nama="<?= e($sewa['kelas_kamar']) ?> · No. <?= e($sewa['nomor_kamar']) ?>">
    <?= csrf_field() ?>
    <div class="info-sewa">
      <p class="label-kecil">Informasi Kamar &amp; Sewa Saat Ini</p>
      <h2 id="infoKamar"><?= e($sewa['kelas_kamar']) ?> · No. <?= e($sewa['nomor_kamar']) ?></h2>
      <p class="info-periode" id="infoPeriode">Masa sewa saat ini <?= e(tgl_indo($sewa['mulai'])) ?> – <?= e(tgl_indo($sewa['selesai'])) ?></p>
    </div>
    <input type="hidden" name="harga_tampil[<?= e($sewa['kelas_kamar']) ?>]" value="<?= (int) $sewa['harga_sewa'] ?>">
    <p class="catatan">Perpanjangan berlaku untuk kamar yang sama: <?= e($sewa['kelas_kamar']) ?> · No. <?= e($sewa['nomor_kamar']) ?> (<?= e(rupiah($sewa['harga_sewa'])) ?>/bulan). Ingin pindah kamar? Selesaikan masa sewa saat ini terlebih dahulu, lalu hubungi pengelola kos untuk reservasi baru.</p>
    <fieldset class="grup-pilihan">
      <legend>Pilih Durasi Perpanjangan</legend>
      <div class="pilihan pilihan-3">
        <?php foreach (DURASI_SEWA as $n => $lbl): ?><label class="opsi"><input type="radio" name="durasi_bulan" value="<?= $n ?>"<?= $n === 6 ? ' checked' : '' ?>><span><?= e($lbl) ?></span></label><?php endforeach; ?>
      </div>
    </fieldset>
    <p class="catatan">Harga di atas adalah tarif yang berlaku saat ini dan akan dikunci untuk masa perpanjangan ini; perubahan tarif berikutnya tidak memengaruhi pengajuanmu.</p>
    <p class="catatan">Pembayaran dipilih setelah pengajuan: bayar penuh atau DP, via transfer atau tunai (foto kwitansi).</p>
    <ul class="ringkasan" aria-live="polite">
      <li><span>Kamar: <b id="ringKamar">-</b></span></li>
      <li><span>Masa sewa baru: <b id="ringMasa">-</b></span></li>
      <li><span>Tagihan <b id="ringTotal">-</b></span></li>
    </ul>
    <div class="aksi-form"><button type="submit" class="btn-utama">Ajukan Perpanjangan</button></div>
  </form>
  <?php endif; ?>
<?php fe_akhir_penghuni(['penghuni/perpanjangan-sewa']); ?>
