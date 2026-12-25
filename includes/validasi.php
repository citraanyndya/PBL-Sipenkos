<?php
// Validasi & sanitasi input terpusat. Setiap fungsi mengembalikan [data_bersih, daftar_error].
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/konstanta.php';

function tanggal_valid(string $t): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $t);
    return $d && $d->format('Y-m-d') === $t;
}

function validasi_registrasi(array $in): array
{
    $d = [
        'nama_lengkap' => input_str($in, 'nama_lengkap', 100),
        'no_hp'        => input_str($in, 'no_hp', 15),
        'email'        => mb_strtolower(input_str($in, 'email', 120)),
        'password'     => is_string($in['password'] ?? null) ? $in['password'] : '',
        'konfirmasi'   => is_string($in['konfirmasi'] ?? null) ? $in['konfirmasi'] : '',
    ];
    $err = [];
    if ($d['nama_lengkap'] === '') { $err[] = 'Nama lengkap wajib diisi.'; }
    if (!preg_match('/^(\+62|62|0)8[1-9][0-9]{7,10}$/', $d['no_hp'])) { $err[] = 'Nomor HP tidak valid. Gunakan format 08xxx, 10–13 digit.'; }
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || strlen($d['email']) < 5) { $err[] = 'Alamat email tidak valid.'; }
    if (strlen($d['password']) < SANDI_MIN) { $err[] = 'Kata sandi minimal ' . SANDI_MIN . ' karakter.'; }
    if (strlen($d['password']) > SANDI_MAKS) { $err[] = 'Kata sandi maksimal ' . SANDI_MAKS . ' karakter.'; }
    if ($d['password'] !== $d['konfirmasi']) { $err[] = 'Konfirmasi kata sandi tidak sama.'; }
    return [$d, $err];
}


function nik_masuk_akal(string $nik): bool
{
    if (!preg_match('/^\d{16}$/', $nik) || preg_match('/^(\d)\1{15}$/', $nik)) {
        return false;
    }
    $provinsi = [11, 12, 13, 14, 15, 16, 17, 18, 19, 21, 31, 32, 33, 34, 35, 36, 51, 52, 53, 61, 62, 63, 64, 65,
                 71, 72, 73, 74, 75, 76, 81, 82, 91, 92, 93, 94, 95, 96];
    $hari = (int) substr($nik, 6, 2);
    $bulan = (int) substr($nik, 8, 2);
    $hariOk = ($hari >= 1 && $hari <= 31) || ($hari >= 41 && $hari <= 71);
    return in_array((int) substr($nik, 0, 2), $provinsi, true) && $hariOk && $bulan >= 1 && $bulan <= 12;
}

/** Normalisasi nomor HP: 081xxx / 621xxx / +621xxx → 081xxx (simpan tanpa kode negara). */
function normalisasi_hp(string $hp): string
{
    $hp = preg_replace('/\D+/', '', $hp);
    if (str_starts_with($hp, '62')) {
        $hp = '0' . substr($hp, 2);
    }
    return $hp;
}

/** Lempar Exception bila NIK sudah dipakai akun penghuni lain. */
function pastikan_nik_unik(PDO $pdo, string $nik, int $idSendiri): void
{
    $s = $pdo->prepare('SELECT 1 FROM penghuni WHERE nik = :nik AND id_penghuni <> :id');
    $s->execute(['nik' => $nik, 'id' => $idSendiri]);
    if ($s->fetch()) {
        throw new Exception('NIK ini sudah terdaftar pada akun lain dan tidak dapat dipakai lagi.');
    }
}

/** Validasi formulir data diri (NIK, kontak darurat). $nikWajib false saat KTP sudah terkunci. */
function validasi_data_diri(array $in, bool $nikWajib = true): array
{
    $d = [
        'nik'             => input_str($in, 'nik', 16),
        'kontak_darurat'  => input_str($in, 'kontak_darurat', 20),
        'nama_kontak'     => input_str($in, 'nama_kontak', 100),
        'hubungan_kontak' => input_str($in, 'hubungan_kontak', 30),
    ];
    $err = [];
    if ($nikWajib && !nik_masuk_akal($d['nik'])) { $err[] = 'NIK harus 16 digit angka dan sesuai format KTP.'; }
    if (!preg_match('/^(\+62|62|0)8[1-9][0-9]{7,10}$/', $d['kontak_darurat'])) { $err[] = 'Nomor kontak darurat tidak valid. Gunakan format 08xxx, 10–13 digit.'; }
    if (mb_strlen($d['nama_kontak']) < 2) { $err[] = 'Nama kontak darurat wajib diisi.'; }
    if (!in_array($d['hubungan_kontak'], HUBUNGAN_KONTAK, true)) { $err[] = 'Pilih hubungan dengan kontak darurat.'; }
    return $err;
}

