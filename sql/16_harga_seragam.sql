-- SIPENKOS | sql/16_harga_seragam.sql
-- Harga sewa kamar SERAGAM di semua cabang (per tipe kamar). Aman dijalankan berulang.
-- Jalankan SETELAH 14_kamar_dummy_cabang.sql (dan SEBELUM 12_data_dummy.sql pada database baru,
-- supaya pemesanan dummy memakai harga yang sama).
--   Tipe 1 Non-AC, Kamar Mandi Luar   : Rp 450.000
--   Tipe 2 Non-AC, Kamar Mandi Dalam  : Rp 600.000
--   Tipe 3 AC, Kamar Mandi Luar       : Rp 750.000
--   Tipe 4 AC, Kamar Mandi Dalam      : Rp 900.000
-- Pemesanan yang sudah ada TIDAK ikut berubah (harga kontraknya tersimpan di harga_sewa_saat_pesan).
-- Setiap perubahan harga dicatat ke riwayat_harga_kamar (jejak audit), sama seperti edit harga lewat panel admin.

WITH harga_baku (kelas_kamar, harga) AS (
    VALUES ('Tipe 1 Non-AC, Kamar Mandi Luar',  450000.00),
           ('Tipe 2 Non-AC, Kamar Mandi Dalam', 600000.00),
           ('Tipe 3 AC, Kamar Mandi Luar',      750000.00),
           ('Tipe 4 AC, Kamar Mandi Dalam',     900000.00)
), beda AS (
    SELECT k.id_kamar, k.harga_sewa AS lama, h.harga AS baru
      FROM kamar k
      JOIN harga_baku h ON h.kelas_kamar = k.kelas_kamar
     WHERE k.harga_sewa <> h.harga
), riwayat AS (
    INSERT INTO riwayat_harga_kamar (id_kamar, harga_lama, harga_baru, id_pengelola)
    SELECT id_kamar, lama, baru, (SELECT id_pengelola FROM pengelola ORDER BY id_pengelola LIMIT 1)
      FROM beda
)
UPDATE kamar k SET harga_sewa = b.baru
  FROM beda b
 WHERE k.id_kamar = b.id_kamar;

-- Pemeriksaan: tiap tipe harus punya SATU harga saja di semua cabang (harga_min = harga_maks)
SELECT k.kelas_kamar,
       MIN(k.harga_sewa) AS harga_min,
       MAX(k.harga_sewa) AS harga_maks,
       COUNT(*)          AS jumlah_kamar,
       COUNT(DISTINCT k.id_cabang) AS jumlah_cabang
  FROM kamar k
 GROUP BY k.kelas_kamar
 ORDER BY k.kelas_kamar;
