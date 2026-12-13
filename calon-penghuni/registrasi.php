<?php
$base = '../';
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/fe.php';

// Sudah masuk: langsung ke area sesuai role (tidak perlu registrasi ulang)
if (!empty($_SESSION['user_id'])) {
    redirect($_SESSION['role'] === 'pengelola' ? '../admin/index.php' : '../penghuni/index.php');
}

// Ambil dan bersihkan input lama bila ada kegagalan validasi sebelumnya
$old = $_SESSION['old'] ?? [];
unset($_SESSION['old']);

fe_awal_auth('Buat Akun', ['auth']);
?>

<div class="auth-container">
  <div class="card-box auth-card">
    <div class="auth-logo">
      <a href="beranda.php" class="logo">
        <span class="logo-judul">SIPENKOS</span>
        <span class="logo-divider">|</span>
        <span class="logo-pendukung">Kos Bu Nining</span>
      </a>
    </div>

    <?php fe_flash(); ?>

    <div class="informasi">
      <span class="icon">ℹ️</span>
      <span>
        Cukup data dasar. NIK, foto KTP, dan kontak darurat baru diminta nanti saat kamu benar-benar memesan kamar.
      </span>
    </div>

    <div class="auth-header">
      <h1 class="judul-box">Buat Akun</h1>
      <p class="deskripsi">Isi data dasar untuk mulai melihat-lihat dan memesan kamar.</p>
    </div>

    <form class="auth-form" action="../auth/proses_register.php" method="post">
      <?= csrf_field() ?>

      <div class="form-group">
        <label for="nama" class="form-label">Nama Lengkap</label>
        <input
          type="text"
          id="nama"
          name="nama_lengkap"
          class="form-input"
          maxlength="100"
          placeholder="Nama lengkap"
          value="<?= e($old['nama_lengkap'] ?? '') ?>"
          required
        >
      </div>

      <div class="form-group">
        <label for="nohp" class="form-label">Nomor HP / WhatsApp</label>
        <input
          type="tel"
          id="nohp"
          name="no_hp"
          class="form-input"
          inputmode="numeric"
          maxlength="14"
          pattern="(\+62|62|0)8[1-9][0-9]{7,10}"
          title="Nomor seluler berawalan 08 (contoh 081234567890), 10-13 digit. Awalan 09 tidak valid."
          placeholder="081234567890"
          autocomplete="tel"
          data-hanya-angka="hp"
          value="<?= e($old['no_hp'] ?? '') ?>"
          required
        >
        <small class="catatan">Nomor seluler berawalan 08, 10–13 digit.</small>
      </div>

      <div class="form-group">
        <label for="email" class="form-label">Email</label>
        <input
          type="email"
          id="email"
          name="email"
          class="form-input"
          maxlength="120"
          autocomplete="email"
          autocapitalize="none"
          spellcheck="false"
          placeholder="nama@gmail.com"
          value="<?= e($old['email'] ?? '') ?>"
          required
        >
        <small class="catatan">
          Dipakai untuk masuk dan menerima notifikasi (pembayaran, tagihan, bukti booking).
        </small>
      </div>

      <div class="form-group">
        <label for="password" class="form-label">Kata Sandi</label>
        <div class="input-password-wrapper">
          <input
            type="password"
            id="password"
            name="password"
            class="form-input"
            minlength="<?= SANDI_MIN ?>"
            maxlength="<?= SANDI_MAKS ?>"
            autocomplete="new-password"
            placeholder="<?= SANDI_MIN ?>–<?= SANDI_MAKS ?> karakter"
            required
          >
          <button
            type="button"
            class="toggle-sandi"
            data-toggle-sandi
            aria-label="Tampilkan kata sandi"
            aria-pressed="false"
          >👁</button>
        </div>
        <small class="catatan">Kata sandi <?= SANDI_MIN ?>–<?= SANDI_MAKS ?> karakter.</small>
      </div>

      <div class="form-group">
        <label for="konfirmasi" class="form-label">Konfirmasi Kata Sandi</label>
        <div class="input-password-wrapper">
          <input
            type="password"
            id="konfirmasi"
            name="konfirmasi"
            class="form-input"
            maxlength="<?= SANDI_MAKS ?>"
            autocomplete="new-password"
            placeholder="Ulangi kata sandi kamu"
            required
          >
          <button
            type="button"
            class="toggle-sandi"
            data-toggle-sandi
            aria-label="Tampilkan kata sandi"
            aria-pressed="false"
          >👁</button>
        </div>
      </div>

      <div class="form-checkbox">
        <input type="checkbox" id="persetujuan" name="persetujuan" required>
        <label for="persetujuan">
          Saya menyetujui <a href="aturan.php" target="_blank" rel="noopener">aturan kos</a>
        </label>
      </div>

      <button type="submit" class="btn btn-primary btn-full">Daftar</button>
    </form>

    <div class="auth-footer-card">
      Sudah punya akun? <a href="login.php" class="link-auth">Masuk</a>
    </div>
  </div>

  <a href="daftar-kamar.php" class="back-link back-link-center">← Kembali ke Daftar Kamar</a>
</div>

<script src="../assets/js/calon-penghuni/validasi-input.js"></script>
<script src="../assets/js/calon-penghuni/toggle-sandi.js"></script>
</body>
</html>