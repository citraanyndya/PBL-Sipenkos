<?php
// Isi halaman Data Diri (dipakai penghuni/data-diri.php di dasbor penghuni, dan calon-penghuni/data-diri.php untuk calon penghuni).
// Variabel dari pemanggil: $g, $old, $terkunci, $perluPerbaikan, $pill, $aksiForm.
?>
  <div class="dd-heading"><h1>Data Diri</h1><p>Data penunjang untuk pelaporan ke kelurahan/RT-RW. Cukup diisi satu kali; perpanjangan sewa tidak meminta data ini lagi.</p></div>
  <?php fe_flash(); ?>
  <?php if ($perluPerbaikan): ?>
  <div class="alert-ktp alert-ktp--ditolak" role="alert"><strong>Data diri kamu ditolak pengelola.</strong> Alasan: <?= e($g['alasan_tolak_ktp'] ?: 'data tidak dapat dibaca') ?>. Kamar kamu tetap aman. Unggah foto KTP yang jelas atau perbaiki NIK di bawah, lalu kirim ulang.</div>
  <?php endif; ?>
  <section class="dd-card">
    <div class="dd-head"><h2>Status Verifikasi</h2><span class="dd-pill <?= $pill[1] ?>"><?= e($pill[0]) ?></span></div>
    <div class="dd-grid">
      <div class="dd-ktp"><?php if ($g['foto_ktp']): ?><img src="<?= e(url_berkas('ktp', $g['foto_ktp'])) ?>" alt="Foto KTP kamu"><?php else: ?><p class="dd-kosong">Belum ada foto KTP.</p><?php endif; ?></div>
      <dl class="dd-list">
        <div><dt>Nama</dt><dd><?= e($g['nama_lengkap']) ?></dd></div>
        <div><dt>NIK</dt><dd><?= $g['nik'] ? e($g['nik']) : '-' ?></dd></div>
        <div><dt>Kontak darurat</dt><dd><?= $g['kontak_darurat'] ? e($g['nama_kontak_darurat'] . ' (' . $g['hubungan_kontak_darurat'] . ') · ' . $g['kontak_darurat']) : '-' ?></dd></div>
      </dl>
    </div>
  </section>
  <section class="dd-card">
    <h2><?= $terkunci ? 'Ubah Kontak Darurat' : ($perluPerbaikan ? 'Perbaiki Data Diri' : 'Lengkapi / Ubah Data Diri') ?></h2>
    <?php if ($terkunci): ?><p class="dd-catatan">NIK dan foto KTP sudah terverifikasi sehingga tidak dapat diubah sendiri. Hubungi pengelola bila ada kesalahan.</p><?php endif; ?>
    <form method="post" action="<?= e($aksiForm) ?>" enctype="multipart/form-data" class="dd-form">
      <?= csrf_field() ?>
      <?php if (!$terkunci): ?>
      <div class="dd-field"><label for="nik">NIK (16 digit)</label>
        <input type="text" id="nik" name="nik" inputmode="numeric" maxlength="16" pattern="[0-9]{16}" title="NIK terdiri dari tepat 16 digit angka" data-hanya-angka="nik" autocomplete="off" value="<?= e($old['nik'] ?? $g['nik'] ?? '') ?>" required>
        <small>Satu NIK hanya bisa dipakai oleh satu akun.</small></div>
      <div class="dd-field"><label for="fotoKtp">Foto KTP</label>
        <input type="file" id="fotoKtp" name="foto_ktp" accept="image/jpeg,image/png"<?= ($perluPerbaikan || !$g['foto_ktp']) ? ' required' : '' ?>>
        <small>JPG/PNG, maks. 5 MB. Pastikan foto jelas dan NIK terbaca. <?= $g['foto_ktp'] && !$perluPerbaikan ? 'Kosongkan bila tidak ingin mengganti.' : '' ?></small></div>
      <?php endif; ?>
      <div class="dd-field"><label for="namaKontak">Nama Kontak Darurat</label>
        <input type="text" id="namaKontak" name="nama_kontak" maxlength="100" value="<?= e($old['nama_kontak'] ?? $g['nama_kontak_darurat'] ?? '') ?>" required></div>
      <div class="dd-field"><label for="hubungan">Hubungan</label>
        <select id="hubungan" name="hubungan_kontak" required>
          <option value="" disabled<?= ($old['hubungan_kontak'] ?? $g['hubungan_kontak_darurat'] ?? '') === '' ? ' selected' : '' ?>>Pilih hubungan</option>
          <?php foreach (HUBUNGAN_KONTAK as $h): ?><option<?= ($old['hubungan_kontak'] ?? $g['hubungan_kontak_darurat'] ?? '') === $h ? ' selected' : '' ?>><?= e($h) ?></option><?php endforeach; ?>
        </select></div>
      <div class="dd-field"><label for="noKontak">Nomor Kontak Darurat</label>
        <input type="tel" id="noKontak" name="kontak_darurat" inputmode="numeric" maxlength="14" pattern="(\+62|62|0)8[1-9][0-9]{7,10}" title="Nomor seluler berawalan 08, 10-13 digit. Awalan 09 tidak valid." data-hanya-angka="hp" value="<?= e($old['kontak_darurat'] ?? $g['kontak_darurat'] ?? '') ?>" required></div>
      <button type="submit" class="dd-btn"><?= $perluPerbaikan ? 'Kirim Ulang untuk Diverifikasi' : 'Simpan' ?></button>
    </form>
  </section>