function validasi_reservasi(array $in, bool $nikWajib = true): array
{
    $d = [
        'nik'             => input_str($in, 'nik', 16),
        'kelas'           => input_str($in, 'kelas', 50),
        'cabang'          => input_int($in, 'cabang') ?? 0,
        'durasi_bulan'    => input_int($in, 'durasi_bulan'),
        'tgl_mulai'       => input_str($in, 'tgl_mulai', 10),
        'kontak_darurat'  => input_str($in, 'kontak_darurat', 20),
        'nama_kontak'     => input_str($in, 'nama_kontak', 100),
        'hubungan_kontak' => input_str($in, 'hubungan_kontak', 30),
    ];
    $err = [];
    if ($d['kelas'] === '') { $err[] = 'Tipe kamar wajib dipilih.'; }
    if ($d['cabang'] < 1) { $err[] = 'Lokasi kos wajib dipilih.'; }
    if ($nikWajib && !nik_masuk_akal($d['nik'])) { $err[] = 'NIK harus 16 digit angka dan sesuai format KTP.'; }
    if (!isset(DURASI_SEWA[$d['durasi_bulan']])) { $err[] = 'Durasi sewa harus 1, 6, atau 12 bulan.'; }
    if (!tanggal_valid($d['tgl_mulai']) || $d['tgl_mulai'] < date('Y-m-d')) { $err[] = 'Tanggal mulai tidak valid atau sudah lewat.'; }
    if ($nikWajib) {
        if (!preg_match('/^(\+62|62|0)8[1-9][0-9]{7,10}$/', $d['kontak_darurat'])) { $err[] = 'Nomor kontak darurat tidak valid. Gunakan format 08xxx, 10–13 digit.'; }
        if (mb_strlen($d['nama_kontak']) < 2) { $err[] = 'Nama kontak darurat wajib diisi.'; }
        if (!in_array($d['hubungan_kontak'], HUBUNGAN_KONTAK, true)) { $err[] = 'Pilih hubungan dengan kontak darurat.'; }
    }
    return [$d, $err];
}

function validasi_durasi(array $in): array
{
    $d = ['durasi_bulan' => input_int($in, 'durasi_bulan')];
    $err = isset(DURASI_SEWA[$d['durasi_bulan']]) ? [] : ['Durasi harus 1, 6, atau 12 bulan.'];
    return [$d, $err];
}

function validasi_kamar(array $in): array
{
    $d = [
        'nomor_kamar'  => input_str($in, 'nomor_kamar', 10),
        'kelas_kamar'  => input_str($in, 'kelas_kamar', 50),
        'harga_sewa'   => input_int($in, 'harga_sewa'),
        'status_kamar' => input_str($in, 'status_kamar', 20),
        'fasilitas'    => array_values(array_unique(array_filter(array_map('intval', (array) ($in['fasilitas'] ?? [])), fn($x) => $x > 0))),
    ];
    $err = [];
    if ($d['nomor_kamar'] === '') { $err[] = 'Nomor kamar wajib diisi.'; }
    if ($d['kelas_kamar'] === '') { $err[] = 'Tipe kamar wajib diisi.'; }
    if ($d['harga_sewa'] === null || $d['harga_sewa'] < 1 || $d['harga_sewa'] > 100000000) { $err[] = 'Harga sewa harus bilangan bulat lebih dari 0.'; }
    if (!in_array($d['status_kamar'], STATUS_KAMAR, true)) { $err[] = 'Status kamar tidak valid.'; }
    return [$d, $err];
}

function validasi_fasilitas(array $in): array
{
    $d = ['nama_fasilitas' => input_str($in, 'nama_fasilitas', 100), 'kategori_fasilitas' => input_str($in, 'kategori_fasilitas', 50)];
    $err = [];
    if ($d['nama_fasilitas'] === '') { $err[] = 'Nama fasilitas wajib diisi.'; }
    if (!in_array($d['kategori_fasilitas'], KATEGORI_FASILITAS, true)) { $err[] = 'Kategori fasilitas tidak valid.'; }
    return [$d, $err];
}

function validasi_aturan(array $in): array
{
    $d = ['nama_aturan' => input_str($in, 'nama_aturan', 100), 'deskripsi_aturan' => input_str($in, 'deskripsi_aturan', 1000)];
    $err = [];
    if ($d['nama_aturan'] === '') { $err[] = 'Nama aturan wajib diisi.'; }
    if ($d['deskripsi_aturan'] === '') { $err[] = 'Deskripsi aturan wajib diisi.'; }
    return [$d, $err];
}

function validasi_pengeluaran(array $in): array
{
    $d = [
        'tgl_pengeluaran'       => input_str($in, 'tgl_pengeluaran', 10),
        'kategori'              => input_str($in, 'kategori', 50),
        'deskripsi_pengeluaran' => input_str($in, 'deskripsi_pengeluaran', 500),
        'jml_biaya'             => input_rupiah($in, 'jml_biaya'),   // terima 50000 / 50.000 / 50,000
    ];
    $err = [];
    if (!tanggal_valid($d['tgl_pengeluaran'])) { $err[] = 'Tanggal tidak valid.'; }
    if (!in_array($d['kategori'], KATEGORI_PENGELUARAN, true)) { $err[] = 'Kategori tidak valid.'; }
    if ($d['deskripsi_pengeluaran'] === '') { $err[] = 'Keterangan wajib diisi.'; }
    if ($d['jml_biaya'] === null || $d['jml_biaya'] < 1 || $d['jml_biaya'] > 1000000000) {
        $err[] = 'Nominal harus berupa angka lebih dari 0 (contoh: 50000 atau 50.000).';
        $d['jml_biaya'] = input_str($in, 'jml_biaya', 20);   // tampilkan lagi apa yang diketik
    }
    return [$d, $err];
}

function validasi_laporan(array $in): array
{
    $d = ['deskripsi_laporan' => input_str($in, 'deskripsi_laporan', 1000)];
    $err = $d['deskripsi_laporan'] === '' ? ['Deskripsi kerusakan wajib diisi.'] : [];
    return [$d, $err];
}


function pastikan_harga_sama($hargaDb, ?int $hargaTampil): void
{
    if ($hargaTampil === null || $hargaTampil < 1) {
        throw new Exception('Harga sewa pada formulir tidak terbaca. Muat ulang halaman lalu coba lagi.');
    }
    if (abs((float) $hargaDb - (float) $hargaTampil) > 0.004) {
        throw new Exception('Harga kamar berubah menjadi ' . rupiah($hargaDb) . ' per bulan (sebelumnya ' . rupiah($hargaTampil)
            . '). Periksa kembali rincian di bawah, lalu kirim ulang jika setuju.');
    }
}

