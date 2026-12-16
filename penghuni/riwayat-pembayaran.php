<?php
$base = '../';
require_once __DIR__ . '/../includes/auth.php';
wajib_role('penghuni');
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/fe.php';
fe_wajib_aktif($pdo);
fe_awal_penghuni($pdo, 'Riwayat Pembayaran', ['riwayat-pembayaran'], 'riwayat');
?>
<div class="riwayat-heading">
    <h1>Riwayat Pembayaran</h1>
    <p>Daftar transaksi pembayaran sewa kamu</p>
</div>

<div class="riwayat-filter">
    <label for="filterBulan">Bulan</label>
    <select id="filterBulan" class="filter-bulan" disabled>
        <option value="">Semua bulan</option>
    </select>
    <button type="button" id="resetFilter" class="btn-reset-filter" hidden>Reset</button>
    <span class="filter-info" id="infoFilter"></span>
</div>

<div class="riwayat-card">
    <div class="table-responsive">
        <table class="tabel-riwayat">
            <thead>
                <tr>
                    <th>Tanggal Bayar</th>
                    <th>Kamar</th>
                    <th>Jenis</th>
                    <th>Jumlah</th>
                    <th>Metode</th>
                    <th>Status</th>
                    <th>Bukti</th>
                </tr>
            </thead>
            <tbody id="daftarRiwayat">
                <tr>
                    <td colspan="7" class="loading-riwayat">Memuat riwayat pembayaran...</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<dialog id="dialogBukti" class="dialog-bukti">
    <div class="dialog-header">
        <h2>Bukti Pembayaran</h2>
        <button type="button" id="tutupBukti" class="btn-tutup">✕</button>
    </div>
    <div id="isiBukti" class="isi-bukti"></div>
</dialog>

<?php fe_akhir_penghuni(['penghuni/riwayat-pembayaran']); ?>
