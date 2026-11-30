<?php
$base = '../';
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/fe.php';

$daftar = $pdo->query("SELECT nama_aturan, deskripsi_aturan FROM aturan_kos ORDER BY id_aturan")->fetchAll();

fe_awal_calon($pdo, 'Aturan', ['aturan'], 'tentang');
?>
<section class="section-halaman">
    <div class="container">
        <a href="registrasi.php" class="back-link">← Kembali ke Registrasi</a>

        <div class="section-header">
            <h1 class="judul-section">Aturan Kos Bu Nining</h1>
            <p class="deskripsi">Hunian kos yang tenang, aman, dan nyaman di Malang. Dikelola langsung dengan sepenuh hati oleh Bu Nining untuk mendukung kelancaran studi dan aktivitasmu.</p>
        </div>

        <div class="card-box">
            <div class="aturan-card-header">
                <h2 class="judul-box">Tata Tertib Kos Bu Nining</h2>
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
</section>
<?php fe_akhir_calon(); ?>
