<?php
require_once __DIR__ . '/../../includes/auth.php';
wajib_role('pengelola');
require_once __DIR__ . '/../../includes/koneksi.php';
require_once __DIR__ . '/../../includes/validasi.php';
$judul_halaman = 'Edit Aturan Kos';

$daftar = $pdo->query("SELECT id_aturan, nama_aturan, deskripsi_aturan FROM aturan_kos ORDER BY id_aturan")->fetchAll();

$old = $_SESSION['old'] ?? [];
unset($_SESSION['old']);
$oldId = (int) ($old['id'] ?? -1);

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="page-header">
    <div>
        <h1 class="page-title">Kebijakan &amp; Aturan Kos</h1>
        <p class="page-subtitle">Ubah, hapus, atau tambahkan aturan. Tiap aturan disimpan sendiri-sendiri.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-primary btn-sm" href="list.php"><?= a_ikon('check') ?>Selesai</a>
    </div>
</div>
<div class="banner banner-warning banner-tight"><div class="banner-body"><?= a_ikon('triangle-alert') ?><span>Mode edit aktif. Klik "Simpan" pada aturan yang diubah. Perubahan langsung tampil di halaman penghuni.</span></div></div>

<div class="card rules-card">
    <div class="rules-head">
        <h2 class="rules-head-title"><?= a_ikon('book-open') ?>Tata Tertib Kos Bu Nining</h2>
        <span class="rules-count"><?= count($daftar) ?> aturan</span>
    </div>
    <div class="rules-list">
        <?php foreach ($daftar as $i => $a):
            $id = (int) $a['id_aturan'];
            $nama = $oldId === $id ? $old['nama_aturan'] : $a['nama_aturan'];
            $desk = $oldId === $id ? $old['deskripsi_aturan'] : $a['deskripsi_aturan'];
        ?>
        <div class="rule rule-edit">
            <span class="rule-num"><?= $i + 1 ?></span>
            <form class="rule-fields" method="post" action="proses_edit.php">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $id ?>">
                <input class="input" type="text" name="nama_aturan" value="<?= e($nama) ?>" maxlength="100" placeholder="Judul aturan" aria-label="Judul aturan <?= $i + 1 ?>" required>
                <textarea class="textarea" name="deskripsi_aturan" rows="2" maxlength="1000" placeholder="Deskripsi aturan" aria-label="Deskripsi aturan <?= $i + 1 ?>" required><?= e($desk) ?></textarea>
                <div class="rule-actions">
                    <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                    <button type="submit" form="form-hapus-<?= $id ?>" class="btn btn-danger-outline btn-sm">Hapus</button>
                </div>
            </form>
            <form id="form-hapus-<?= $id ?>" method="post" action="hapus.php" class="form-konfirmasi rule-form-hidden"
                  data-konfirmasi="Yakin ingin menghapus aturan &quot;<?= e($a['nama_aturan']) ?>&quot;? Aturan juga hilang dari halaman penghuni."
                  data-tone="danger" data-ok="Ya, Hapus">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $id ?>">
            </form>
        </div>
        <?php endforeach; ?>

        <details class="rule-add-wrap"<?= $oldId === 0 ? ' open' : '' ?>>
            <summary class="rule-add" style="cursor:pointer;list-style:none">+ Tambah Aturan Baru</summary>
            <div class="rule rule-edit" style="margin-top:12px">
                <span class="rule-num">+</span>
                <form class="rule-fields" method="post" action="proses_tambah.php">
                    <?= csrf_field() ?>
                    <input class="input" type="text" name="nama_aturan" value="<?= $oldId === 0 ? e($old['nama_aturan']) : '' ?>" maxlength="100" placeholder="Judul aturan baru" aria-label="Judul aturan baru" required>
                    <textarea class="textarea" name="deskripsi_aturan" rows="2" maxlength="1000" placeholder="Deskripsi aturan baru" aria-label="Deskripsi aturan baru" required><?= $oldId === 0 ? e($old['deskripsi_aturan']) : '' ?></textarea>
                    <div><button type="submit" class="btn btn-primary btn-sm">Tambah</button></div>
                </form>
            </div>
        </details>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
