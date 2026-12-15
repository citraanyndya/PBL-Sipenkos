<?php
$base = '../';
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/fe.php';
$daftar = $pdo->query("SELECT nama_aturan, deskripsi_aturan FROM aturan_kos ORDER BY id_aturan")->fetchAll();

$keunggulan = [
    ['Lokasi Strategis', 'Dekat area kampus, minimarket, dan tempat makan untuk memenuhi kebutuhan harian dengan mudah.'],
    ['Keamanan & CCTV', 'Dilengkapi pagar yang dikunci pada jam malam serta pemantauan CCTV di area kos.'],
    ['Area Parkir Tertata', 'Tersedia ruang parkir kendaraan penghuni yang aman dan mudah diakses.'],
    ['Kebersihan Rutin', 'Area bersama dibersihkan secara berkala agar lingkungan kos tetap nyaman dan rapi.'],
    ['Wi-Fi & Dapur Bersama', 'Tersedia akses internet, dapur bersama, mesin cuci, dan area jemuran bagi penghuni.'],
    ['Air Bersih & Ruang Tamu', 'Pasokan air bersih lancar serta tersedia ruang tamu bersama untuk menerima tamu.'],
];

fe_awal_calon($pdo, 'Tentang', ['tentang', 'aturan'], 'tentang');
?>

    <section class="section-halaman">
      <div class="container">
        <div class="section-header">
          <h1 class="judul-section">Tentang Kos Bu Nining</h1>
          <p class="deskripsi">
            Hunian kos yang tenang, aman, dan nyaman di Malang. Dikelola
            langsung dengan sepenuh hati oleh Bu Nining untuk mendukung
            kelancaran studi dan aktivitasmu.
          </p>
        </div>

        <div class="galeri">
          <div class="card-galeri">
            <img
              src="../assets/images//pagar-utama.jpeg"
              alt="Tampak Depan & Pagar Utama"
            />
            <span class="badge-galeri">🏠 Pagar Utama</span>
          </div>
          <div class="card-galeri">
            <img src="../assets/images//ruang-tamu.jpeg" alt="Ruang Tamu" />
            <span class="badge-galeri">🛋️ Ruang Tamu</span>
          </div>
          <div class="card-galeri">
            <img
              src="../assets/images//parkiran.jpeg"
              alt="Parkir Motor Berkanopi & CCTV"
            />
            <span class="badge-galeri">🛵 Parkir Motor</span>
          </div>
        </div>

        <div class="tentang-grid">
          <div class="card-box">
            <div class="aturan-card-header">
              <h2 class="judul-box">Fasilitas & Keunggulan</h2>
              <span class="catatan"><?= count($keunggulan) ?> keunggulan</span>
            </div>
            <div class="aturan-list">
              <?php foreach ($keunggulan as $i => $k): ?>
                <div class="aturan-item">
                  <span class="nomor"><?= $i + 1 ?></span>
                  <div class="aturan-content">
                    <h3><?= e($k[0]) ?></h3>
                    <p><?= e($k[1]) ?></p>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="card-box">
            <div class="aturan-card-header">
              <h2 class="judul-box">Aturan Kos</h2>
              <span class="catatan"><?= count($daftar) ?> aturan</span>
            </div>
            <div class="aturan-list">
              <?php if (!$daftar): ?>
                <p class="pesan-memuat">Belum ada aturan yang ditetapkan.</p>
              <?php else: foreach ($daftar as $i => $a): ?>
                <div class="aturan-item">
                  <span class="nomor"><?= $i + 1 ?></span>
                  <div class="aturan-content">
                    <h3><?= e($a['nama_aturan']) ?></h3>
                    <p><?= e($a['deskripsi_aturan']) ?></p>
                  </div>
                </div>
              <?php endforeach; endif; ?>
            </div>
          </div>
        </div>
      </div>
    </section>

    <?php fe_akhir_calon(); ?>