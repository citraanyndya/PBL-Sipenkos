<?php
require_once __DIR__ . '/../../includes/koneksi.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/pemesanan.php';
require_once __DIR__ . '/../../includes/admin_ui.php';
wajib_role('pengelola');
$judul_halaman = "Detail Verifikasi & Booking";

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    "SELECT p.*, g.nik, g.nama_lengkap, g.no_hp, g.kontak_darurat, g.nama_kontak_darurat, g.hubungan_kontak_darurat,
            g.foto_ktp, g.status_ktp, g.alasan_tolak_ktp,
            k.id_cabang, k.nomor_kamar, k.kelas_kamar, k.harga_sewa,
            " . sql_selesai('p') . " AS tgl_selesai
       FROM pemesanan p JOIN penghuni g ON g.id_penghuni = p.id_penghuni JOIN kamar k ON k.id_kamar = p.id_kamar
      WHERE p.id_pemesanan = :id"
);
$stmt->execute(['id' => $id]);
$p = $stmt->fetch();
if (!$p) {
    set_flash('error', 'Pemesanan tidak ditemukan.');
    redirect('list.php');
}
$pb = $pdo->prepare("SELECT * FROM pembayaran WHERE id_pemesanan = :id ORDER BY id_pembayaran DESC");
$pb->execute(['id' => $id]);
$pembayaran = $pb->fetchAll();
$menunggu = array_values(array_filter($pembayaran, fn($b) => $b['status_bayar'] === 'menunggu'));
$buktiUtama = $menunggu[0] ?? ($pembayaran[0] ?? null);

$bisaDiputuskan = $p['status_pesanan'] === 'menunggu_verifikasi';
$terbayar = total_terbayar($pdo, $id);
$sisa = max($p['total_tagihan'] - $terbayar, 0);
$susulan = $p['status_pesanan'] === 'diterima' && $menunggu;   // pelunasan menunggu verifikasi

$asal = null;
if ($p['id_pemesanan_asal']) {
    $as = $pdo->prepare("SELECT k.id_cabang, k.nomor_kamar, k.kelas_kamar FROM pemesanan x JOIN kamar k ON k.id_kamar = x.id_kamar WHERE x.id_pemesanan = :id");
    $as->execute(['id' => $p['id_pemesanan_asal']]);
    $asal = $as->fetch();
}

// Cek apakah pemohon sudah pernah resmi menjadi penghuni sebelumnya (perpanjangan sewa atau punya pesanan lain yang sudah diterima).
$cekAktifStmt = $pdo->prepare("SELECT COUNT(*) FROM pemesanan WHERE id_penghuni = :u AND status_pesanan = 'diterima' AND id_pemesanan <> :id");
$cekAktifStmt->execute(['u' => (int) $p['id_penghuni'], 'id' => $id]);
$sudahPenghuniLama = !empty($p['id_pemesanan_asal']) || ((int) $cekAktifStmt->fetchColumn() > 0);
$reservasiSudahDiverifikasi = ($p['status_pesanan'] === 'diterima');
$sudahJadiPenghuni = $sudahPenghuniLama || $reservasiSudahDiverifikasi;
$adalahCalonPenghuni = !$sudahJadiPenghuni && $bisaDiputuskan;

// Bila sudah jadi penghuni (atau reservasi ini sudah diverifikasi) dan sudah ada foto KTP, KTP tidak perlu diverifikasi lagi.
$statusKtp = $p['status_ktp'] ?? 'belum';
if ($sudahJadiPenghuni && !empty($p['foto_ktp']) && $statusKtp !== 'ditolak') {
    $statusKtp = 'diterima';
}

