-- SIPENKOS | sql/15_laporan_kerusakan_dummy.sql
-- DATA DUMMY laporan kerusakan untuk 5 akun dummy dari 12_data_dummy.sql. Aman dijalankan berulang.
-- Jalankan SETELAH 12_data_dummy.sql. Dihapus otomatis oleh 12b_hapus_data_dummy.sql (ikut terhapus bersama akun dummy).
-- Foto: dummy-kerusakan-*.png harus ada di folder uploads/kerusakan/ (gambar placeholder, bukan foto asli).
--   baru     : Rina, Dewi
--   diproses : Budi
--   selesai  : Ahmad, Fajar
DO $$
DECLARE adm int; ids int[];
BEGIN
    SELECT array_agg(id_penghuni) INTO ids FROM penghuni
     WHERE username_penghuni IN ('rina.wulandari','budi.santoso','dewi.lestari','ahmad.fauzi','fajar.pratama');
    IF ids IS NULL THEN
        RAISE NOTICE 'Akun dummy belum ada -- dilewati. Jalankan 12_data_dummy.sql terlebih dahulu.';
        RETURN;
    END IF;
    IF EXISTS (SELECT 1 FROM laporan_kerusakan WHERE id_penghuni = ANY(ids)) THEN
        RAISE NOTICE 'Laporan kerusakan dummy sudah ada -- dilewati.';
        RETURN;
    END IF;
    SELECT id_pengelola INTO adm FROM pengelola ORDER BY id_pengelola LIMIT 1;

    -- Kamar tiap penghuni diambil dari pemesanan terbarunya yang berstatus diterima.
    INSERT INTO laporan_kerusakan (tgl_laporan, deskripsi_laporan, foto_kerusakan, status_laporan, id_penghuni, id_kamar, id_pengelola)
    SELECT NOW() - x.lalu, x.deskripsi, x.foto, x.status, p.id_penghuni,
           (SELECT m.id_kamar FROM pemesanan m
             WHERE m.id_penghuni = p.id_penghuni AND m.status_pesanan = 'diterima'
             ORDER BY m.tgl_mulai DESC LIMIT 1),
           CASE WHEN x.status = 'baru' THEN NULL ELSE adm END
      FROM (VALUES
        ('rina.wulandari', INTERVAL '2 days',  'Keran air di kamar mandi bocor dan terus menetes sejak kemarin malam.',            'dummy-kerusakan-keran.png', 'baru'),
        ('dewi.lestari',   INTERVAL '1 day',   'Colokan listrik di dekat meja longgar dan kadang tidak mengalirkan listrik.',      NULL,                        'baru'),
        ('budi.santoso',   INTERVAL '5 days',  'Lampu kamar sering mati dan menyala sendiri, kemungkinan fitting lampu rusak.',    'dummy-kerusakan-lampu.png', 'diproses'),
        ('ahmad.fauzi',    INTERVAL '20 days', 'AC kurang dingin dan terdengar suara berisik dari unit dalam ruangan.',            'dummy-kerusakan-ac.png',    'selesai'),
        ('fajar.pratama',  INTERVAL '30 days', 'Engsel pintu lemari pakaian patah sehingga pintu lemari tidak bisa menutup.',      NULL,                        'selesai')
      ) AS x(username, lalu, deskripsi, foto, status)
      JOIN penghuni p ON p.username_penghuni = x.username
     WHERE EXISTS (SELECT 1 FROM pemesanan m WHERE m.id_penghuni = p.id_penghuni AND m.status_pesanan = 'diterima');

    RAISE NOTICE 'Laporan kerusakan dummy dibuat: % laporan.', (SELECT COUNT(*) FROM laporan_kerusakan WHERE id_penghuni = ANY(ids));
END
$$;

-- Pemeriksaan: jumlah laporan per status
SELECT status_laporan, COUNT(*) AS jumlah FROM laporan_kerusakan GROUP BY status_laporan ORDER BY status_laporan;
