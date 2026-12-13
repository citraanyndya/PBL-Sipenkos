<?php
$base = '../';
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/fe.php';

// Sudah masuk: langsung ke area sesuai role (tidak perlu login ulang)
if (!empty($_SESSION['user_id'])) {
    redirect($_SESSION['role'] === 'pengelola' ? '../admin/index.php' : '../penghuni/index.php');
}

// Ambil dan bersihkan input lama bila ada kegagalan validasi sebelumnya
$old = $_SESSION['old'] ?? [];
unset($_SESSION['old']);

fe_awal_auth('Masuk', ['auth']);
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

    <div class="auth-header">
      <h1 class="judul-box">Masuk ke SIPENKOS</h1>
      <p class="deskripsi">Masukkan email dan kata sandi kamu untuk melanjutkan.</p>
    </div>

    <form class="auth-form" action="../auth/proses_login.php" method="post">
      <?= csrf_field() ?>

      <div class="form-group">
        <label for="email" class="form-label">Email</label>
        <input
          type="text"
          id="email"
          name="email"
          class="form-input"
          maxlength="120"
          inputmode="email"
          placeholder="nama@gmail.com"
          autocomplete="username"
          autocapitalize="none"
          spellcheck="false"
          value="<?= e($old['email'] ?? '') ?>"
          required
          autofocus
        >
      </div>

      <div class="form-group">
        <label for="password" class="form-label">Kata Sandi</label>
        <div class="input-password-wrapper">
          <input
            type="password"
            id="password"
            name="password"
            class="form-input"
            maxlength="<?= SANDI_MAKS ?>"
            placeholder="Masukkan kata sandi kamu"
            autocomplete="current-password"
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

      <button type="submit" class="btn btn-primary btn-full">Masuk</button>
    </form>

    <div class="auth-footer-card">
      Belum punya akun? <a href="registrasi.php" class="link-auth">Daftar sekarang</a>
    </div>
  </div>

  <a href="beranda.php" class="back-link back-link-center">← Kembali ke Beranda</a>
</div>

<script src="../assets/js/calon-penghuni/toggle-sandi.js"></script>
</body>
</html>