$kdCabang = a_cabang_kamar($p['nomor_kamar'], $p['id_cabang'] ?? null);
$noKamarTampil = a_nomor_kamar_tampil($p['nomor_kamar'], $p['id_cabang'] ?? null);
$noKamarAsalTampil = $asal ? a_nomor_kamar_tampil($asal['nomor_kamar'], $asal['id_cabang'] ?? null) : '';
$infoCabang = a_daftar_cabang()[$kdCabang] ?? ['lengkap' => 'Kos Bu Nining 1', 'alamat' => 'Malang'];
$kodeBooking = a_kode_booking((int) $p['id_pemesanan'], $p['kode_booking'] ?? null);
$isPindahKamar = $asal && ($asal['nomor_kamar'] !== $p['nomor_kamar'] || ($asal['id_cabang'] ?? null) !== ($p['id_cabang'] ?? null));
$fallbackBukti = a_fallback_berkas('bukti');
$fallbackKtp = a_fallback_berkas('ktp');

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="page-header">
    <div>
        <a class="back-link" href="list.php">&larr; Kembali ke Reservasi &amp; Verifikasi</a>
        <h1 class="page-title">Detail Reservasi &amp; Verifikasi</h1>
        <p class="page-subtitle"><?= e($p['nama_lengkap']) ?> &middot; <?= e($infoCabang['lengkap']) ?> &middot; Kamar <?= e($noKamarTampil) ?></p>
    </div>
    <div class="page-actions" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
        <?php if ($isPindahKamar): ?>
            <?= a_badge('pindah_kamar', 'Perpanjangan · Pindah Kamar') ?>
        <?php elseif ($asal): ?>
            <?= a_badge('perpanjangan', 'Perpanjangan Sewa') ?>
        <?php else: ?>
            <?= a_badge('penghuni_baru', 'Penghuni Baru') ?>
        <?php endif; ?>
        <?= a_badge($p['status_pesanan']) ?>
    </div>
</div>

<!-- Kartu Bukti Booking / Invoice & Mekanisme Serah Terima Kunci -->
<div class="booking-hero">
    <div>
        <div style="font-size:12px;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.4px">Bukti Pemesanan Digital (Pencocokan Serah Terima Kunci)</div>
        <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-top:6px">
            <span class="booking-code-pill"><?= a_ikon('receipt-text') ?><span><?= e($kodeBooking) ?></span></span>
            <span style="font-size:14px;color:var(--text)">
                Mulai Aktif Menghuni: <strong><?= tgl_indo($p['tgl_mulai']) ?></strong> s/d <strong><?= tgl_indo($p['tgl_selesai']) ?></strong> (<?= (int) $p['durasi_bulan'] ?> bln)
            </span>
        </div>
        <p class="table-note" style="margin-top:6px">
            Lokasi: <strong><?= e($infoCabang['lengkap']) ?></strong> (<?= e($infoCabang['alamat']) ?>) &middot; Kamar <strong><?= e($noKamarTampil) ?></strong> (<?= e($p['kelas_kamar']) ?>)
            <?php if ($asal): ?> &middot; <em>Lanjutan dari Kamar <?= e($noKamarAsalTampil) ?></em><?php endif; ?>
        </p>
    </div>
    <div>
        <?php if ($p['status_pesanan'] === 'diterima'): ?>
            <span class="badge badge-success"><span class="badge-dot"></span><span class="badge-label">Notifikasi Pengambilan Kunci Terkirim</span></span>
        <?php else: ?>
            <span class="badge badge-neutral"><span class="badge-dot"></span><span class="badge-label">Notifikasi Kunci Terkirim Otomatis Saat ACC</span></span>
        <?php endif; ?>
    </div>
</div>

<?php if ($p['status_pesanan'] === 'diterima'): ?>
<div class="banner banner-success">
    <div class="banner-body">
        <?= a_ikon('circle-check') ?>
        <span><strong>Siap Serah Terima Kunci:</strong> Sistem telah mengirimkan notifikasi persetujuan (Kode <strong><?= e($kodeBooking) ?></strong>, aktif mulai <strong><?= tgl_indo($p['tgl_mulai']) ?></strong>) beserta instruksi kepada penghuni untuk menghubungi admin/petugas di lokasi guna mengambil kunci kamar. Cocokkan kode ini dengan KTP di bawah.</span>
    </div>
</div>
<?php endif; ?>

<?php if ($adalahCalonPenghuni && $menunggu): ?>
<!-- Bar ACC Semua untuk Calon Penghuni (diletakkan di luar Box Bukti Bayar & Box KTP) -->
<div class="card acc-all-bar">
    <div class="acc-all-copy">
        <span class="icon-box icon-box-sm tone-blue"><?= a_ikon('check-check') ?></span>
        <div>
            <h2 class="acc-all-title">Setujui Sekaligus (Calon Penghuni Baru)</h2>
            <p class="table-note">Kamu dapat memverifikasi <strong>Bukti Bayar</strong> dan <strong>KTP</strong> satu per satu pada masing-masing kotak di bawah, atau langsung menyetujui keduanya sekaligus.</p>
        </div>
    </div>
    <form id="form-acc-semua" method="post" action="proses_terima.php" class="form-konfirmasi acc-all-form"
          data-judul-konfirmasi="ACC Semua (Bukti Bayar & KTP)?"
          data-konfirmasi="Setujui bukti pembayaran sekaligus data KTP dari <?= e($p['nama_lengkap']) ?> dan kirim notifikasi pengambilan kunci?"
          data-ok="Ya, ACC Semua">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <button type="submit" class="btn btn-primary btn-md"><?= a_ikon('check-check') ?> ACC Semua (Bayar &amp; KTP)</button>
    </form>
