<?php
$base = '../';
require_once __DIR__ . '/../includes/auth.php';
wajib_role('penghuni');
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/fe.php';
fe_wajib_aktif($pdo);
fe_awal_penghuni($pdo, 'Tagihan', ['tagihan'], 'tagihan');
?>
<div class="tagihan-heading">
    <h1>Tagihan</h1>
    <p>Daftar tagihan sewa kamar kamu</p>
</div>

<div class="tagihan-table-wrapper">
    <table class="tagihan-table">
        <thead>
            <tr>
                <th>Periode</th>
                <th>Total</th>
                <th>Terbayar</th>
                <th>Sisa</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody id="tagihanList">
            <tr>
                <td colspan="6" class="tagihan-loading">Memuat tagihan...</td>
            </tr>
        </tbody>
    </table>
</div>

<div class="modal-upload" id="modalUpload">
    <div class="modal-upload-content">
        <button type="button" class="modal-close" id="tutupModal">&times;</button>
        <h2>Upload Bukti Pembayaran</h2>
        <p class="modal-deskripsi" id="detailTagihan"></p>
        <form id="formUpload">
            <label for="nominalBayar">Nominal Pembayaran</label>
            <input type="number" id="nominalBayar" class="input-nominal" min="1" placeholder="Kosongkan = lunasi seluruh sisa">
            <label for="buktiPembayaran">Bukti Pembayaran</label>
            <input type="file" id="buktiPembayaran" accept=".jpg,.jpeg,.png,.pdf" required>
            <small>Format JPG, PNG, atau PDF. Maksimal 5 MB.</small>
            <div id="previewBukti"></div>
            <button type="submit" class="btn-kirim-bukti">Kirim untuk Diverifikasi</button>
        </form>
    </div>
</div>

<?php fe_akhir_penghuni(['penghuni/dashboard', 'penghuni/tagihan']); ?>
