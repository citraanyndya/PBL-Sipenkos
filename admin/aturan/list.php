<?php
require_once __DIR__ . '/../../includes/auth.php';
wajib_role('pengelola');
require_once __DIR__ . '/../../includes/koneksi.php';
require_once __DIR__ . '/../../includes/validasi.php';
$judul_halaman = 'Kebijakan & Aturan Kos';

$daftar = $pdo->query("SELECT id_aturan, nama_aturan, deskripsi_aturan FROM aturan_kos ORDER BY id_aturan")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1 class="page-title">Kebijakan &amp; Aturan Kos</h1>
        <p class="page-subtitle">Atur pedoman dan tata tertib kos yang berlaku untuk seluruh penghuni</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary btn-sm" href="edit.php"><?= a_ikon('pencil') ?>Edit Aturan</a>
    </div>
</div>
<div class="banner banner-info banner-tight"><div class="banner-body"><?= a_ikon('info') ?><span>Aturan ini tampil di halaman Aturan penghuni dan calon penghuni. Perubahan langsung berlaku setelah disimpan.</span></div></div>

<div class="card rules-card">
    <div class="rules-head">
        <h2 class="rules-head-title"><?= a_ikon('book-open') ?>Tata Tertib Kos Bu Nining</h2>
        <span class="rules-count"><?= count($daftar) ?> aturan</span>
    </div>
    <div class="rules-list">
        <?php if (!$daftar): ?>
            <p class="rule-text">Belum ada aturan. Klik "Edit Aturan" untuk menambahkan.</p>
        <?php else: foreach ($daftar as $i => $a): ?>
            <div class="rule">
                <span class="rule-num"><?= $i + 1 ?></span>
                <div class="rule-body">
                    <p class="rule-title"><?= e($a['nama_aturan']) ?></p>
                    <p class="rule-text"><?= e($a['deskripsi_aturan']) ?></p>
                </div>
            </div>
        <?php endforeach; endif; ?>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>