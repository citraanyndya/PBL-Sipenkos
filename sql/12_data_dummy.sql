CREATE OR REPLACE FUNCTION pg_temp.d_pemesanan(p_user text, p_kamar text, p_mulai date, p_durasi int, p_asal int, p_status text)
RETURNS int AS $f$
DECLARE v_pen int; v_kam int; v_harga numeric; v_adm int; v_id int;
BEGIN
    SELECT id_penghuni INTO v_pen FROM penghuni WHERE username_penghuni = p_user;
    SELECT k.id_kamar, k.harga_sewa INTO v_kam, v_harga FROM kamar k JOIN cabang c ON c.id_cabang = k.id_cabang
     WHERE c.nama_cabang || '|' || k.nomor_kamar = p_kamar;
    SELECT id_pengelola INTO v_adm FROM pengelola ORDER BY id_pengelola LIMIT 1;
    INSERT INTO pemesanan (tgl_pemesanan, tgl_mulai, durasi_bulan, harga_sewa_saat_pesan, total_tagihan,
                           status_pesanan, batas_hold, id_penghuni, id_kamar, id_pengelola_verifikator, id_pemesanan_asal)
    VALUES ((p_mulai - 7) + TIME '10:00', p_mulai, p_durasi, v_harga, v_harga * p_durasi,
            p_status,
            CASE WHEN p_asal IS NULL THEN (p_mulai - 6) + TIME '10:00' END,   -- perpanjangan tidak punya hold
            v_pen, v_kam,
            CASE WHEN p_status = 'diterima' THEN v_adm END,
            p_asal)
    RETURNING id_pemesanan INTO v_id;
    RETURN v_id;
END
$f$ LANGUAGE plpgsql;

CREATE OR REPLACE FUNCTION pg_temp.d_bayar(p_pem int, p_bagian numeric, p_jenis text, p_metode text, p_status text,
                                           p_bukti text, p_waktu timestamp, p_alasan text DEFAULT NULL)
RETURNS void AS $f$
DECLARE v_adm int; v_total numeric;
BEGIN
    SELECT id_pengelola INTO v_adm FROM pengelola ORDER BY id_pengelola LIMIT 1;
    SELECT total_tagihan INTO v_total FROM pemesanan WHERE id_pemesanan = p_pem;   -- nominal = bagian x total tagihan
    INSERT INTO pembayaran (tgl_bayar, jml_bayar, bukti_transfer, status_bayar, alasan_penolakan,
                            id_pemesanan, id_pengelola_verifikator, metode_bayar, jenis_bayar, tgl_verifikasi)
    VALUES (p_waktu, ROUND(v_total * p_bagian), p_bukti, p_status, p_alasan,
            p_pem,
            CASE WHEN p_status <> 'menunggu' THEN v_adm END,
            p_metode, p_jenis,
            CASE WHEN p_status <> 'menunggu' THEN date_trunc('second', p_waktu + INTERVAL '1 day 2 hours') END);
END
$f$ LANGUAGE plpgsql;

-- Mengembalikan 'cabang|nomor' agar nomor kamar yang sama di cabang berbeda tidak tertukar.
CREATE OR REPLACE FUNCTION pg_temp.d_kamar(p_tipe text, p_pakai text[], p_cabang text DEFAULT 'Pisang Agung')
RETURNS text AS $f$
DECLARE v text;
BEGIN
    SELECT c.nama_cabang || '|' || k.nomor_kamar INTO v FROM kamar k JOIN cabang c ON c.id_cabang = k.id_cabang
     WHERE k.status_kamar = 'tersedia' AND c.nama_cabang = p_cabang AND k.kelas_kamar LIKE p_tipe || '%'
       AND NOT ((c.nama_cabang || '|' || k.nomor_kamar) = ANY(p_pakai))
     ORDER BY k.nomor_kamar LIMIT 1;
    IF v IS NULL THEN   -- tipe itu habis di cabang tsb: pakai kamar tersedia mana pun
        SELECT c.nama_cabang || '|' || k.nomor_kamar INTO v FROM kamar k JOIN cabang c ON c.id_cabang = k.id_cabang
         WHERE k.status_kamar = 'tersedia' AND NOT ((c.nama_cabang || '|' || k.nomor_kamar) = ANY(p_pakai))
         ORDER BY c.nama_cabang, k.nomor_kamar LIMIT 1;
    END IF;
    IF v IS NULL THEN
        RAISE EXCEPTION 'Tidak cukup kamar berstatus tersedia untuk data dummy.';
    END IF;
    RETURN v;
END
$f$ LANGUAGE plpgsql;

-- Data -----------------------------------------------------------------------------------
DO $$
DECLARE
    m0    date := date_trunc('month', CURRENT_DATE)::date;   -- tanggal 1 bulan ini
    mulai date;
    v     int;
    v2    int;
    pakai text[] := '{}';
    k_rina text; k_siti text; k_budi text; k_fajar text; k_dewi text; k_ahmad text;
