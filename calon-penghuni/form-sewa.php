<?php
$base = '../';
require_once __DIR__ . '/../includes/auth.php';
wajib_role('penghuni');
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/fe.php';
$app = require __DIR__ . '/../includes/config.php';

$kelas = input_str($_GET, 'kelas', 50);
$durasi = input_int($_GET, 'durasi') ?? 6;
if (!isset(DURASI_SEWA[$durasi])) { $durasi = 6; }
$st = $pdo->prepare("SELECT COALESCE(MIN(harga_sewa) FILTER (WHERE status_kamar = 'tersedia'), MIN(harga_sewa)) AS harga, COUNT(*) FILTER (WHERE status_kamar = 'tersedia') AS sisa, MAX(foto_kamar) AS foto FROM kamar WHERE kelas_kamar = :k");
$st->execute(['k' => $kelas]);
$t = $st->fetch();
if ($kelas === '' || !$t || $t['harga'] === null) {
    set_flash('error', 'Pilih tipe kamar terlebih dahulu.');
    redirect('daftar-kamar.php');
}
if ((int) $t['sisa'] < 1) {
    set_flash('error', 'Maaf, tipe kamar ini sudah penuh.');
    redirect('daftar-kamar.php');
}
$u = (int) $_SESSION['user_id'];
$a = $pdo->prepare("SELECT COUNT(*) FROM pemesanan p WHERE p.id_penghuni = :id AND " . sql_pemesanan_aktif('p'));
$a->execute(['id' => $u]);
if ($a->fetchColumn() > 0) {
    set_flash('error', 'Kamu masih memiliki reservasi/sewa yang aktif.');
    redirect('beranda.php');
}
$pg = $pdo->prepare("SELECT nik, kontak_darurat, nama_kontak_darurat, hubungan_kontak_darurat, foto_ktp,
        (SELECT COUNT(*) FROM pemesanan WHERE id_penghuni = :a AND status_pesanan = 'diterima') AS diterima,
        (SELECT COUNT(*) FROM pemesanan WHERE id_penghuni = :b AND status_pesanan = 'kedaluwarsa' AND tgl_pemesanan > NOW() - INTERVAL '7 days') AS kedaluwarsa
      FROM penghuni WHERE id_penghuni = :c");
$pg->execute(['a' => $u, 'b' => $u, 'c' => $u]);
$p = $pg->fetch();
$nikTerkunci = $p['nik'] && (int) $p['diterima'] > 0;
$tertunda = (int) $p['kedaluwarsa'] >= $app['maks_kedaluwarsa'];
$fs = $pdo->prepare("SELECT DISTINCT f.nama_fasilitas FROM kamar k JOIN kamar_fasilitas kf ON kf.id_kamar = k.id_kamar JOIN fasilitas f ON f.id_fasilitas = kf.id_fasilitas
                      WHERE k.kelas_kamar = :k AND f.kategori_fasilitas = 'Kamar' ORDER BY 1");
$fs->execute(['k' => $kelas]);
$fasilitas = $fs->fetchAll(PDO::FETCH_COLUMN);
$old = $_SESSION['old'] ?? [];
unset($_SESSION['old']);
require_once __DIR__ . '/../includes/fe_data.php';
fe_awal_calon($pdo, 'Formulir Reservasi', ['reservasi'], 'kamar');
$total = $t['harga'] * $durasi;
?>
<main class="section-halaman">
  <div class="container">
    <?php fe_flash(); ?>
    <a href="detail-kamar.php?kelas=<?= urlencode($kelas) ?>" class="back-link">← Kembali ke Detail Kamar</a>
    <div class="section-header">
      <h1 class="judul-section">Formulir Reservasi</h1>
      <p class="deskripsi">Lengkapi data reservasi untuk melanjutkan proses sewa</p>
    </div>
    <div class="alur-card">
      <div class="alur-sewa active"><span class="nomor">1</span><span class="alur-label">Formulir Reservasi</span></div><span class="step-arrow">→</span>
      <div class="alur-sewa"><span class="nomor">2</span><span class="alur-label">Pembayaran</span></div><span class="step-arrow">→</span>
      <div class="alur-sewa"><span class="nomor">3</span><span class="alur-label">Menunggu Verifikasi</span></div>
    </div>
    <?php if ($tertunda): ?><div class="flash flash-error">Reservasimu sudah beberapa kali kedaluwarsa. Coba lagi beberapa hari lagi atau hubungi pengelola.</div><?php endif; ?>
    <form id="formSewa" class="sewa-form" action="../reservasi/proses_tambah.php" method="post" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="kelas" value="<?= e($kelas) ?>">
      <input type="hidden" name="durasi_bulan" value="<?= $durasi ?>">
      <input type="hidden" name="harga_tampil" value="<?= (int) $t['harga'] ?>">
      <section class="grid-shell" aria-label="Informasi kamar dan formulir reservasi">
        <div class="grid-dua-kolom grid-dua-kolom--kiri-sempit">
          <div class="card-box kamar-pilihan-box">
            <span class="badge">KAMAR PILIHAN</span>
            <div class="card-kamar"><img src="<?= e(fe_foto_kamar($t['foto'], $kelas)) ?>" alt="Foto <?= e($kelas) ?>"></div>
            <h3 class="tipe-kamar"><?= e($kelas) ?></h3>
            <div class="harga"><span class="nominal"><?= e(rupiah($t['harga'])) ?></span> / bulan</div>
            <div class="fasilitas-wrapper"><span class="subjudul-box">Fasilitas Termasuk:</span>
              <ul class="fasilitas"><?php foreach ($fasilitas as $n): ?><li class="item-fasilitas"><span class="icon"><?= FE_IKON_FASILITAS[$n] ?? '✔️' ?></span> <span><?= e($n) ?></span></li><?php endforeach; ?></ul></div>
          </div>
          <div class="card-box form-reservasi-box">
            <h2 class="judul-box">Detail Reservasi</h2>
            <div class="form-row-2">
              <div class="form-group">
                <label for="tglMulai" class="form-label">Tanggal Mulai Kos</label>
                <input type="date" id="tglMulai" name="tgl_mulai" class="form-input" min="<?= date('Y-m-d') ?>" value="<?= e($old['tgl_mulai'] ?? date('Y-m-d', strtotime('+1 day'))) ?>" required>
              </div>
              <div class="form-group">
                <label for="durasiSewa" class="form-label">Durasi Sewa</label>
                <input type="text" id="durasiSewa" class="form-input readonly-input" value="<?= e(DURASI_SEWA[$durasi]) ?>" readonly aria-readonly="true">
                <small class="catatan">Untuk mengubah durasi sewa, kembali ke halaman sebelumnya.</small>
              </div>
              <div class="form-group">
                <label for="nik" class="form-label">NIK (16 digit)</label>
                <?php if ($nikTerkunci): ?>
                  <input type="text" id="nik" class="form-input readonly-input" value="<?= e(mask_nik($p['nik'])) ?>" readonly>
                  <small class="catatan">NIK sudah terverifikasi dan tidak dapat diubah.</small>
                <?php else: ?>
                  <input type="text" id="nik" name="nik" class="form-input" inputmode="numeric" maxlength="16" placeholder="Sesuai KTP" value="<?= e($old['nik'] ?? $p['nik'] ?? '') ?>" required>
                <?php endif; ?>
              </div>
              <div class="form-group">
                <label for="namaKontak" class="form-label">Nama Kontak Darurat</label>
                <input type="text" id="namaKontak" name="nama_kontak" class="form-input" maxlength="100" placeholder="Nama orang yang dihubungi saat darurat" value="<?= e($old['nama_kontak'] ?? $p['nama_kontak_darurat'] ?? '') ?>" required>
              </div>
              <div class="form-group">
                <label for="hubungan" class="form-label">Hubungan dengan Kamu</label>
                <select id="hubungan" name="hubungan_kontak" class="form-input" required>
                  <option value="" disabled<?= ($old['hubungan_kontak'] ?? $p['hubungan_kontak_darurat'] ?? '') === '' ? ' selected' : '' ?>>Pilih hubungan</option>
                  <?php foreach (HUBUNGAN_KONTAK as $h): ?><option<?= ($old['hubungan_kontak'] ?? $p['hubungan_kontak_darurat'] ?? '') === $h ? ' selected' : '' ?>><?= e($h) ?></option><?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label for="noKontak" class="form-label">Nomor Kontak Darurat</label>
                <input type="tel" id="noKontak" name="kontak_darurat" class="form-input" maxlength="15" placeholder="Contoh: 081234567890" value="<?= e($old['kontak_darurat'] ?? $p['kontak_darurat'] ?? '') ?>" required>
              </div>
              <div class="form-group">
                <label for="fotoKtp" class="form-label">Foto KTP Penyewa</label>
                <input type="file" id="fotoKtp" name="foto_ktp" class="form-input-file" accept="image/jpeg,image/png"<?= $p['foto_ktp'] ? '' : ' required' ?>>
                <p class="catatan"><?= $p['foto_ktp'] ? 'KTP sebelumnya sudah tersimpan. Unggah baru hanya bila ingin menggantinya. ' : '' ?>💡 KTP digunakan khusus untuk pendataan ke pengurus RT/RW demi keamanan kos. Format JPG/PNG, maks. 5 MB.</p>
              </div>
            </div>
            <label class="form-checkbox"><input type="checkbox" name="setuju" value="1" required> Saya menyetujui <a href="aturan.php" target="_blank">aturan kos</a>.</label>
          </div>
        </div>
      </section>
      <div class="card-box rincian-biaya-box">
        <h2 class="judul-box">Rincian Biaya Reservasi</h2>
        <div class="rincian-list">
          <div class="rincian-item"><span>Harga sewa per bulan</span><span><?= e(rupiah($t['harga'])) ?></span></div>
          <div class="rincian-item"><span>Durasi sewa</span><span><?= $durasi ?> bulan</span></div>
          <div class="rincian-item bold-item"><span>Total harga sewa</span><span><?= e(rupiah($total)) ?></span></div>
        </div>
      </div>
      <div class="action-bar-card">
        <div class="info-action"><span class="icon">ℹ️</span><span>Setelah mengirim, kamar ditahan untukmu selama <?= (int) $app['hold_jam'] ?> jam. Pilih bayar penuh atau DP, via transfer atau tunai (foto kwitansi), agar pemilik dapat memverifikasi.</span></div>
        <div class="buttons-action">
          <a href="detail-kamar.php?kelas=<?= urlencode($kelas) ?>" class="btn btn-outline">Batalkan</a>
          <button type="submit" id="btnKirimPengajuan" class="btn btn-primary"<?= $tertunda ? ' disabled' : '' ?>>Kirim Pengajuan Sewa</button>
        </div>
      </div>
    </form>
  </div>
</main>
<?php fe_akhir_calon(); ?>
