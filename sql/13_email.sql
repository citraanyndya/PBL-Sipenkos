-- SIPENKOS | Revisi: login memakai EMAIL dan notifikasi dikirim lewat EMAIL (aman dijalankan berulang). Jalankan SETELAH 11.
-- Ini PERUBAHAN dari PDM -> perbarui gambar PDM:
--   penghuni  : + email (unik tanpa membedakan huruf besar/kecil); username_penghuni kini boleh NULL (akun baru tidak memakainya)
--   pengelola : + email (unik)
--   email_log : tabel baru, catatan setiap email yang dikirim / dicatat / gagal (untuk pemeriksaan)

ALTER TABLE penghuni  ADD COLUMN IF NOT EXISTS email VARCHAR(120);
ALTER TABLE pengelola ADD COLUMN IF NOT EXISTS email VARCHAR(120);
ALTER TABLE penghuni ALTER COLUMN username_penghuni DROP NOT NULL;      -- akun baru login dengan email, bukan username
CREATE UNIQUE INDEX IF NOT EXISTS uq_penghuni_email  ON penghuni  (lower(email)) WHERE email IS NOT NULL;
CREATE UNIQUE INDEX IF NOT EXISTS uq_pengelola_email ON pengelola (lower(email)) WHERE email IS NOT NULL;

-- Akun pengelola bawaan diberi email contoh agar bisa masuk. GANTI dengan email asli pemilik kos (agar menerima
-- notifikasi): UPDATE pengelola SET email = 'email.asli@gmail.com' WHERE username_pengelola = 'admin';
-- Alamat berakhiran .local / .invalid / .test dianggap contoh: dipakai untuk login saja, TIDAK dikirimi email.
UPDATE pengelola SET email = 'admin@sipenkos.local' WHERE email IS NULL AND username_pengelola = 'admin';

CREATE TABLE IF NOT EXISTS email_log (
    id_email   BIGSERIAL PRIMARY KEY,
    waktu      TIMESTAMP(0) NOT NULL DEFAULT NOW(),
    kepada     VARCHAR(120) NOT NULL,
    subjek     VARCHAR(200) NOT NULL,
    status     VARCHAR(10)  NOT NULL CHECK (status IN ('terkirim', 'dicatat', 'gagal')),   -- dicatat = SMTP belum diatur (mode uji)
    galat      TEXT
);
CREATE INDEX IF NOT EXISTS idx_email_log_waktu ON email_log (waktu DESC);
