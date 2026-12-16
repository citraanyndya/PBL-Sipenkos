-- SIPENKOS | Revisi dosen #2: bukti booking, serah terima kunci, verifikasi KTP terpisah, batas tombol Tagih.
-- Aman dijalankan berulang. Jalankan SETELAH 10_multicabang.sql.
-- Ini PERUBAHAN dari PDM -> perbarui gambar PDM:
--   pemesanan: + kode_booking (unik, otomatis), + tgl_serah_kunci, + id_pengelola_kunci
--   penghuni : + status_ktp, + alasan_tolak_ktp, + tgl_verifikasi_ktp, + id_pengelola_ktp
--              (verifikasi KTP KINI TERPISAH dari verifikasi pembayaran)
--   penagihan: tabel baru, satu baris per klik "Tagih"; unik per (pemesanan, hari) -> maks. 1x sehari

-- 1) Kode booking ------------------------------------------------------------------------
ALTER TABLE pemesanan ADD COLUMN IF NOT EXISTS kode_booking VARCHAR(20);
UPDATE pemesanan
   SET kode_booking = CASE WHEN id_pemesanan_asal IS NULL THEN 'SPK' ELSE 'PRJ' END
                      || '-' || to_char(tgl_pemesanan, 'YYMMDD') || '-' || lpad(id_pemesanan::text, 5, '0')
 WHERE kode_booking IS NULL;
CREATE UNIQUE INDEX IF NOT EXISTS uq_pemesanan_kode_booking ON pemesanan (kode_booking);
ALTER TABLE pemesanan ALTER COLUMN kode_booking SET NOT NULL;

-- Pemesanan baru otomatis mendapat kode: SPK-YYMMDD-XXXXX (baru) / PRJ-YYMMDD-XXXXX (perpanjangan).
CREATE OR REPLACE FUNCTION fn_kode_booking() RETURNS trigger AS $f$
DECLARE k text;
BEGIN
    IF NEW.kode_booking IS NULL THEN
        LOOP
            k := CASE WHEN NEW.id_pemesanan_asal IS NULL THEN 'SPK' ELSE 'PRJ' END
                 || '-' || to_char(COALESCE(NEW.tgl_pemesanan, NOW()), 'YYMMDD')
                 || '-' || upper(substr(md5(random()::text || clock_timestamp()::text), 1, 5));
            EXIT WHEN NOT EXISTS (SELECT 1 FROM pemesanan WHERE kode_booking = k);
        END LOOP;
        NEW.kode_booking := k;
    END IF;
    RETURN NEW;
END
$f$ LANGUAGE plpgsql;
DROP TRIGGER IF EXISTS trg_kode_booking ON pemesanan;
CREATE TRIGGER trg_kode_booking BEFORE INSERT ON pemesanan FOR EACH ROW EXECUTE FUNCTION fn_kode_booking();

-- 2) Serah terima kunci (dicatat di sistem, bukan di luar aplikasi) -----------------------------
ALTER TABLE pemesanan ADD COLUMN IF NOT EXISTS tgl_serah_kunci TIMESTAMP(0);
ALTER TABLE pemesanan ADD COLUMN IF NOT EXISTS id_pengelola_kunci INTEGER REFERENCES pengelola(id_pengelola) ON DELETE SET NULL;

-- 3) Verifikasi data diri / KTP (terpisah dari pembayaran) ----------------------------------------
ALTER TABLE penghuni ADD COLUMN IF NOT EXISTS status_ktp VARCHAR(10) NOT NULL DEFAULT 'belum';
ALTER TABLE penghuni ADD COLUMN IF NOT EXISTS alasan_tolak_ktp TEXT;
ALTER TABLE penghuni ADD COLUMN IF NOT EXISTS tgl_verifikasi_ktp TIMESTAMP(0);
ALTER TABLE penghuni ADD COLUMN IF NOT EXISTS id_pengelola_ktp INTEGER REFERENCES pengelola(id_pengelola) ON DELETE SET NULL;
ALTER TABLE penghuni DROP CONSTRAINT IF EXISTS ck_penghuni_status_ktp;
ALTER TABLE penghuni ADD  CONSTRAINT ck_penghuni_status_ktp CHECK (status_ktp IN ('belum', 'menunggu', 'diterima', 'ditolak'));
-- Data lama: yang sudah punya foto KTP dan pernah diterima -> 'diterima' (dulu KTP diperiksa bersamaan dengan pesanan);
-- yang punya foto tetapi belum pernah diterima -> 'menunggu'. Hanya menyentuh baris yang masih 'belum'.
UPDATE penghuni g
   SET status_ktp = CASE WHEN EXISTS (SELECT 1 FROM pemesanan p WHERE p.id_penghuni = g.id_penghuni AND p.status_pesanan = 'diterima')
                         THEN 'diterima' ELSE 'menunggu' END
 WHERE g.foto_ktp IS NOT NULL AND g.status_ktp = 'belum';

-- 4) Penagihan: tombol "Tagih" maksimal 1x per hari per pemesanan (dijaga DATABASE, bukan hanya tampilan) ---
CREATE TABLE IF NOT EXISTS penagihan (
    id_penagihan SERIAL PRIMARY KEY,
    id_pemesanan INTEGER      NOT NULL REFERENCES pemesanan(id_pemesanan) ON DELETE CASCADE,
    tgl_tagih    TIMESTAMP(0) NOT NULL DEFAULT NOW(),
    hari_tagih   DATE         NOT NULL DEFAULT CURRENT_DATE,
    id_pengelola INTEGER      REFERENCES pengelola(id_pengelola) ON DELETE SET NULL,
    CONSTRAINT uq_penagihan_harian UNIQUE (id_pemesanan, hari_tagih)
);
CREATE INDEX IF NOT EXISTS idx_penagihan_pemesanan ON penagihan (id_pemesanan, tgl_tagih);
