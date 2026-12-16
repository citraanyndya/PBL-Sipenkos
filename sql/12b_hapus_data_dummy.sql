-- SIPENKOS | sql/12b_hapus_data_dummy.sql -- menghapus kembali data dummy dari 12_data_dummy.sql.
-- Hanya menyentuh 6 akun dummy (dan data turunannya: pembayaran, pemesanan, laporan kerusakan).
DO $$
DECLARE ids int[]; kamars int[];
BEGIN
    SELECT array_agg(id_penghuni) INTO ids FROM penghuni
     WHERE username_penghuni IN ('rina.wulandari','budi.santoso','dewi.lestari','ahmad.fauzi','siti.nurhaliza','fajar.pratama');
    IF ids IS NULL THEN
        RAISE NOTICE 'Tidak ada data dummy untuk dihapus.';
        RETURN;
    END IF;
    SELECT array_agg(DISTINCT id_kamar) INTO kamars FROM pemesanan WHERE id_penghuni = ANY(ids);   -- kamar yang dipakai data dummy
    DELETE FROM laporan_kerusakan WHERE id_penghuni = ANY(ids);
    DELETE FROM penagihan WHERE id_pemesanan IN (SELECT id_pemesanan FROM pemesanan WHERE id_penghuni = ANY(ids));
    DELETE FROM pembayaran WHERE id_pemesanan IN (SELECT id_pemesanan FROM pemesanan WHERE id_penghuni = ANY(ids));
    DELETE FROM pemesanan WHERE id_penghuni = ANY(ids) AND id_pemesanan_asal IS NOT NULL;  -- perpanjangan dulu (merujuk pemesanan asal)
    DELETE FROM pemesanan WHERE id_penghuni = ANY(ids);
    DELETE FROM penghuni WHERE id_penghuni = ANY(ids);
    -- kamar dikembalikan tersedia bila tidak dipakai pemesanan lain
    UPDATE kamar k SET status_kamar = 'tersedia'
     WHERE k.id_kamar = ANY(kamars)
       AND NOT EXISTS (SELECT 1 FROM pemesanan p WHERE p.id_kamar = k.id_kamar AND p.status_pesanan IN ('diterima','menunggu_verifikasi'));
    RAISE NOTICE 'Data dummy dihapus.';
END
$$;
