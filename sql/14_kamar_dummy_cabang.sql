-- SIPENKOS | sql/14_kamar_dummy_cabang.sql
-- DATA DUMMY jumlah kamar per cabang (aman dijalankan berulang). Jalankan SETELAH 10_multicabang.sql.
--   Pisang Agung : 20 kamar (01-20)   -> sudah 20 dari 07_seed.sql; di sini hanya dipastikan lengkap
--   Bunga Merak  : 25 kamar (01-25)   -> menambah 09-25 (17 kamar)
--   Sigura-gura  : 30 kamar (01-30)   -> menambah 10-30 (21 kamar)
-- Kamar yang sudah ada TIDAK diubah (ON CONFLICT DO NOTHING pada unik (id_cabang, nomor_kamar)).
-- Harga SERAGAM di semua cabang: Tipe 1 450.000, Tipe 2 600.000, Tipe 3 750.000, Tipe 4 900.000 (lihat juga 16_harga_seragam.sql).
-- Fasilitas kamar baru disalin dari kamar bertipe sama yang sudah punya fasilitas.

DO $$
DECLARE c1 int; c2 int; c3 int;
BEGIN
    SELECT id_cabang INTO c1 FROM cabang WHERE nama_cabang = 'Pisang Agung';
    SELECT id_cabang INTO c2 FROM cabang WHERE nama_cabang = 'Bunga Merak';
    SELECT id_cabang INTO c3 FROM cabang WHERE nama_cabang = 'Sigura-gura';
    IF c1 IS NULL OR c2 IS NULL OR c3 IS NULL THEN
        RAISE EXCEPTION 'Cabang belum ada. Jalankan 10_multicabang.sql terlebih dahulu.';
    END IF;

    -- Pisang Agung: 20 kamar (01-07 Tipe 1, 08-12 Tipe 2, 13-15 Tipe 3, 16-20 Tipe 4)
    INSERT INTO kamar (nomor_kamar, kelas_kamar, harga_sewa, id_cabang)
    SELECT lpad(n::text, 2, '0'),
           CASE WHEN n <= 7  THEN 'Tipe 1 Non-AC, Kamar Mandi Luar'
                WHEN n <= 12 THEN 'Tipe 2 Non-AC, Kamar Mandi Dalam'
                WHEN n <= 15 THEN 'Tipe 3 AC, Kamar Mandi Luar'
                ELSE              'Tipe 4 AC, Kamar Mandi Dalam' END,
           CASE WHEN n <= 7  THEN 450000
                WHEN n <= 12 THEN 600000
                WHEN n <= 15 THEN 750000
                ELSE              900000 END,
           c1
      FROM generate_series(1, 20) AS n
    ON CONFLICT (id_cabang, nomor_kamar) DO NOTHING;

    -- Bunga Merak: 25 kamar (01-08 sudah ada; 09-11 Tipe 1, 12-16 Tipe 2, 17-21 Tipe 3, 22-25 Tipe 4)
    INSERT INTO kamar (nomor_kamar, kelas_kamar, harga_sewa, id_cabang)
    SELECT lpad(n::text, 2, '0'),
           CASE WHEN n <= 11 THEN 'Tipe 1 Non-AC, Kamar Mandi Luar'
                WHEN n <= 16 THEN 'Tipe 2 Non-AC, Kamar Mandi Dalam'
                WHEN n <= 21 THEN 'Tipe 3 AC, Kamar Mandi Luar'
                ELSE              'Tipe 4 AC, Kamar Mandi Dalam' END,
           CASE WHEN n <= 11 THEN 450000
                WHEN n <= 16 THEN 600000
                WHEN n <= 21 THEN 750000
                ELSE              900000 END,
           c2
      FROM generate_series(9, 25) AS n
    ON CONFLICT (id_cabang, nomor_kamar) DO NOTHING;

    -- Sigura-gura: 30 kamar (01-09 sudah ada; 10-16 Tipe 2, 17-23 Tipe 3, 24-30 Tipe 4)
    INSERT INTO kamar (nomor_kamar, kelas_kamar, harga_sewa, id_cabang)
    SELECT lpad(n::text, 2, '0'),
           CASE WHEN n <= 16 THEN 'Tipe 2 Non-AC, Kamar Mandi Dalam'
                WHEN n <= 23 THEN 'Tipe 3 AC, Kamar Mandi Luar'
                ELSE              'Tipe 4 AC, Kamar Mandi Dalam' END,
           CASE WHEN n <= 16 THEN 600000
                WHEN n <= 23 THEN 750000
                ELSE              900000 END,
           c3
      FROM generate_series(10, 30) AS n
    ON CONFLICT (id_cabang, nomor_kamar) DO NOTHING;

    -- Fasilitas: salin dari kamar bertipe sama yang sudah punya fasilitas (hanya untuk kamar yang masih kosong fasilitasnya)
    INSERT INTO kamar_fasilitas (id_kamar, id_fasilitas)
    SELECT k.id_kamar, kf.id_fasilitas
      FROM kamar k
      JOIN LATERAL (SELECT k0.id_kamar FROM kamar k0
                     WHERE k0.kelas_kamar = k.kelas_kamar
                       AND EXISTS (SELECT 1 FROM kamar_fasilitas x WHERE x.id_kamar = k0.id_kamar)
                     ORDER BY k0.id_kamar LIMIT 1) t ON TRUE
      JOIN kamar_fasilitas kf ON kf.id_kamar = t.id_kamar
     WHERE k.id_cabang IN (c1, c2, c3)
       AND NOT EXISTS (SELECT 1 FROM kamar_fasilitas y WHERE y.id_kamar = k.id_kamar)
    ON CONFLICT DO NOTHING;
END
$$;

-- Pemeriksaan: jumlah kamar per cabang (harus 20 / 25 / 30)
SELECT c.nama_cabang, COUNT(k.id_kamar) AS jumlah_kamar
  FROM cabang c LEFT JOIN kamar k ON k.id_cabang = c.id_cabang
 GROUP BY c.id_cabang, c.nama_cabang
 ORDER BY c.id_cabang;
