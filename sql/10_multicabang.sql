-- SIPENKOS | Revisi dosen #1: dukungan multi-lokasi / multi-cabang (aman dijalankan berulang). Jalankan SETELAH 01-09.
-- Ini PERUBAHAN dari PDM -> perbarui gambar PDM:
--   cabang                 : tabel baru (id_cabang, nama_cabang, alamat, kota, no_whatsapp, aktif)
--   kamar                  : + id_cabang (FK). Nomor kamar kini unik PER CABANG (bukan global)
--   pengeluaran_operasional: + id_cabang (FK) agar laporan keuangan dapat dipisah per cabang
-- Pendapatan per cabang tidak butuh kolom baru: pembayaran -> pemesanan -> kamar -> cabang.
--
-- CATATAN DATA CONTOH: cabang 2 dan 3 ("Bunga Merak", "Sigura-gura") beserta kamar & pengeluarannya
-- hanyalah DATA DUMMY untuk demonstrasi multi-cabang (permintaan dosen). Alamatnya fiktif.

-- 1) Cabang --------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS cabang (
    id_cabang   SERIAL PRIMARY KEY,
    nama_cabang VARCHAR(60)  NOT NULL UNIQUE,
    alamat      VARCHAR(255) NOT NULL,
    kota        VARCHAR(60)  NOT NULL DEFAULT 'Malang',
    no_whatsapp VARCHAR(15),
    aktif       BOOLEAN      NOT NULL DEFAULT TRUE
);
INSERT INTO cabang (nama_cabang, alamat, kota, no_whatsapp) VALUES
    ('Pisang Agung', 'Jl. Pisang Agung III No. 29', 'Malang', '085444211076'),
    ('Bunga Merak',  'Jl. Bunga Merak No. 12',      'Malang', '085444211076'),
    ('Sigura-gura',  'Jl. Sigura-gura Barat No. 7', 'Malang', '085444211076')
ON CONFLICT (nama_cabang) DO NOTHING;

-- 2) Kamar -> cabang (kamar lama otomatis masuk cabang "Pisang Agung" = Kos Bu Nining asli) ---
ALTER TABLE kamar ADD COLUMN IF NOT EXISTS id_cabang INTEGER REFERENCES cabang(id_cabang);
UPDATE kamar SET id_cabang = (SELECT id_cabang FROM cabang WHERE nama_cabang = 'Pisang Agung') WHERE id_cabang IS NULL;
ALTER TABLE kamar ALTER COLUMN id_cabang SET NOT NULL;
ALTER TABLE kamar DROP CONSTRAINT IF EXISTS kamar_nomor_kamar_key;      -- UNIQUE global bawaan 02_kamar_fasilitas.sql
CREATE UNIQUE INDEX IF NOT EXISTS uq_kamar_cabang_nomor ON kamar (id_cabang, nomor_kamar);
CREATE INDEX IF NOT EXISTS idx_kamar_cabang_kelas ON kamar (id_cabang, kelas_kamar, status_kamar);

-- 3) Pengeluaran -> cabang ----------------------------------------------------------
ALTER TABLE pengeluaran_operasional ADD COLUMN IF NOT EXISTS id_cabang INTEGER REFERENCES cabang(id_cabang);
UPDATE pengeluaran_operasional SET id_cabang = (SELECT id_cabang FROM cabang WHERE nama_cabang = 'Pisang Agung') WHERE id_cabang IS NULL;
ALTER TABLE pengeluaran_operasional ALTER COLUMN id_cabang SET NOT NULL;
CREATE INDEX IF NOT EXISTS idx_pengeluaran_cabang_tgl ON pengeluaran_operasional (id_cabang, tgl_pengeluaran);