BEGIN
    IF EXISTS (SELECT 1 FROM penghuni WHERE username_penghuni = 'rina.wulandari') THEN
        RAISE NOTICE 'Data dummy sudah ada -- dilewati. (Hapus dulu dengan 12b_hapus_data_dummy.sql bila ingin membuat ulang.)';
        RETURN;
    END IF;
    IF (SELECT COUNT(*) FROM kamar WHERE status_kamar = 'tersedia') < 6 THEN
        RAISE EXCEPTION 'Dibutuhkan minimal 6 kamar berstatus tersedia, saat ini hanya % kamar. Kosongkan kamar atau jalankan 12b_hapus_data_dummy.sql.',
            (SELECT COUNT(*) FROM kamar WHERE status_kamar = 'tersedia');
    END IF;

    -- Pilih kamar tersedia (tipe yang sama bila ada), masing-masing kamar hanya dipakai satu penghuni
    k_rina  := pg_temp.d_kamar('Tipe 1', pakai); pakai := pakai || k_rina;
    k_siti  := pg_temp.d_kamar('Tipe 1', pakai); pakai := pakai || k_siti;
    k_budi  := pg_temp.d_kamar('Tipe 2', pakai); pakai := pakai || k_budi;
    k_fajar := pg_temp.d_kamar('Tipe 2', pakai, 'Pisang Agung'); pakai := pakai || k_fajar;
    k_dewi  := pg_temp.d_kamar('Tipe 3', pakai, 'Bunga Merak'); pakai := pakai || k_dewi;
    k_ahmad := pg_temp.d_kamar('Tipe 4', pakai, 'Sigura-gura'); pakai := pakai || k_ahmad;

    -- 1) Akun penghuni (login: <username>@contoh.test, kata sandi: penghuni123) -------------------------------------------
    INSERT INTO penghuni (nik, nama_lengkap, no_hp, kontak_darurat, nama_kontak_darurat, hubungan_kontak_darurat,
                          username_penghuni, password_penghuni, foto_ktp, status_ktp, alasan_tolak_ktp, tgl_verifikasi_ktp) VALUES
    ('3573015501030001', 'Rina Wulandari',  '081234560001', '081355550001', 'Sri Wulandari',   'Ibu',    'rina.wulandari', '$2y$10$J//mYv/aI6gUnUIU9JwZRui0.Ki8gHVGKwedmDEiM0v5eZaikHkLu', 'dummy-ktp-rina.png', 'diterima', NULL, NOW() - INTERVAL '3 months'),
    ('3573011203020002', 'Budi Santoso',    '081234560002', '081355550002', 'Hadi Santoso',    'Ayah',   'budi.santoso',   '$2y$10$J//mYv/aI6gUnUIU9JwZRui0.Ki8gHVGKwedmDEiM0v5eZaikHkLu', 'dummy-ktp-budi.png', 'diterima', NULL, NOW() - INTERVAL '5 months'),
    ('3573014407030003', 'Dewi Lestari',    '081234560003', '081355550003', 'Agus Lestari',    'Kakak',  'dewi.lestari',   '$2y$10$J//mYv/aI6gUnUIU9JwZRui0.Ki8gHVGKwedmDEiM0v5eZaikHkLu', 'dummy-ktp-dewi.png', 'menunggu', NULL, NULL),
    ('3573010905020004', 'Ahmad Fauzi',     '081234560004', '081355550004', 'Siti Aminah',     'Ibu',    'ahmad.fauzi',    '$2y$10$J//mYv/aI6gUnUIU9JwZRui0.Ki8gHVGKwedmDEiM0v5eZaikHkLu', 'dummy-ktp-ahmad.png', 'diterima', NULL, NOW() - INTERVAL '25 days'),
    ('3573016102030005', 'Siti Nurhaliza',  '081234560005', '081355550005', 'Bambang Hartono', 'Ayah',   'siti.nurhaliza', '$2y$10$J//mYv/aI6gUnUIU9JwZRui0.Ki8gHVGKwedmDEiM0v5eZaikHkLu', 'dummy-ktp-siti.png', 'ditolak', 'Foto KTP buram dan NIK tidak terbaca. Mohon unggah ulang foto KTP yang jelas.', NOW() - INTERVAL '2 days'),
    ('3573012708020006', 'Fajar Pratama',   '081234560006', '081355550006', 'Lilis Pratama',   'Ibu',    'fajar.pratama',  '$2y$10$J//mYv/aI6gUnUIU9JwZRui0.Ki8gHVGKwedmDEiM0v5eZaikHkLu', 'dummy-ktp-fajar.png', 'diterima', NULL, NOW() - INTERVAL '7 months');

    -- Email contoh untuk login (berdomain .test: bisa dipakai masuk, tetapi TIDAK dikirimi email sungguhan)
    UPDATE penghuni SET email = username_penghuni || '@contoh.test'
     WHERE username_penghuni IN ('rina.wulandari','budi.santoso','dewi.lestari','ahmad.fauzi','siti.nurhaliza','fajar.pratama');

    -- 2) Rina: 6 bulan, bayar penuh transfer, lunas ----------------------------------------
    mulai := (m0 - INTERVAL '3 months')::date;
    v := pg_temp.d_pemesanan('rina.wulandari', k_rina, mulai, 6, NULL, 'diterima');
    PERFORM pg_temp.d_bayar(v, 1, 'penuh', 'transfer', 'diterima', 'dummy-bukti-rina-1.png', (mulai - 4) + TIME '09:30');

    -- 3) Budi: 12 bulan, bayar penuh TUNAI -------------------------------------------------
    mulai := (m0 - INTERVAL '5 months')::date;
    v := pg_temp.d_pemesanan('budi.santoso', k_budi, mulai, 12, NULL, 'diterima');
    PERFORM pg_temp.d_bayar(v, 1, 'penuh', 'tunai', 'diterima', 'dummy-kwitansi-budi-1.png', (mulai - 2) + TIME '14:10');

    -- 4) Dewi: DP diterima, pelunasan menunggu verifikasi ----------------------------------
    mulai := (m0 - INTERVAL '1 month')::date;
    v := pg_temp.d_pemesanan('dewi.lestari', k_dewi, mulai, 6, NULL, 'diterima');
    PERFORM pg_temp.d_bayar(v, 0.5, 'dp', 'transfer', 'diterima', 'dummy-bukti-dewi-dp.png', (mulai - 6) + TIME '10:15');
    PERFORM pg_temp.d_bayar(v, 0.5, 'pelunasan', 'transfer', 'menunggu', 'dummy-bukti-dewi-lunas.png', (CURRENT_DATE - 1) + TIME '16:40');

    -- 5) Ahmad: sewa 1 bulan hampir habis + perpanjangan menunggu verifikasi --------------
    mulai := CURRENT_DATE - 25;
    v := pg_temp.d_pemesanan('ahmad.fauzi', k_ahmad, mulai, 1, NULL, 'diterima');
    PERFORM pg_temp.d_bayar(v, 1, 'penuh', 'transfer', 'diterima', 'dummy-bukti-ahmad-1.png', (mulai - 3) + TIME '08:50');
    v2 := pg_temp.d_pemesanan('ahmad.fauzi', k_ahmad, (mulai + INTERVAL '1 month')::date, 6, v, 'menunggu_verifikasi');
    PERFORM pg_temp.d_bayar(v2, 1, 'penuh', 'transfer', 'menunggu', 'dummy-bukti-ahmad-perpanjang.png', (CURRENT_DATE - 2) + TIME '11:20');

    -- 6) Siti: bukti DP pertama ditolak, unggah ulang diterima, sisa belum dibayar ----------
    mulai := (m0 - INTERVAL '2 months')::date;
    v := pg_temp.d_pemesanan('siti.nurhaliza', k_siti, mulai, 6, NULL, 'diterima');
    PERFORM pg_temp.d_bayar(v, 0.5, 'dp', 'transfer', 'ditolak', 'dummy-bukti-siti-dp-buram.png', (mulai - 8) + TIME '08:45',
                            'Foto bukti transfer buram dan nominal tidak terbaca. Mohon unggah ulang.');
    PERFORM pg_temp.d_bayar(v, 0.5, 'dp', 'transfer', 'diterima', 'dummy-bukti-siti-dp.png', (mulai - 6) + TIME '13:05');

    -- 6b) Siti sudah pernah ditagih KEMARIN (jadi tombol Tagih hari ini masih bisa diklik)
    INSERT INTO penagihan (id_pemesanan, tgl_tagih, hari_tagih, id_pengelola)
    VALUES (v, (CURRENT_DATE - 1) + TIME '09:00', CURRENT_DATE - 1, (SELECT id_pengelola FROM pengelola ORDER BY id_pengelola LIMIT 1));

    -- 7) Fajar: sewa pertama sudah berakhir bulan lalu, lalu diperpanjang 6 bulan (diterima) -
    mulai := (m0 - INTERVAL '7 months')::date;
    v := pg_temp.d_pemesanan('fajar.pratama', k_fajar, mulai, 6, NULL, 'diterima');
    PERFORM pg_temp.d_bayar(v, 1, 'penuh', 'transfer', 'diterima', 'dummy-bukti-fajar-1.png', (mulai - 3) + TIME '10:00');
    mulai := (m0 - INTERVAL '1 month')::date;
    v2 := pg_temp.d_pemesanan('fajar.pratama', k_fajar, mulai, 6, v, 'diterima');
    PERFORM pg_temp.d_bayar(v2, 1, 'penuh', 'transfer', 'diterima', 'dummy-bukti-fajar-perpanjang.png', (mulai - 5) + TIME '09:15');

    -- 8) Kamar yang dihuni berstatus terisi -------------------------------------------------
    UPDATE kamar k SET status_kamar = 'terisi' FROM cabang c WHERE c.id_cabang = k.id_cabang AND (c.nama_cabang || '|' || k.nomor_kamar) = ANY(pakai);

    RAISE NOTICE 'Data dummy dibuat: 6 penghuni aktif, 10 bukti pembayaran. Kata sandi semua akun: penghuni123';
    RAISE NOTICE 'Kamar: rina=%, siti=%, budi=%, fajar=%, dewi=%, ahmad=%', k_rina, k_siti, k_budi, k_fajar, k_dewi, k_ahmad;
END
$$;
