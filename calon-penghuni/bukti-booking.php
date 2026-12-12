<?php
// BUKTI BOOKING (invoice digital): kode booking + data pesanan + KTP penghuni. Dipakai penghuni sebagai bukti sah
// saat serah terima kunci; pemilik mencocokkannya di halaman Detail admin (cari kode booking), bukan lewat berkas manual.
$base = '../';
require_once __DIR__ . '/../includes/auth.php';
wajib_role('penghuni');
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/fe.php';
require_once __DIR__ . '/../includes/pemesanan.php';

$u = (int) $_SESSION['user_id'];
$id = input_int($_GET, 'id');
$sql = "SELECT p.*, k.nomor_kamar, k.kelas_kamar, c.nama_cabang, c.alamat AS alamat_cabang, c.kota, c.no_whatsapp,
               g.nama_lengkap, g.no_hp, g.nik, g.status_ktp, (SELECT a.id_kamar FROM pemesanan a WHERE a.id_pemesanan = p.id_pemesanan_asal) AS id_kamar_asal, " . sql_selesai('p') . " AS tgl_selesai
          FROM pemesanan p JOIN kamar k ON k.id_kamar = p.id_kamar JOIN cabang c ON c.id_cabang = k.id_cabang JOIN penghuni g ON g.id_penghuni = p.id_penghuni
         WHERE p.id_penghuni = :u";
if ($id) {
    $st = $pdo->prepare($sql . ' AND p.id_pemesanan = :id');
    $st->execute(['u' => $u, 'id' => $id]);
} else {
    $st = $pdo->prepare($sql . ' ORDER BY p.id_pemesanan DESC LIMIT 1');
    $st->execute(['u' => $u]);
}
$p = $st->fetch();
if (!$p) {
    set_flash('info', 'Bukti booking belum tersedia. Buat reservasi terlebih dahulu.');
    redirect('daftar-kamar.php');
}
$terbayar = total_terbayar($pdo, (int) $p['id_pemesanan']);
$sisa = max($p['total_tagihan'] - $terbayar, 0);
$status = $p['status_pesanan'];
if ($status === 'diterima') {
    $kelas = ['sah', 'Pembayaran terverifikasi · bukti booking SAH untuk serah terima kunci'];
} elseif (in_array($status, ['ditolak', 'kedaluwarsa'], true)) {
    $kelas = ['batal', $status === 'ditolak' ? 'Pemesanan ditolak · bukti ini tidak berlaku' : 'Pemesanan kedaluwarsa · bukti ini tidak berlaku'];
} else {
    $kelas = ['tunggu', 'Menunggu verifikasi pembayaran · belum dapat dipakai untuk serah terima kunci'];
}
$perluKunci = $status === 'diterima' && jenis_pesanan($p) !== 'perpanjangan';   // perpanjangan di kamar yang sama tidak ada serah kunci
$wa = url_whatsapp($p['no_whatsapp'], 'Halo, saya ' . $p['nama_lengkap'] . ', kode booking ' . $p['kode_booking'] . ' (' . $p['nama_cabang'] . ', Kamar ' . $p['nomor_kamar'] . '). Saya ingin serah terima kunci pada ' . tgl_indo($p['tgl_mulai']) . '.');
$alertKtp = fe_alert_ktp($pdo, 'data-diri.php');
fe_awal_calon($pdo, 'Bukti Booking', ['bukti-booking'], 'kamar');
?>
<main class="section-halaman"><div class="container bb-wrap">
  <?php fe_flash(); ?>
  <a href="status-reservasi.php?id=<?= (int) $p['id_pemesanan'] ?>" class="back-link">← Kembali ke Status Reservasi</a>
  <?php if ($alertKtp && $alertKtp[0] === 'ditolak'): ?><div class="alert-ktp alert-ktp--ditolak" role="alert"><strong><?= e($alertKtp[1]) ?>.</strong> <?= e($alertKtp[2]) ?> <a href="<?= e($alertKtp[3]) ?>"><?= e($alertKtp[4]) ?></a></div><?php endif; ?>
  <article class="bb-card" id="buktiBooking">
    <div class="bb-top">
      <div><div class="bb-brand">SIPENKOS · <?= e(nama_kos($p['nama_cabang'])) ?></div><div class="bb-sub">Bukti Pemesanan Kamar<?= $p['id_pemesanan_asal'] ? ' (Perpanjangan)' : '' ?> · dibuat <?= e(tgl_indo($p['tgl_pemesanan'], true)) ?></div></div>
      <div><div class="bb-kode-label">Kode Booking</div><div class="bb-kode"><?= e($p['kode_booking']) ?></div></div>
    </div>
    <div class="bb-status <?= $kelas[0] ?>"><?= e($kelas[1]) ?></div>
    <div class="bb-rows">
      <div><span>Nama penghuni</span><span><?= e($p['nama_lengkap']) ?></span></div>
      <div><span>NIK (KTP)</span><span><?= $p['nik'] ? e(mask_nik($p['nik'])) : '-' ?></span></div>
      <div><span>Status data diri</span><span><?= e(label_ktp($p['status_ktp'])) ?></span></div>
      <div><span>Lokasi kos</span><span><?= e($p['alamat_cabang']) ?>, <?= e($p['kota']) ?></span></div>
      <div><span>Kamar</span><span><?= e($p['kelas_kamar']) ?> · No. <?= e($p['nomor_kamar']) ?></span></div>
      <div><span>Tanggal masuk</span><span><?= e(tgl_indo($p['tgl_mulai'])) ?></span></div>
      <div><span>Durasi / berakhir</span><span><?= (int) $p['durasi_bulan'] ?> bulan · s.d. <?= e(tgl_indo($p['tgl_selesai'])) ?></span></div>
      <div><span>Total tagihan</span><span><?= e(rupiah($p['total_tagihan'])) ?></span></div>
      <div><span>Sudah terverifikasi</span><span><?= e(rupiah($terbayar)) ?></span></div>
      <div><span>Sisa tagihan</span><span><?= e(rupiah($sisa)) ?></span></div>
    </div>
    <?php if ($perluKunci): ?>
    <div class="bb-kunci">
      <strong>Serah terima kunci:</strong>
      <?php if ($p['tgl_serah_kunci']): ?> sudah diserahkan pada <?= e(tgl_indo($p['tgl_serah_kunci'], true)) ?>.
      <?php elseif ($status === 'diterima'): ?> belum diserahkan.
        <ol class="bb-langkah">
          <li>Hubungi pemilik kos lewat WhatsApp pada tanggal masuk (<?= e(tgl_indo($p['tgl_mulai'])) ?>).</li>
          <li>Tunjukkan <b>kode booking ini</b> dan KTP asli. Pemilik mencocokkannya langsung di sistem.</li>
          <li>Pemilik mencatat serah terima kunci di sistem.</li>
        </ol>
      <?php endif; ?>
    </div>
    <?php endif; ?>
    <div class="bb-actions">
      <button type="button" class="btn btn-primary" id="btnCetak">Cetak / Simpan PDF</button>
      <?php if ($wa && $status === 'diterima' && $perluKunci && !$p['tgl_serah_kunci']): ?><a class="btn btn-outline" href="<?= e($wa) ?>" target="_blank" rel="noopener">Hubungi Pemilik via WhatsApp</a><?php endif; ?>
    </div>
  </article>
</div></main>
<?php fe_akhir_calon(['calon-penghuni/bukti-booking']);