</div>
<?php endif; ?>

<!-- Layar Pencocokan & Verifikasi Berdampingan: (1) Bukti Pembayaran vs (2) Data Pribadi / KTP -->
<section class="verify-split-grid" aria-label="Verifikasi Pembayaran dan Data Pribadi KTP"
         data-id-pemesanan="<?= $id ?>"
         data-calon-penghuni="<?= $adalahCalonPenghuni ? '1' : '0' ?>"
         data-ktp-status="<?= e($statusKtp) ?>">

    <!-- PANEL KIRI: BUKTI PEMBAYARAN & KEPUTUSAN PEMBAYARAN -->
    <div class="card card-pad doc-preview-card" data-box-bukti>
        <div>
            <div class="card-head">
                <h2 class="card-title">1. Verifikasi Bukti Bayar</h2>
                <span data-badge-bukti-slot>
                    <?php if ($sisa <= 0 && $terbayar > 0): ?>
                        <?= a_badge('lunas') ?>
                    <?php elseif ($menunggu): ?>
                        <?= a_badge('siap_verifikasi') ?>
                    <?php else: ?>
                        <?= a_badge($p['status_pesanan']) ?>
                    <?php endif; ?>
                </span>
            </div>
            <p class="table-note" style="margin-top:4px">Periksa kesesuaian nominal dan keaslian bukti pembayaran yang diunggah.</p>

            <div class="doc-preview-box">
                <?php if ($buktiUtama && !empty($buktiUtama['bukti_transfer'])):
                    $urlBuktiUtama = a_url_berkas('bukti', $buktiUtama['bukti_transfer']);
                ?>
                    <img class="doc-preview-img"
                         src="<?= e($urlBuktiUtama) ?>"
                         data-fallback-src="<?= e($fallbackBukti) ?>"
                         alt="Bukti pembayaran <?= e($p['nama_lengkap']) ?>"
                         data-zoom="<?= e($urlBuktiUtama) ?>"
                         data-zoom-alt="Bukti Pembayaran · <?= e($p['nama_lengkap']) ?> (<?= rupiah($buktiUtama['jml_bayar']) ?>)">
                    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;justify-content:center">
                        <span class="table-note">Klik gambar untuk memperbesar</span>
                    </div>
                <?php else: ?>
                    <div class="doc-empty-state">
                        <?= a_ikon('credit-card') ?>
                        <div style="margin-top:6px">Penghuni belum mengunggah bukti pembayaran.</div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="detail-list">
                <div class="detail-row"><span class="detail-label">Harga Kontrak</span><span class="detail-value"><?= rupiah($p['harga_sewa_saat_pesan']) ?> / bulan</span></div>
                <div class="detail-row"><span class="detail-label">Total Tagihan</span><span class="detail-value fw-600"><?= rupiah($p['total_tagihan']) ?></span></div>
                <div class="detail-row"><span class="detail-label">Terverifikasi</span><span class="detail-value"><?= rupiah($terbayar) ?> &middot; Sisa <strong><?= rupiah($sisa) ?></strong></span></div>
                <?php if ($buktiUtama): ?>
                <div class="detail-row"><span class="detail-label">Bukti Terbaru</span><span class="detail-value"><?= e(JENIS_BAYAR[$buktiUtama['jenis_bayar']] ?? $buktiUtama['jenis_bayar']) ?> (<?= $buktiUtama['metode_bayar'] === 'tunai' ? 'Tunai' : 'Transfer' ?>) &middot; <strong><?= rupiah($buktiUtama['jml_bayar']) ?></strong></span></div>
                <?php endif; ?>
                <?php if (!$asal && $p['batas_hold']): ?>
                <div class="detail-row"><span class="detail-label">Batas Hold Kamar</span><span class="detail-value"><?= tgl_indo($p['batas_hold'], true) ?></span></div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Aksi Keputusan Bukti Bayar -->
        <div class="decision-divider" data-aksi-bukti-slot>
            <?php if ($susulan): ?>
                <form method="post" action="proses_terima.php" class="form-konfirmasi" data-judul-konfirmasi="Terima Bukti Pelunasan?" data-konfirmasi="Terima bukti pelunasan <?= rupiah($menunggu[0]['jml_bayar']) ?> dari <?= e($p['nama_lengkap']) ?>?" data-ok="Ya, Terima">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id_pembayaran" value="<?= (int) $menunggu[0]['id_pembayaran'] ?>">
                    <input type="hidden" name="id" value="<?= $id ?>">
                    <button type="submit" class="btn btn-primary btn-md btn-block">Terima Bukti Bayar</button>
                </form>
                <form method="post" action="../tagihan/proses_tolak.php" class="form-grid" style="margin-top:12px">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id_pembayaran" value="<?= (int) $menunggu[0]['id_pembayaran'] ?>">
                    <input type="hidden" name="id_pemesanan" value="<?= $id ?>">
                    <div class="field">
                        <label class="field-label" for="alasan_susulan">Alasan Tolak Bukti Bayar <span class="field-required">*</span></label>
                        <input class="input" type="text" id="alasan_susulan" name="alasan_penolakan" placeholder="Contoh: Nominal tidak sesuai / bukti terpotong" required>
                    </div>
                    <button type="submit" class="btn btn-danger-outline btn-md btn-block">Tolak Bukti Bayar</button>
                </form>
            <?php elseif ($bisaDiputuskan && $menunggu && $sudahPenghuniLama): ?>
                <!-- Sudah jadi penghuni (perpanjangan sewa): cukup verifikasi bukti bayar saja -->
                <form method="post" action="proses_terima.php" class="form-konfirmasi" data-judul-konfirmasi="Terima Bukti Pembayaran?" data-konfirmasi="Terima bukti pembayaran dari <?= e($p['nama_lengkap']) ?>?" data-ok="Ya, Terima">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $id ?>">
                    <input type="hidden" name="id_pembayaran" value="<?= (int) $menunggu[0]['id_pembayaran'] ?>">
                    <button type="submit" class="btn btn-primary btn-md btn-block">Terima Bukti Bayar<?= $menunggu[0]['jenis_bayar'] === 'dp' ? ' (DP)' : '' ?></button>
                </form>
                <form method="post" action="../tagihan/proses_tolak.php" class="form-grid" style="margin-top:12px">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id_pembayaran" value="<?= (int) $menunggu[0]['id_pembayaran'] ?>">
                    <input type="hidden" name="id_pemesanan" value="<?= $id ?>">
                    <div class="field">
                        <label class="field-label" for="alasan_bukti_lama">Alasan Tolak Bukti Bayar <span class="field-required">*</span></label>
                        <input class="input" type="text" id="alasan_bukti_lama" name="alasan_penolakan" placeholder="Contoh: Bukti transfer buram / belum masuk" required>
                    </div>
                    <button type="submit" class="btn btn-danger-outline btn-md btn-block">Tolak Bukti Bayar</button>
                </form>
            <?php elseif ($adalahCalonPenghuni && $menunggu): ?>
                <!-- Calon penghuni: verifikasi bukti bayar sendiri (Terima / Tolak) -->
                <?php if ($statusKtp === 'diterima' || $statusKtp === 'ditolak'): ?>
                <form method="post" action="proses_terima.php" class="form-konfirmasi" data-judul-konfirmasi="Terima Bukti Bayar?" data-konfirmasi="Terima bukti pembayaran dari <?= e($p['nama_lengkap']) ?>?" data-ok="Ya, Terima">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $id ?>">
                    <button type="submit" class="btn btn-primary btn-md btn-block">Terima Bukti Bayar<?= $menunggu[0]['jenis_bayar'] === 'dp' ? ' (DP)' : '' ?></button>
                </form>
                <?php else: ?>
                <div class="banner banner-info">
                    <div class="banner-body"><?= a_ikon('info') ?>
                        <span>Verifikasi KTP dulu di kotak sebelah kanan, atau klik ACC Semua di atas.</span></div>
                </div>
                <?php endif; ?>
                <form method="post" action="../tagihan/proses_tolak.php" class="form-grid" style="margin-top:12px">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id_pembayaran" value="<?= (int) $menunggu[0]['id_pembayaran'] ?>">
                    <input type="hidden" name="id_pemesanan" value="<?= $id ?>">
                    <div class="field">
                        <label class="field-label" for="alasan_bukti">Alasan Tolak Bukti Bayar <span class="field-required">*</span></label>
                        <input class="input" type="text" id="alasan_bukti" name="alasan_penolakan" placeholder="Contoh: Bukti transfer buram / rekening belum masuk" required>
                    </div>
                    <button type="submit" class="btn btn-danger-outline btn-md btn-block">Tolak Bukti Bayar</button>
                </form>
            <?php elseif ($bisaDiputuskan): ?>
                <div class="banner banner-info">
                    <div class="banner-body"><?= a_ikon('info') ?><span>Menunggu unggahan bukti pembayaran dari pemohon.</span></div>
                </div>
            <?php else: ?>
                <p class="table-note">Bukti pembayaran pada reservasi ini sudah diverifikasi.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- PANEL KANAN: DATA PRIBADI & FOTO KTP -->
    <div class="card card-pad doc-preview-card" data-box-ktp>
        <div>
            <div class="card-head">
                <h2 class="card-title">2. Data Pribadi &amp; Foto KTP</h2>
                <span>
                    <?php if ($statusKtp === 'diterima'): ?>
                        <?= a_badge('ktp_valid', 'KTP Terverifikasi') ?>
                    <?php elseif ($statusKtp === 'ditolak'): ?>
                        <?= a_badge('ktp_ditolak', 'KTP Ditolak') ?>
                    <?php elseif (!empty($p['foto_ktp'])): ?>
                        <?= a_badge('siap_verifikasi', 'Perlu Verifikasi') ?>
                    <?php else: ?>
                        <?= a_badge('neutral', 'KTP Belum Ada') ?>
                    <?php endif; ?>
                </span>
            </div>
            <p class="table-note" style="margin-top:4px">
                <?= $sudahJadiPenghuni
                    ? 'Data pribadi &amp; KTP penghuni sudah tercatat di sistem sehingga tidak perlu diverifikasi ulang.'
                    : 'Verifikasi kesesuaian NIK dan kejelasan foto KTP calon penghuni.' ?>
            </p>

            <div class="doc-preview-box">
                <?php if (!empty($p['foto_ktp'])):
                    $urlKtp = a_url_berkas('ktp', $p['foto_ktp']);
                ?>
                    <img class="doc-preview-img"
                         src="<?= e($urlKtp) ?>"
                         data-fallback-src="<?= e($fallbackKtp) ?>"
                         alt="Foto KTP <?= e($p['nama_lengkap']) ?>"
                         data-zoom="<?= e($urlKtp) ?>"
                         data-zoom-alt="Foto KTP · <?= e($p['nama_lengkap']) ?> (NIK <?= e($p['nik'] ?: '-') ?>)">
                    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;justify-content:center">
                        <span class="table-note">Klik foto KTP untuk memperbesar</span>
                    </div>
                <?php else: ?>
                    <div class="doc-empty-state">
                        <?= a_ikon('users') ?>
                        <div style="margin-top:6px">Foto KTP belum diunggah oleh pemohon.</div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="detail-list">
                <div class="detail-row"><span class="detail-label">Nama Lengkap</span><span class="detail-value fw-600"><?= e($p['nama_lengkap']) ?></span></div>
                <div class="detail-row"><span class="detail-label">NIK</span><span class="detail-value"><?= e($p['nik'] ?: 'Belum diisi') ?></span></div>
                <div class="detail-row"><span class="detail-label">No. Telepon / WA</span><span class="detail-value"><?= e($p['no_hp']) ?></span></div>
                <div class="detail-row"><span class="detail-label">Kontak Darurat</span><span class="detail-value"><?= $p['kontak_darurat'] ? e(($p['nama_kontak_darurat'] ?: 'Kontak') . ' (' . ($r_hk = ($p['hubungan_kontak_darurat'] ?: '-')) . ') · ' . $p['kontak_darurat']) : 'Belum diisi' ?></span></div>
            </div>

            <?php if ($statusKtp === 'ditolak' && !empty($p['alasan_tolak_ktp'])): ?>
            <div class="banner banner-danger" style="margin-top:12px">
                <div class="banner-body">
                    <?= a_ikon('triangle-alert') ?>
                    <span>Alasan penolakan KTP: <strong><?= e($p['alasan_tolak_ktp']) ?></strong></span>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Aksi Keputusan KTP:
             - Sudah jadi penghuni / reservasi sudah diverifikasi / KTP sudah diterima -> TIDAK ada tombol Terima maupun Tolak.
             - Calon penghuni (belum jadi penghuni & KTP belum diterima) -> tampilkan tombol Terima KTP & Tolak KTP. -->
        <div class="decision-divider">
            <?php if ($reservasiSudahDiverifikasi || $sudahPenghuniLama || $statusKtp === 'diterima'): ?>
                <p class="table-note">Data pribadi &amp; KTP sudah terverifikasi (tidak memerlukan tindakan verifikasi lagi).</p>
            <?php elseif (empty($p['foto_ktp'])): ?>
                <p class="table-note">Menunggu calon penghuni melengkapi foto KTP.</p>
            <?php else: ?>
                <form method="post" action="proses_ktp.php" data-form-terima-ktp="<?= $id ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id_pemesanan" value="<?= $id ?>">
                    <input type="hidden" name="id_penghuni" value="<?= (int) $p['id_penghuni'] ?>">
                    <input type="hidden" name="status_ktp" value="diterima">
                    <button type="submit" class="btn btn-primary btn-md btn-block">Terima KTP</button>
                </form>
                <form method="post" action="proses_ktp.php" class="form-grid" style="margin-top:12px">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id_pemesanan" value="<?= $id ?>">
                    <input type="hidden" name="id_penghuni" value="<?= (int) $p['id_penghuni'] ?>">
                    <input type="hidden" name="status_ktp" value="ditolak">
                    <div class="field">
                        <label class="field-label" for="alasan_tolak_ktp">Alasan Tolak KTP <span class="field-required">*</span></label>
                        <input class="input" type="text" id="alasan_tolak_ktp" name="alasan_tolak_ktp" placeholder="Contoh: Foto KTP buram / NIK tidak terbaca" required>
                    </div>
                    <button type="submit" class="btn btn-danger-outline btn-md btn-block">Tolak KTP</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