-- 4) DATA DUMMY cabang 2 & 3 (hanya dibuat bila cabang tsb belum punya kamar) -------------------
DO $$
DECLARE c2 int; c3 int; adm int;
BEGIN
    SELECT id_cabang INTO c2 FROM cabang WHERE nama_cabang = 'Bunga Merak';
    SELECT id_cabang INTO c3 FROM cabang WHERE nama_cabang = 'Sigura-gura';
    SELECT id_pengelola INTO adm FROM pengelola ORDER BY id_pengelola LIMIT 1;

    IF NOT EXISTS (SELECT 1 FROM kamar WHERE id_cabang = c2) THEN
        INSERT INTO kamar (nomor_kamar, kelas_kamar, harga_sewa, id_cabang) VALUES
            ('01', 'Tipe 1 Non-AC, Kamar Mandi Luar',   450000, c2),
            ('02', 'Tipe 1 Non-AC, Kamar Mandi Luar',   450000, c2),
            ('03', 'Tipe 1 Non-AC, Kamar Mandi Luar',   450000, c2),
            ('04', 'Tipe 2 Non-AC, Kamar Mandi Dalam',  600000, c2),
            ('05', 'Tipe 2 Non-AC, Kamar Mandi Dalam',  600000, c2),
            ('06', 'Tipe 3 AC, Kamar Mandi Luar',       750000, c2),
            ('07', 'Tipe 3 AC, Kamar Mandi Luar',       750000, c2),
            ('08', 'Tipe 4 AC, Kamar Mandi Dalam',      900000, c2);
    END IF;
    IF NOT EXISTS (SELECT 1 FROM kamar WHERE id_cabang = c3) THEN
        INSERT INTO kamar (nomor_kamar, kelas_kamar, harga_sewa, id_cabang) VALUES
            ('01', 'Tipe 2 Non-AC, Kamar Mandi Dalam',  700000, c3),
            ('02', 'Tipe 2 Non-AC, Kamar Mandi Dalam',  700000, c3),
            ('03', 'Tipe 2 Non-AC, Kamar Mandi Dalam',  700000, c3),
            ('04', 'Tipe 3 AC, Kamar Mandi Luar',       850000, c3),
            ('05', 'Tipe 3 AC, Kamar Mandi Luar',       850000, c3),
            ('06', 'Tipe 3 AC, Kamar Mandi Luar',       850000, c3),
            ('07', 'Tipe 4 AC, Kamar Mandi Dalam',     1000000, c3),
            ('08', 'Tipe 4 AC, Kamar Mandi Dalam',     1000000, c3),
            ('09', 'Tipe 4 AC, Kamar Mandi Dalam',     1000000, c3);
    END IF;

    -- Fasilitas kamar dummy: salin dari kamar bertipe sama di cabang lain.
    INSERT INTO kamar_fasilitas (id_kamar, id_fasilitas)
    SELECT k.id_kamar, kf.id_fasilitas
      FROM kamar k
      JOIN LATERAL (SELECT k0.id_kamar FROM kamar k0
                     WHERE k0.kelas_kamar = k.kelas_kamar AND k0.id_cabang <> k.id_cabang
                       AND EXISTS (SELECT 1 FROM kamar_fasilitas x WHERE x.id_kamar = k0.id_kamar)
                     ORDER BY k0.id_kamar LIMIT 1) t ON TRUE
      JOIN kamar_fasilitas kf ON kf.id_kamar = t.id_kamar
     WHERE k.id_cabang IN (c2, c3)
       AND NOT EXISTS (SELECT 1 FROM kamar_fasilitas y WHERE y.id_kamar = k.id_kamar)
    ON CONFLICT DO NOTHING;

    -- Pengeluaran dummy bulan ini agar laporan per cabang tidak kosong.
    IF adm IS NOT NULL AND NOT EXISTS (SELECT 1 FROM pengeluaran_operasional WHERE id_cabang IN (c2, c3)) THEN
        INSERT INTO pengeluaran_operasional (kategori, deskripsi_pengeluaran, jml_biaya, tgl_pengeluaran, id_pengelola, id_cabang) VALUES
            ('Operasional Rutin',   'Listrik & air cabang Bunga Merak (contoh)',     850000, date_trunc('month', CURRENT_DATE)::date + 4, adm, c2),
            ('Perbaikan Fasilitas', 'Servis pompa air cabang Bunga Merak (contoh)',  350000, date_trunc('month', CURRENT_DATE)::date + 9, adm, c2),
            ('Operasional Rutin',   'Listrik & air cabang Sigura-gura (contoh)',    1100000, date_trunc('month', CURRENT_DATE)::date + 4, adm, c3),
            ('Lainnya',             'Kebersihan area bersama Sigura-gura (contoh)',  300000, date_trunc('month', CURRENT_DATE)::date + 11, adm, c3);
    END IF;
END
$$;
