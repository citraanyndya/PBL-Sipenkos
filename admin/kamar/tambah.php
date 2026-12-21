<?php
require_once __DIR__ . '/../../includes/koneksi.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/admin_ui.php';
wajib_role('pengelola');
$judul_halaman = "Tambah Kamar";

$cabangAktif = a_cabang_aktif();
$idCabangInt = $cabangAktif !== '' ? (int) preg_replace('/\D+/', '', $cabangAktif) : 1;
if ($idCabangInt <= 0) {
    $idCabangInt = 1;
}
$kodeCabangForm = 'cabang-' . $idCabangInt;
$namaCabangForm = a_nama_cabang($kodeCabangForm);

// Hitung nomor kamar berikutnya secara otomatis pada cabang tersebut
$stmtMax = $pdo->prepare("SELECT nomor_kamar FROM kamar WHERE id_cabang = :cb");
$stmtMax->execute(['cb' => $idCabangInt]);
$maksNo = 0;
foreach ($stmtMax->fetchAll(PDO::FETCH_COLUMN) as $nk) {
    $angka = (int) preg_replace('/\D+/', '', (string) $nk);
    if ($angka > $maksNo) {
        $maksNo = $angka;
    }
}
$nomorOtomatis = sprintf('%02d', $maksNo + 1);

// Ambil referensi tiap tipe kamar (harga sewa & fasilitas bawaan) untuk pengisian otomatis saat tipe dipilih
$rowsTipe = $pdo->query(
    "SELECT kelas_kamar, MIN(harga_sewa) AS harga, MIN(id_kamar) AS id_contoh
       FROM kamar
      GROUP BY kelas_kamar
      ORDER BY MIN(harga_sewa), kelas_kamar"
)->fetchAll();

$stmtFasKamar = $pdo->prepare("SELECT id_fasilitas FROM kamar_fasilitas WHERE id_kamar = :id");
$petaTipe = [];
foreach ($rowsTipe as $rt) {
    $stmtFasKamar->execute(['id' => (int) $rt['id_contoh']]);
    $fasIds = array_map('intval', $stmtFasKamar->fetchAll(PDO::FETCH_COLUMN));
    $petaTipe[$rt['kelas_kamar']] = [
        'nomor'     => $nomorOtomatis,
        'harga'     => (int) round((float) $rt['harga']),
        'fasilitas' => $fasIds,
    ];
}

$fasilitas = $pdo->query("SELECT * FROM fasilitas ORDER BY kategori_fasilitas, nama_fasilitas")->fetchAll();
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="page-header">
    <div>
        <a class="back-link" href="list.php">&larr; Kelola Kamar</a>
        <h1 class="page-title">Tambah Kamar</h1>
        <p class="page-subtitle">Lokasi: <?= e($namaCabangForm) ?> &middot; Pilih tipe kamar untuk mengisi nomor, harga, dan fasilitas secara otomatis</p>
    </div>
</div>
<div class="card card-pad form-card">
    <form method="post"
          action="proses_tambah.php"
          enctype="multipart/form-data"
          class="form-grid"
          data-form-tambah-kamar
          data-tipe-map="<?= e(json_encode($petaTipe, JSON_UNESCAPED_UNICODE)) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="id_cabang" value="<?= (int) $idCabangInt ?>">
        <input type="hidden" name="status_kamar" value="tersedia">

        <!-- Urutan kolom: 1. Tipe Kamar - 2. Nomor Kamar - 3. Harga Sewa - 4. Foto - 5. Fasilitas -->
        <div class="field">
            <label class="field-label" for="kelas_kamar">Tipe Kamar</label>
            <select class="select" id="kelas_kamar" name="kelas_kamar" required>
                <option value="" selected disabled>Pilih tipe kamar...</option>
                <?php foreach (array_keys($petaTipe) as $namaTipe): ?>
                <option value="<?= e($namaTipe) ?>"><?= e($namaTipe) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label class="field-label" for="nomor_kamar">Nomor Kamar</label>
            <input class="input" type="text" id="nomor_kamar" name="nomor_kamar" maxlength="10" placeholder="Terisi otomatis saat memilih tipe kamar" required>
        </div>

        <div class="field">
            <label class="field-label" for="harga_sewa">Harga Sewa per Bulan (Rp)</label>
            <input class="input" type="number" id="harga_sewa" name="harga_sewa" min="1" placeholder="Terisi otomatis saat memilih tipe kamar" required>
        </div>

        <div class="field">
            <label class="field-label" for="foto_kamar">Foto Kamar (opsional)</label>
            <input class="input" type="file" id="foto_kamar" name="foto_kamar" accept="image/jpeg,image/png">
            <span class="field-hint">JPG/PNG, maksimal 5 MB.</span>
        </div>

        <div class="field">
            <span class="field-label">Fasilitas</span>
            <div class="check-grid">
                <?php foreach ($fasilitas as $f): ?>
                <label class="check-item"><input type="checkbox" name="fasilitas[]" value="<?= (int) $f['id_fasilitas'] ?>"> <?= e($f['nama_fasilitas']) ?> <small>(<?= e($f['kategori_fasilitas']) ?>)</small></label>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="modal-actions"><a class="btn btn-secondary btn-lg" href="list.php">Batal</a><button type="submit" class="btn btn-primary btn-lg">Simpan</button></div>
    </form>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