</section>

<!-- Riwayat Pembayaran pada Pemesanan Ini (Ringkas 5 Kolom, Bebas Scroll Samping) -->
<div class="card">
    <div class="card-head card-head-bar"><h2 class="card-title">Riwayat Unggahan Pembayaran Pesanan Ini</h2></div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Waktu Unggah</th><th>Jenis &amp; Metode</th><th>Nominal</th><th>Status &amp; Catatan</th><th class="ta-right">Berkas</th></tr></thead>
            <tbody>
            <?php if (empty($pembayaran)): ?>
                <tr class="table-empty"><td colspan="5">Belum ada riwayat unggahan bukti pembayaran.</td></tr>
            <?php else: foreach ($pembayaran as $b): $uBukti = a_url_berkas('bukti', $b['bukti_transfer']); ?>
                <tr>
                    <td class="nowrap"><?= tgl_indo($b['tgl_bayar'], true) ?></td>
                    <td class="cell-wrap"><span class="fw-600"><?= e(JENIS_BAYAR[$b['jenis_bayar']] ?? $b['jenis_bayar']) ?></span><span class="col-sub"><?= $b['metode_bayar'] === 'tunai' ? 'Tunai (Kwitansi)' : 'Transfer Bank' ?></span></td>
                    <td class="nowrap fw-600"><?= rupiah($b['jml_bayar']) ?></td>
                    <td class="cell-wrap">
                        <?= a_badge($b['status_bayar']) ?>
                        <?php if (!empty($b['alasan_penolakan'])): ?><span class="col-sub">Alasan tolak: <?= e($b['alasan_penolakan']) ?></span><?php endif; ?>
                    </td>
                    <td><div class="row-actions">
                        <?php if ($uBukti): ?>
                        <button type="button" class="btn btn-secondary btn-sm" data-zoom="<?= e($uBukti) ?>" data-zoom-alt="Bukti Pembayaran <?= rupiah($b['jml_bayar']) ?>">Pratinjau</button>
                        <?php else: ?>
                        <span class="table-note">-</span>
                        <?php endif; ?>
                    </div></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($bisaDiputuskan): ?>
<div class="card card-pad card-section">
    <h3 class="card-title">Batalkan / Tolak Seluruh Pengajuan Reservasi</h3>
    <p class="table-note">Gunakan hanya jika pesanan ingin dibatalkan sepenuhnya dan kamar dilepas kembali ke publik (bukan sekadar menolak foto KTP atau meminta unggah ulang bukti transfer).</p>
    <form method="post" action="proses_tolak.php" class="form-grid form-card">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <div class="field">
            <label class="field-label" for="alasan_pemesanan">Alasan Pembatalan Reservasi</label>
            <input class="input" type="text" id="alasan_pemesanan" name="alasan_penolakan" placeholder="Contoh: Kamar sedang dalam perbaikan darurat">
        </div>
        <div><button type="submit" class="btn btn-danger btn-md">Batalkan Seluruh Reservasi</button></div>
    </form>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
