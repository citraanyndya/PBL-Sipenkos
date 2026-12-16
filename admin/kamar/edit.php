<?php
require_once __DIR__ . '/../../includes/koneksi.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/admin_ui.php';
wajib_role('pengelola');
$judul_halaman = "Edit Tipe Kamar";

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM kamar WHERE id_kamar = :id");
$stmt->execute(['id' => $id]);
$kamar = $stmt->fetch();
if (!$kamar) {
    set_flash('error', 'Data tipe kamar tidak ditemukan.');
    redirect('monitor.php');
}

// Hitung ketersediaan otomatis tipe kamar ini pada cabang yang sedang aktif
$cabangAktif = a_cabang_aktif();
$stmtTipe = $pdo->prepare("SELECT nomor_kamar, status_kamar FROM kamar WHERE kelas_kamar = :kl");
$stmtTipe->execute(['kl' => $kamar['kelas_kamar']]);
$totalUnit = 0;
$kosongUnit = 0;
foreach ($stmtTipe->fetchAll() as $u) {
    $kdCab = a_cabang_kamar($u['nomor_kamar'], $u['id_cabang'] ?? null);
    if (!a_cocok_cabang($kdCab, $cabangAktif)) {
        continue;
    }
    $totalUnit++;
    if ($u['status_kamar'] === 'tersedia') {
        $kosongUnit++;
    }
}
$statusOtomatis = $kosongUnit > 0 ? 'tersedia' : 'terisi';
$labelStatusOtomatis = $kosongUnit > 0
    ? "Tersedia — Otomatis ($kosongUnit dari $totalUnit unit kosong)"
    : "Penuh / Terisi — Otomatis (0 dari $totalUnit unit kosong)";

$fasilitas = $pdo->query("SELECT * FROM fasilitas ORDER BY kategori_fasilitas, nama_fasilitas")->fetchAll();
$dipilih = $pdo->prepare("SELECT id_fasilitas FROM kamar_fasilitas WHERE id_kamar = :id");
$dipilih->execute(['id' => $id]);
$dipilih = array_map('intval', $dipilih->fetchAll(PDO::FETCH_COLUMN));
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="page-header">
    <div>
        <a class="back-link" href="monitor.php">&larr; Monitor Ketersediaan</a>
        <h1 class="page-title">Edit Tipe Kamar</h1>
        <p class="page-subtitle"><?= e($kamar['kelas_kamar']) ?><?= $cabangAktif !== '' ? ' · ' . e(a_nama_cabang($cabangAktif)) : '' ?></p>
    </div>
</div>
<div class="card card-pad form-card">
    <form method="post" action="proses_edit.php" enctype="multipart/form-data" class="form-grid">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $kamar['id_kamar'] ?>">
        <!-- Hidden nomor_kamar sebagai kompatibilitas form agar backend proses_edit.php tetap berjalan sebelum diubah -->
        <input type="hidden" name="nomor_kamar" value="<?= e($kamar['nomor_kamar']) ?>">
        <input type="hidden" name="status_kamar" value="<?= e($statusOtomatis) ?>">

        <div class="field">
            <label class="field-label" for="kelas_kamar">Tipe Kamar (Terkunci)</label>
            <input class="input input-locked" type="text" id="kelas_kamar" name="kelas_kamar" maxlength="50" value="<?= e($kamar['kelas_kamar']) ?>" readonly tabindex="-1">
        </div>
        <div class="field">
            <label class="field-label" for="harga_sewa">Harga Sewa per Bulan (Rp)</label>
            <input class="input" type="number" id="harga_sewa" name="harga_sewa" min="1" value="<?= (int) $kamar['harga_sewa'] ?>" required>
            <span class="field-hint">Perubahan harga hanya berlaku untuk pemesanan baru. Pemesanan yang sudah ada tetap memakai harga saat dipesan.</span>
        </div>
        <div class="field">
            <label class="field-label" for="status_otomatis_tampil">Status Ketersediaan (Otomatis)</label>
            <input class="input input-locked" type="text" id="status_otomatis_tampil" value="<?= e($labelStatusOtomatis) ?>" readonly tabindex="-1">
            <span class="field-hint">Status dihitung otomatis mengikuti ketersediaan unit kamar saat ini.</span>
        </div>
        <div class="field">
            <label class="field-label" for="foto_kamar">Ganti Foto Kamar (opsional)</label>
            <?php if ($kamar['foto_kamar']): ?><img class="photo-small" src="<?= e(url_foto_kamar($kamar['foto_kamar'])) ?>" alt="Foto kamar" data-zoom="<?= e(url_foto_kamar($kamar['foto_kamar'])) ?>" data-zoom-alt="Foto kamar <?= e($kamar['nomor_kamar']) ?>"><?php endif; ?>
            <input class="input" type="file" id="foto_kamar" name="foto_kamar" accept="image/jpeg,image/png">
        </div>
        <div class="field">
            <span class="field-label">Fasilitas</span>
            <div class="check-grid">
                <?php foreach ($fasilitas as $f): ?>
                <label class="check-item"><input type="checkbox" name="fasilitas[]" value="<?= (int) $f['id_fasilitas'] ?>" <?= in_array((int) $f['id_fasilitas'], $dipilih, true) ? 'checked' : '' ?>> <?= e($f['nama_fasilitas']) ?> <small>(<?= e($f['kategori_fasilitas']) ?>)</small></label>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="modal-actions"><a class="btn btn-secondary btn-lg" href="monitor.php">Batal</a><button type="submit" class="btn btn-primary btn-lg">Simpan Perubahan</button></div>
    </form>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
