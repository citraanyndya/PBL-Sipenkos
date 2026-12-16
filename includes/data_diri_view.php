<?php
// Isi halaman Data Diri (dipakai penghuni/data-diri.php dan calon-penghuni/data-diri.php).
// Variabel dari pemanggil: $g, $old, $terkunci, $perluPerbaikan, $pill, $aksiForm.
?>
<style>
/* ── Data Diri layout ─────────────────────────────────────────────── */
.dd-wrap { display: flex; flex-direction: column; gap: 20px; }

.dd-heading { margin-bottom: 4px; }
.dd-heading h1 { font-size: 22px; font-weight: 700; letter-spacing: -.5px; }
.dd-heading p  { margin-top: 4px; font-size: 13px; color: var(--ph-muted, var(--text-muted)); }

/* Alert KTP ditolak */
.alert-ktp {
    padding: 14px 18px;
    border-radius: 10px;
    font-size: 13px;
    line-height: 1.6;
}
.alert-ktp--ditolak {
    background: var(--ph-red-s, #fee2e2);
    border: 1px solid #fecaca;
    color: var(--ph-red-t, #be123c);
}

/* Card bersama */
.dd-card {
    background: var(--ph-surface, #fff);
    border: 1px solid var(--ph-border, #e2e8f0);
    border-radius: 12px;
    padding: 24px 28px;
    box-shadow: 0 1px 3px rgba(21,35,59,.05);
}
.dd-card h2 {
    font-size: 16px;
    font-weight: 600;
    margin-bottom: 16px;
    padding-bottom: 12px;
    border-bottom: 1px solid var(--ph-border, #e2e8f0);
}

/* Grid status + foto KTP */
.dd-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 16px;
}
.dd-pill {
    padding: 5px 14px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
}
.dd-menunggu { background: #fef3c7; color: #92400e; }
.dd-ok       { background: #dcfce7; color: #15803d; }
.dd-ditolak  { background: #fee2e2; color: #be123c; }

.dd-grid {
    display: grid;
    grid-template-columns: 220px 1fr;
    gap: 20px;
    align-items: start;
}
.dd-ktp img {
    width: 100%;
    border-radius: 8px;
    border: 1px solid var(--ph-border, #e2e8f0);
    object-fit: cover;
}
.dd-kosong {
    padding: 32px 16px;
    text-align: center;
    color: var(--ph-muted, #64748b);
    font-size: 13px;
    background: var(--ph-bg, #f8fafc);
    border-radius: 8px;
    border: 1px dashed var(--ph-border, #e2e8f0);
}

/* Data list */
.dd-list { display: flex; flex-direction: column; gap: 12px; }
.dd-list > div { display: flex; flex-direction: column; gap: 2px; }
.dd-list dt {
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .5px;
    color: var(--ph-muted, #64748b);
}
.dd-list dd {
    font-size: 14px;
    color: var(--ph-text, #1e293b);
    margin: 0;
}

/* Form */
.dd-form { display: flex; flex-direction: column; gap: 16px; }
.dd-field { display: flex; flex-direction: column; gap: 6px; }
.dd-field label {
    font-size: 13px;
    font-weight: 600;
    color: var(--ph-text, #1e293b);
}
.dd-field small {
    font-size: 12px;
    color: var(--ph-muted, #64748b);
}
.dd-field input[type="text"],
.dd-field input[type="tel"],
.dd-field input[type="file"],
.dd-field select {
    padding: 10px 13px;
    font-size: 14px;
    font-family: inherit;
    color: var(--ph-text, #1e293b);
    background: var(--ph-surface, #fff);
    border: 1px solid var(--ph-border, #e2e8f0);
    border-radius: 8px;
    outline: none;
    width: 100%;
}
.dd-field input:focus,
.dd-field select:focus {
    border-color: var(--ph-primary, #2563eb);
    box-shadow: 0 0 0 3px rgba(37,99,235,.1);
}
.dd-field input[type="file"] { padding: 7px 10px; }
.dd-catatan {
    font-size: 13px;
    color: var(--ph-muted, #64748b);
    line-height: 1.5;
    padding: 10px 14px;
    background: var(--ph-bg, #f8fafc);
    border-radius: 8px;
    border: 1px solid var(--ph-border, #e2e8f0);
}

.dd-btn {
    align-self: flex-start;
    padding: 10px 24px;
    font-size: 14px;
    font-weight: 600;
    color: #fff;
    background: var(--ph-primary, #2563eb);
    border: none;
    border-radius: 8px;
    cursor: pointer;
    transition: background .15s;
}
.dd-btn:hover { background: var(--ph-primary-h, #1d4ed8); }

@media (max-width: 680px) {
    .dd-card { padding: 18px 16px; }
    .dd-grid { grid-template-columns: 1fr; }
}
</style>

<div class="dd-wrap">
  <div class="dd-heading">
    <h1>Data Diri</h1>
    <p>Data penunjang untuk pelaporan ke kelurahan/RT-RW. Cukup diisi satu kali; perpanjangan sewa tidak meminta data ini lagi.</p>
  </div>

  <?php fe_flash(); ?>

  <?php if ($perluPerbaikan): ?>
  <div class="alert-ktp alert-ktp--ditolak" role="alert">
    <strong>Data diri kamu ditolak pengelola.</strong>
    Alasan: <?= e($g['alasan_tolak_ktp'] ?: 'data tidak dapat dibaca') ?>.
    Kamar kamu tetap aman. Unggah foto KTP yang jelas atau perbaiki NIK di bawah, lalu kirim ulang.
  </div>
  <?php endif; ?>

  <!-- Kartu Status Verifikasi -->
  <div class="dd-card">
    <div class="dd-head">
      <h2 style="margin:0;border:none;padding:0">Status Verifikasi</h2>
      <span class="dd-pill <?= e($pill[1]) ?>"><?= e($pill[0]) ?></span>
    </div>
    <div class="dd-grid">
      <div class="dd-ktp">
        <?php if ($g['foto_ktp']): ?>
          <img src="<?= e(url_berkas('ktp', $g['foto_ktp'])) ?>" alt="Foto KTP kamu">
        <?php else: ?>
          <div class="dd-kosong">Belum ada foto KTP.</div>
        <?php endif; ?>
      </div>
      <dl class="dd-list">
        <div><dt>Nama</dt><dd><?= e($g['nama_lengkap']) ?></dd></div>
        <div><dt>NIK</dt><dd><?= $g['nik'] ? e($g['nik']) : '<em style="color:var(--ph-muted)">Belum diisi</em>' ?></dd></div>
        <div><dt>Kontak Darurat</dt><dd><?= $g['kontak_darurat'] ? e(($g['nama_kontak_darurat'] ?: 'Kontak') . ' (' . ($g['hubungan_kontak_darurat'] ?: '-') . ') · ' . $g['kontak_darurat']) : '<em style="color:var(--ph-muted)">Belum diisi</em>' ?></dd></div>
      </dl>
    </div>
  </div>

  <!-- Kartu Form Edit -->
  <div class="dd-card">
    <h2><?= $terkunci ? 'Ubah Kontak Darurat' : ($perluPerbaikan ? 'Perbaiki Data Diri' : 'Lengkapi / Ubah Data Diri') ?></h2>
    <?php if ($terkunci): ?>
    <p class="dd-catatan">NIK dan foto KTP sudah terverifikasi sehingga tidak dapat diubah sendiri. Hubungi pengelola bila ada kesalahan.</p>
    <?php endif; ?>

    <form method="post" action="<?= e($aksiForm) ?>" enctype="multipart/form-data" class="dd-form">
      <?= csrf_field() ?>

      <?php if (!$terkunci): ?>
      <div class="dd-field">
        <label for="nik">NIK (16 digit)</label>
        <input type="text" id="nik" name="nik"
               inputmode="numeric" maxlength="16" pattern="[0-9]{16}"
               title="NIK terdiri dari tepat 16 digit angka"
               data-hanya-angka="nik" autocomplete="off"
               value="<?= e($old['nik'] ?? $g['nik'] ?? '') ?>" required>
        <small>Satu NIK hanya bisa dipakai oleh satu akun.</small>
      </div>
      <div class="dd-field">
        <label for="fotoKtp">Foto KTP</label>
        <input type="file" id="fotoKtp" name="foto_ktp"
               accept="image/jpeg,image/png"<?= ($perluPerbaikan || !$g['foto_ktp']) ? ' required' : '' ?>>
        <small>JPG/PNG, maks. 5 MB. Pastikan foto jelas dan NIK terbaca.
          <?= $g['foto_ktp'] && !$perluPerbaikan ? 'Kosongkan bila tidak ingin mengganti.' : '' ?>
        </small>
      </div>
      <?php endif; ?>

      <div class="dd-field">
        <label for="namaKontak">Nama Kontak Darurat</label>
        <input type="text" id="namaKontak" name="nama_kontak" maxlength="100"
               value="<?= e($old['nama_kontak'] ?? $g['nama_kontak_darurat'] ?? '') ?>" required>
      </div>
      <div class="dd-field">
        <label for="hubungan">Hubungan dengan Kamu</label>
        <select id="hubungan" name="hubungan_kontak" required>
          <option value="" disabled<?= ($old['hubungan_kontak'] ?? $g['hubungan_kontak_darurat'] ?? '') === '' ? ' selected' : '' ?>>Pilih hubungan</option>
          <?php foreach (HUBUNGAN_KONTAK as $h): ?>
          <option<?= ($old['hubungan_kontak'] ?? $g['hubungan_kontak_darurat'] ?? '') === $h ? ' selected' : '' ?>><?= e($h) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="dd-field">
        <label for="noKontak">Nomor Kontak Darurat</label>
        <input type="tel" id="noKontak" name="kontak_darurat"
               inputmode="numeric" maxlength="14"
               pattern="(\+62|62|0)8[1-9][0-9]{7,10}"
               title="Nomor seluler berawalan 08, 10-13 digit."
               data-hanya-angka="hp"
               value="<?= e($old['kontak_darurat'] ?? $g['kontak_darurat'] ?? '') ?>" required>
      </div>

      <button type="submit" class="dd-btn">
        <?= $perluPerbaikan ? 'Kirim Ulang untuk Diverifikasi' : 'Simpan' ?>
      </button>
    </form>
  </div>
</div>
